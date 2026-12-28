<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Throwable;

class NotificationLog extends Model
{
    use MassPrunable;

    public const SENT_STATUSES = ['sent', 'success', 'envoyé'];

    /**
     * @var array<class-string<self>, array<int, string>>
     */
    protected static array $schemaColumnCache = [];

    protected $fillable = [
        'client_id',
        'user_id',
        'vehicle_id',
        'document_id',
        'type_notification',
        'type',
        'recipient_email',
        'subject',
        'data',
        'canal',
        'statut_envoi',
        'message_brut',
        'code_erreur',
        'date_programmation',
        'date_envoi',
        'cree_par'
    ];

    protected $casts = [
        'data' => 'array',
        'date_programmation' => 'datetime',
        'date_envoi' => 'datetime',
    ];

    /**
     * Get the prunable model query.
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subYear());
    }

    public static function defaultSubject(?string $type): string
    {
        return match ($type) {
            'request_quoted' => 'Devis disponible',
            'request_confirmed' => 'Prestation confirmée',
            'request_assigned' => 'Nouvelle prestation assignée',
            'request_paid' => 'Paiement de la prestation confirmé',
            'request_completed' => 'Prestation terminée',
            'request_payment_reminder' => 'Relance de paiement AutoSûr',
            'document_reminder_processed', 'document_expiry' => 'Rappel de document',
            'document_expiry_j30' => 'Document à renouveler dans 30 jours',
            'document_expiry_j7' => 'Document à renouveler dans 7 jours',
            'document_expiry_j0' => 'Document à renouveler aujourd’hui',
            'document_expiry_j3' => 'Document expiré depuis 3 jours',
            'payment_receipt' => 'Reçu de paiement',
            'admin_report' => 'Rapport hebdomadaire',
            'manual_email' => 'E-mail manuel',
            'manual_sms' => 'SMS manuel',
            default => 'Notification',
        };
    }

    public function displaySubject(): string
    {
        $type = $this->type_notification;
        $channel = $this->canal;
        $subject = trim((string) $this->subject);

        if ($subject === '' || $subject === $type || $subject === "{$type} via {$channel}"
            || ($type === 'document_reminder_processed' && $subject === "Rappel document via {$channel}")) {
            $subject = trim((string) ($this->data['subject'] ?? '')) ?: static::defaultSubject($type);
        }

        return __($subject);
    }

    public function displayChannel(): string
    {
        return match ($this->canal) {
            'email' => __('Email'),
            'sms' => __('SMS'),
            'whatsapp' => __('WhatsApp'),
            'none' => __('Aucun canal'),
            default => __('Canal inconnu'),
        };
    }

    public function scopeDeliveryStatusIs(Builder $query, string $status): Builder
    {
        return $query->whereIn('statut_envoi', $status === 'sent' ? self::SENT_STATUSES : [$status]);
    }

    public function deliveryStatus(): ?string
    {
        return in_array($this->statut_envoi, self::SENT_STATUSES, true) ? 'sent' : $this->statut_envoi;
    }

    public function displayStatus(): string
    {
        return match ($this->deliveryStatus()) {
            'sent' => __('Envoyé'),
            'failed' => __('Échoué'),
            'pending' => __('En attente'),
            'queued' => __('En file'),
            'skipped' => __('Non envoyé'),
            default => __('Statut inconnu'),
        };
    }

    public function displaySkipReason(): ?string
    {
        return match ($this->code_erreur ?? $this->data['error'] ?? null) {
            'no_available_channel' => __('Aucun canal d’envoi disponible.'),
            'opt_out' => __('Les notifications sont désactivées pour ce destinataire.'),
            default => null,
        };
    }

    public function displayDeliveryIssue(): ?string
    {
        return $this->displaySkipReason() ?? match ($this->code_erreur ?? $this->data['error'] ?? null) {
            'notification_resource_missing' => __('Document ou destinataire introuvable.'),
            default => null,
        };
    }

    public function renewalReminderDocumentId(): ?int
    {
        $type = $this->type_notification;

        if (! in_array($type, ['document_reminder_processed', 'document_expiry'], true)
            && ! str_starts_with($type ?? '', 'document_expiry_')) {
            return null;
        }

        return filter_var($this->document_id ?? $this->data['document_id'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]) ?: null;
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    public static function compatiblePayload(array $attributes): array
    {
        if (array_key_exists('client_id', $attributes) && !array_key_exists('user_id', $attributes)) {
            $attributes['user_id'] = $attributes['client_id'];
        }

        if (array_key_exists('user_id', $attributes) && !array_key_exists('client_id', $attributes)) {
            $attributes['client_id'] = $attributes['user_id'];
        }

        if (array_key_exists('type_notification', $attributes) && !array_key_exists('type', $attributes)) {
            $attributes['type'] = $attributes['type_notification'];
        }

        if (array_key_exists('type', $attributes) && !array_key_exists('type_notification', $attributes)) {
            $attributes['type_notification'] = $attributes['type'];
        }

        $columns = static::schemaColumns();

        if ($columns === []) {
            return $attributes;
        }

        return array_filter(
            $attributes,
            static fn (string $column): bool => in_array($column, $columns, true),
            ARRAY_FILTER_USE_KEY
        );
    }

    public function getUserIdAttribute($value): ?int
    {
        $resolved = $value ?? $this->attributes['client_id'] ?? null;

        return $resolved !== null ? (int) $resolved : null;
    }

    public function setUserIdAttribute($value): void
    {
        $this->syncAliasedAttribute('user_id', 'client_id', $value);
    }

    public function getClientIdAttribute($value): ?int
    {
        $resolved = $value ?? $this->attributes['user_id'] ?? null;

        return $resolved !== null ? (int) $resolved : null;
    }

    public function setClientIdAttribute($value): void
    {
        $this->syncAliasedAttribute('client_id', 'user_id', $value);
    }

    public function getTypeAttribute($value): ?string
    {
        return $value ?? $this->attributes['type_notification'] ?? null;
    }

    public function setTypeAttribute($value): void
    {
        $this->syncAliasedAttribute('type', 'type_notification', $value);
    }

    public function getTypeNotificationAttribute($value): ?string
    {
        return $value ?? $this->attributes['type'] ?? null;
    }

    public function setTypeNotificationAttribute($value): void
    {
        $this->syncAliasedAttribute('type_notification', 'type', $value);
    }

    public function getStatusAttribute($value): ?string
    {
        return $value ?? $this->attributes['statut_envoi'] ?? null;
    }

    public function setStatusAttribute($value): void
    {
        $this->syncAliasedAttribute('status', 'statut_envoi', $value);
    }

    public function getStatutEnvoiAttribute($value): ?string
    {
        return $value ?? $this->attributes['status'] ?? null;
    }

    public function setStatutEnvoiAttribute($value): void
    {
        $this->syncAliasedAttribute('statut_envoi', 'status', $value);
    }

    public function getChannelAttribute($value): ?string
    {
        return $value ?? $this->attributes['canal'] ?? null;
    }

    public function setChannelAttribute($value): void
    {
        $this->syncAliasedAttribute('channel', 'canal', $value);
    }

    public function getCanalAttribute($value): ?string
    {
        return $value ?? $this->attributes['channel'] ?? null;
    }

    public function setCanalAttribute($value): void
    {
        $this->syncAliasedAttribute('canal', 'channel', $value);
    }

    public function user()
    {
        return $this->belongsTo(User::class, $this->resolveRelationForeignKey('client_id', 'user_id'));
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    protected function syncAliasedAttribute(string $primaryColumn, string $legacyColumn, mixed $value): void
    {
        $columns = static::schemaColumns();

        if ($columns === []) {
            $this->attributes[$primaryColumn] = $value;
            $this->attributes[$legacyColumn] = $value;

            return;
        }

        if (in_array($primaryColumn, $columns, true)) {
            $this->attributes[$primaryColumn] = $value;
        }

        if (in_array($legacyColumn, $columns, true)) {
            $this->attributes[$legacyColumn] = $value;
        }
    }

    protected function resolveRelationForeignKey(string $primaryColumn, string $legacyColumn): string
    {
        $columns = static::schemaColumns();

        if ($columns === []) {
            return $primaryColumn;
        }

        if (in_array($primaryColumn, $columns, true)) {
            return $primaryColumn;
        }

        return $legacyColumn;
    }

    /**
     * @return array<int, string>
     */
    protected static function schemaColumns(): array
    {
        $cacheKey = static::class;

        if (array_key_exists($cacheKey, static::$schemaColumnCache)) {
            return static::$schemaColumnCache[$cacheKey];
        }

        try {
            /** @var self $model */
            $model = new static();
            static::$schemaColumnCache[$cacheKey] = Schema::connection($model->getConnectionName())
                ->getColumnListing($model->getTable());
        } catch (Throwable) {
            static::$schemaColumnCache[$cacheKey] = [];
        }

        return static::$schemaColumnCache[$cacheKey];
    }
}
