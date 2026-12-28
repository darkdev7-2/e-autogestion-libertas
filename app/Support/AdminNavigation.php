<?php

namespace App\Support;

use App\Models\Document;
use App\Models\NotificationLog;
use App\Models\Payment;
use App\Models\PublicServiceRequest;
use App\Models\Reminder;
use App\Models\ServiceFee;
use App\Models\ServiceLocation;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Support\Str;

class AdminNavigation
{
    /**
     * @return array<string, mixed>
     */
    public function build(User $user, ?string $currentRouteName = null): array
    {
        $currentRouteName ??= request()->route()?->getName();
        if ($currentRouteName !== null && Str::is(['vehicles.*', 'documents.*'], $currentRouteName)) {
            $currentRouteName = 'admin.'.$currentRouteName;
        }
        $role = $user->primaryRole() ?? 'admin';

        if ($role === 'commercial') {
            return $this->commercialNavigation($user, $currentRouteName);
        }

        $operations = [
            'clients' => $this->item('admin.clients.index', 'admin.clients.*', __('Clients'), 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z', $user->can('viewAnyClient', User::class), $currentRouteName),
            'vehicles' => $this->item('admin.vehicles.index', 'admin.vehicles.*', __('Véhicules'), 'M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4', $user->can('viewAny', Vehicle::class), $currentRouteName),
            'documents' => $this->item('admin.documents.index', 'admin.documents.*', __('Documents'), 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', $user->can('viewAny', Document::class), $currentRouteName),
            'public' => $this->item('admin.public-service-requests.index', 'admin.public-service-requests.*', __('Demandes publiques'), 'M7 8h10M7 12h6m-6 4h8m5-9v10a2 2 0 01-2 2H6a2 2 0 01-2-2V6a2 2 0 012-2h8l4 4z', $user->can('viewAny', PublicServiceRequest::class), $currentRouteName),
            'requests' => $this->item('admin.requests.index', 'admin.requests.*', __('Prestations'), 'M11.25 4.5L7.5 8.25m0 0L3.75 4.5m3.75 3.75v11.25m4.5-11.25l3.75 3.75m0 0l3.75-3.75m-3.75 3.75v11.25', $user->can('viewAnyClient', User::class), $currentRouteName),
            'service_fees' => $this->item('admin.service-fees.index', 'admin.service-fees.*', __('Coûts des prestations'), 'M3 7h18v10H3zM12 10a2 2 0 100 4 2 2 0 000-4z', $user->can('manage', ServiceFee::class), $currentRouteName),
            'reminders' => $this->item('admin.reminders.index', 'admin.reminders.*', __('Rappels'), 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', $user->can('viewAny', Reminder::class), $currentRouteName),
            'payments' => $this->item('admin.payments.index', 'admin.payments.*', __('Paiements'), 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z', $user->can('viewAny', Payment::class), $currentRouteName),
        ];
        $support = [
            'tickets' => $this->item('admin.tickets.index', 'admin.tickets.*', __('Tickets Support'), 'M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z', $user->can('viewAny', Ticket::class), $currentRouteName),
            'referrals' => $this->item('admin.referrals.index', 'admin.referrals.*', __('Parrainages'), 'M18 8a3 3 0 00-3-3h-1V4a2 2 0 10-4 0v1H9a3 3 0 00-3 3v1H5a2 2 0 000 4h1v1a3 3 0 003 3h6a3 3 0 003-3v-1h1a2 2 0 000-4h-1V8zM8 8a1 1 0 011-1h6a1 1 0 011 1v1H8V8zm8 5a1 1 0 01-1 1h-1v1a1 1 0 01-1 1H11a1 1 0 01-1-1v-1H9a1 1 0 01-1-1v-1h8v1z', $user->isElevatedBackofficeUser(), $currentRouteName),
            'reports' => $this->item('admin.reports.index', 'admin.reports.*', __('Rapports'), 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', $user->can('viewReports', User::class), $currentRouteName),
            'notifications' => $this->item('admin.notifications.index', 'admin.notifications.*', __('Logs Notifications'), 'M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9', $user->can('viewAny', NotificationLog::class), $currentRouteName),
        ];

        $operationsLabel = $role === 'partner' ? __('Dossiers Assignés') : __('Gestion Opérationnelle');

        $workSections = $role === 'prestataire'
            ? [
                $this->section(__('provider_dashboard.work'), [
                    $operations['public'], $operations['requests'], $support['tickets'], $operations['reminders'],
                ]),
                $this->section(__('provider_dashboard.records'), [
                    $operations['clients'], $operations['vehicles'], $operations['documents'],
                ]),
                $this->section(__('provider_dashboard.follow_up'), [
                    $operations['payments'], $support['referrals'], $support['reports'],
                ]),
            ]
            : [
                $this->section($operationsLabel, $operations),
                $this->section(__('Support & Suivi'), $support),
            ];

        return [
            'user' => $this->userMeta($user),
            'sections' => array_values(array_filter([
                $this->section(null, [
                    $this->item('admin.dashboard', 'admin.dashboard', __('Tableau de bord'), 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', true, $currentRouteName),
                ]),
                ...$workSections,
                $this->section(__('Administration'), [
                    $this->item('admin.users.index', 'admin.users.*', __('Utilisateurs & Rôles'), 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z', $user->can('viewAny', User::class), $currentRouteName),
                    $this->item('admin.commercials.index', 'admin.commercials.*', __('commercial.admin_title'), 'M3 20h18M6 16v-4m6 4V6m6 10V9', $user->can('manageCommercials', User::class), $currentRouteName),
                    $this->item('admin.service-locations.index', 'admin.service-locations.*', __('nearby.admin_title'), 'M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1116 0zM15 10a3 3 0 11-6 0 3 3 0 016 0z', $user->can('manage', ServiceLocation::class), $currentRouteName),
                    $this->item('admin.subscriptions.index', 'admin.subscriptions.*', __('Abonnements'), 'M4 7a2 2 0 012-2h12a2 2 0 012 2v10a2 2 0 01-2 2h-4l-4 3v-3H6a2 2 0 01-2-2V7zm4 2h8m-8 4h8', $user->can('viewSettings', User::class), $currentRouteName),
                    $this->item('admin.settings.index', 'admin.settings.*', __('Paramètres'), 'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z M15 12a3 3 0 11-6 0 3 3 0 016 0z', $user->can('viewSettings', User::class), $currentRouteName),
                ]),
                $this->section(__('Mon compte'), [
                    $this->item('profile.edit', 'profile.*', __('Mon profil'), 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', true, $currentRouteName),
                ]),
            ])),
        ];
    }

    private function commercialNavigation(User $user, ?string $currentRouteName): array
    {
        return [
            'user' => $this->userMeta($user),
            'home' => 'commercial.dashboard',
            'sections' => [
                $this->section(null, [
                    $this->item('commercial.dashboard', 'commercial.dashboard', __('Tableau de bord'), 'M3 12l9-9 9 9M5 10v10a1 1 0 001 1h3v-5a1 1 0 011-1h4a1 1 0 011 1v5h3a1 1 0 001-1V10', true, $currentRouteName),
                    $this->item('commercial.clients.index', ['commercial.clients.index', 'commercial.clients.show'], __('commercial.dashboard'), 'M16 21H3v-2a4 4 0 014-4h5a4 4 0 014 4v2zm-2.5-14a4 4 0 11-8 0 4 4 0 018 0zM21 21v-2a4 4 0 00-3-3.87M17 3.5a4 4 0 010 7', true, $currentRouteName),
                    $this->item('commercial.clients.create', 'commercial.clients.create', __('commercial.register_client'), 'M16 21H3v-2a4 4 0 014-4h5a4 4 0 014 4v2zm-2.5-14a4 4 0 11-8 0 4 4 0 018 0zM18 8h6m-3-3v6', $user->can('registerReferredClient', User::class), $currentRouteName),
                    $this->item('commercial.submissions.index', 'commercial.submissions.*', __('commercial.my_submissions'), 'M8 5H6a2 2 0 00-2 2v13a2 2 0 002 2h12a2 2 0 002-2V7a2 2 0 00-2-2h-2M8 4a2 2 0 012-2h4a2 2 0 012 2v3H8zm0 8h8m-8 4h6', true, $currentRouteName),
                ]),
                $this->section(__('Mon compte'), [
                    $this->item('profile.edit', 'profile.*', __('Mon profil'), 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z', true, $currentRouteName),
                ]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function userMeta(User $user): array
    {
        $role = $user->primaryRole() ?? 'admin';

        return [
            'role' => $role,
            'role_label' => match ($role) {
                'admin' => __('Administrateur'),
                'prestataire' => __('Prestataire'),
                'collaborateur' => __('Collaborateur'),
                'partner' => __('Partenaire'),
                'commercial' => __('commercial.sidebar_role'),
                default => __('Utilisateur'),
            },
            'role_badge_class' => match ($role) {
                'admin' => 'text-bg-primary',
                'prestataire' => 'text-bg-secondary',
                'collaborateur' => 'text-bg-warning',
                'partner' => 'text-bg-success',
                'commercial' => 'text-bg-primary',
                default => 'text-bg-dark',
            },
            'avatar_class' => match ($role) {
                'admin' => 'avatar-admin',
                'prestataire' => 'avatar-prestataire',
                'collaborateur' => 'avatar-collaborateur',
                'partner' => 'avatar-partner',
                default => 'avatar-admin',
            },
            'initials' => $this->initials($user->name),
        ];
    }

    /**
     * @param  array<array<string, mixed>>  $items
     * @return array<string, mixed>|null
     */
    private function section(?string $label, array $items): ?array
    {
        $visibleItems = array_values(array_filter($items, fn (array $item): bool => $item['visible']));

        if ($visibleItems === []) {
            return null;
        }

        return [
            'label' => $label,
            'items' => $visibleItems,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function item(
        string $route,
        string|array $match,
        string $label,
        string $icon,
        bool $visible,
        ?string $currentRouteName
    ): array {
        return [
            'route' => $route,
            'match' => $match,
            'label' => $label,
            'icon' => $icon,
            'visible' => $visible,
            'active' => $currentRouteName !== null && Str::is($match, $currentRouteName),
        ];
    }

    private function initials(string $name): string
    {
        $segments = Str::of($name)
            ->replaceMatches('/\s+/', ' ')
            ->trim()
            ->explode(' ')
            ->filter();

        return strtoupper($segments->take(2)->map(fn (string $part): string => Str::substr($part, 0, 1))->implode(''));
    }
}
