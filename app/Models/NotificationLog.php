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
