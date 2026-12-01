<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;

class AdminMaintenanceService
{
    public const ACTION_CHECK_EXPIRIES = 'check-expiries';
    public const ACTION_PROCESS_REMINDERS = 'process-reminders';
    public const ACTION_CHECK_PENDING_PAYMENTS = 'check-pending-payments';
    public const ACTION_SEND_WEEKLY_REPORT = 'send-weekly-report';

    public function __construct(
        private readonly ReminderService $reminderService,
        private readonly PaymentService $paymentService,
        private readonly WeeklyAdminReportService $weeklyAdminReportService,
    ) {}

    /**
     * @return list<string>
     */
    public static function actionKeys(): array
    {
        return [
            self::ACTION_CHECK_EXPIRIES,
            self::ACTION_PROCESS_REMINDERS,
            self::ACTION_CHECK_PENDING_PAYMENTS,
            self::ACTION_SEND_WEEKLY_REPORT,
        ];
    }

    /**
     * @return array<string, array{
     *     label:string,
     *     description:string,
     *     button:string,
     *     history:array{
     *         status:?string,
     *         executed_at:?string,
     *         processed_count:int,
     *         message:?string,
     *         details:array<string, mixed>,
     *         triggered_by:?string
     *     }
     * }>
     */
    public function actionCards(): array
    {
        $cards = [
            self::ACTION_CHECK_EXPIRIES => [
                'label' => __('Mettre à jour les expirations'),
                'description' => __('Met à jour les documents expirés et les échéances métier devenues caduques.'),
                'button' => __('Lancer la mise à jour'),
            ],
            self::ACTION_PROCESS_REMINDERS => [
                'label' => __('Traiter les rappels du jour'),
                'description' => __('Calcule les rappels dus et lance immédiatement les notifications du pipeline principal.'),
                'button' => __('Traiter les rappels'),
            ],
            self::ACTION_CHECK_PENDING_PAYMENTS => [
                'label' => __('Vérifier les paiements en attente'),
                'description' => __('Resynchronise les transactions pending bloquées sans webhook confirmé.'),
                'button' => __('Synchroniser les paiements'),
            ],
            self::ACTION_SEND_WEEKLY_REPORT => [
                'label' => __('Envoyer le rapport hebdomadaire'),
                'description' => __('Génère et enfile le rapport opérationnel destiné aux administrateurs.'),
                'button' => __('Envoyer le rapport'),
            ],
        ];

        foreach ($cards as $action => $card) {
            $cards[$action]['history'] = $this->history($action);
        }

        return $cards;
    }

    /**
     * @return array{
     *     action:string,
     *     status:string,
     *     executed_at:string,
     *     processed_count:int,
     *     message:string,
     *     details:array<string, mixed>,
     *     triggered_by:string
     * }
     */
    public function run(string $action, User $user): array
    {
        try {
            $result = match ($action) {
                self::ACTION_CHECK_EXPIRIES => $this->runExpiryRefresh($user),
                self::ACTION_PROCESS_REMINDERS => $this->runReminderProcessing($user),
                self::ACTION_CHECK_PENDING_PAYMENTS => $this->runPendingPaymentSync($user),
                self::ACTION_SEND_WEEKLY_REPORT => $this->runWeeklyReport($user),
                default => throw new \InvalidArgumentException("Action de maintenance [{$action}] non supportée."),
            };
        } catch (\Throwable $exception) {
            $result = [
                'action' => $action,
                'status' => 'failed',
                'executed_at' => now()->toIso8601String(),
                'processed_count' => 0,
                'message' => __('Exécution interrompue : :message', ['message' => $exception->getMessage()]),
                'details' => [
                    'error' => $exception->getMessage(),
                ],
                'triggered_by' => $user->email,
            ];
        }

        Cache::forever($this->cacheKey($action), $result);

        return $result;
    }

    /**
     * @return array{
     *     status:?string,
     *     executed_at:?string,
     *     processed_count:int,
     *     message:?string,
     *     details:array<string, mixed>,
     *     triggered_by:?string
     * }
     */
    public function history(string $action): array
    {
        /** @var array<string, mixed>|null $history */
        $history = Cache::get($this->cacheKey($action));

        return [
            'status' => is_string($history['status'] ?? null) ? $history['status'] : null,
            'executed_at' => is_string($history['executed_at'] ?? null) ? $history['executed_at'] : null,
            'processed_count' => (int) ($history['processed_count'] ?? 0),
            'message' => is_string($history['message'] ?? null) ? $history['message'] : null,
            'details' => is_array($history['details'] ?? null) ? $history['details'] : [],
            'triggered_by' => is_string($history['triggered_by'] ?? null) ? $history['triggered_by'] : null,
        ];
    }

    /**
     * @return array{
     *     action:string,
     *     status:string,
     *     executed_at:string,
     *     processed_count:int,
     *     message:string,
     *     details:array<string, mixed>,
     *     triggered_by:string
     * }
     */
    private function runExpiryRefresh(User $user): array
    {
        $counts = $this->reminderService->markExpiredRecords();
        $processed = (int) $counts['documents'] + (int) $counts['echeances'];

        return [
            'action' => self::ACTION_CHECK_EXPIRIES,
            'status' => 'success',
            'executed_at' => now()->toIso8601String(),
            'processed_count' => $processed,
            'message' => __('Mise à jour terminée : :documents documents et :echeances échéances.', $counts),
            'details' => $counts,
            'triggered_by' => $user->email,
        ];
    }

    /**
     * @return array{
     *     action:string,
     *     status:string,
     *     executed_at:string,
     *     processed_count:int,
     *     message:string,
     *     details:array<string, mixed>,
     *     triggered_by:string
     * }
     */
    private function runReminderProcessing(User $user): array
    {
        $processed = $this->reminderService->processDueReminders();

        return [
            'action' => self::ACTION_PROCESS_REMINDERS,
            'status' => 'success',
            'executed_at' => now()->toIso8601String(),
            'processed_count' => $processed,
            'message' => __('Traitement terminé : :count rappels envoyés ou mis à jour.', ['count' => $processed]),
            'details' => ['reminders' => $processed],
            'triggered_by' => $user->email,
        ];
    }

    /**
     * @return array{
     *     action:string,
     *     status:string,
     *     executed_at:string,
     *     processed_count:int,
     *     message:string,
     *     details:array<string, mixed>,
     *     triggered_by:string
     * }
     */
    private function runPendingPaymentSync(User $user): array
    {
        $processed = $this->paymentService->syncPendingPayments();

        return [
            'action' => self::ACTION_CHECK_PENDING_PAYMENTS,
            'status' => 'success',
            'executed_at' => now()->toIso8601String(),
            'processed_count' => $processed,
            'message' => __('Synchronisation terminée : :count paiements mis à jour.', ['count' => $processed]),
            'details' => ['payments' => $processed],
            'triggered_by' => $user->email,
        ];
    }

    /**
     * @return array{
     *     action:string,
     *     status:string,
     *     executed_at:string,
     *     processed_count:int,
     *     message:string,
     *     details:array<string, mixed>,
     *     triggered_by:string
     * }
     */
    private function runWeeklyReport(User $user): array
    {
        $report = $this->weeklyAdminReportService->send();
        $status = $report['failed'] > 0 ? 'warning' : 'success';

        return [
            'action' => self::ACTION_SEND_WEEKLY_REPORT,
            'status' => $status,
            'executed_at' => now()->toIso8601String(),
            'processed_count' => (int) $report['queued'],
            'message' => $report['failed'] > 0
                ? __('Rapport hebdomadaire envoyé à :queued administrateurs, avec :failed échecs.', [
                    'queued' => $report['queued'],
                    'failed' => $report['failed'],
                ])
                : __('Rapport hebdomadaire envoyé à :count administrateurs.', ['count' => $report['queued']]),
            'details' => $report,
            'triggered_by' => $user->email,
        ];
    }

    private function cacheKey(string $action): string
    {
        return "admin-maintenance:{$action}";
    }
}
