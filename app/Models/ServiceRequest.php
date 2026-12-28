<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceRequest extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const STATUS_PENDING = 'pending';
    public const STATUS_QUOTED = 'quoted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    public const TYPE_IMMATRICULATION = 'immatriculation';
    public const TYPE_VISITE_TECHNIQUE = 'visite_technique';
    public const TYPE_ASSURANCE = 'assurance';
    public const TYPE_TVM = 'tvm';
    public const TYPE_AUTRE = 'autre';

    protected $fillable = [
        'user_id',
        'vehicle_id',
        'renewal_document_id',
        'renewal_expires_on',
        'partner_id',
        'public_service_request_id',
        'public_access_token',
        'public_access_token_expires_at',
        'type_prestation',
        'description',
        'amount',
        'quote_tariff',
        'quote_tariff_label',
        'quote_plan_label',
        'quote_service_fee',
        'quote_external_amount',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'public_access_token_expires_at' => 'datetime',
            'partner_started_at' => 'datetime',
            'renewal_expires_on' => 'date',
            'quote_service_fee' => 'integer',
            'quote_external_amount' => 'integer',
        ];
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING,
            self::STATUS_QUOTED,
            self::STATUS_IN_PROGRESS,
            self::STATUS_COMPLETED,
            self::STATUS_CANCELLED,
        ];
    }

    /**
     * @return list<string>
     */
    public static function requestTypes(): array
    {
        return [
            self::TYPE_IMMATRICULATION,
            self::TYPE_VISITE_TECHNIQUE,
            self::TYPE_ASSURANCE,
            self::TYPE_TVM,
            self::TYPE_AUTRE,
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function renewalDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'renewal_document_id');
    }

    public function isRenewal(): bool
    {
        return $this->renewal_expires_on !== null;
    }

    public function hasPayableQuote(): bool
    {
        return $this->status === self::STATUS_QUOTED && (float) $this->amount > 0;
    }

    public function hasNoChargeQuote(): bool
    {
        return $this->quote_plan_label !== null && $this->quote_service_fee === 0
            && $this->amount !== null && (float) $this->amount === 0.0;
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'partner_id');
    }

    public function scopeAssignedTo(Builder $query, User $partner): Builder
    {
        return $query->where('partner_id', $partner->id);
    }

    public function scopeForVehicleType(Builder $query, ?string $type): Builder
    {
        if ($type === null) {
            return $query;
        }

        return $query->where(fn (Builder $matches) => $matches
            ->whereRelation('vehicle', 'type_vehicule', $type)
            ->orWhere(fn (Builder $public) => $public
                ->whereDoesntHave('vehicle')
                ->whereRelation('publicServiceRequest', 'type_vehicule', $type)));
    }

    public function vehicleTypeLabel(): ?string
    {
        return Vehicle::typeLabel($this->vehicle?->type_vehicule ?? $this->publicServiceRequest?->type_vehicule);
    }

    public function publicServiceRequest(): BelongsTo
    {
        return $this->belongsTo(PublicServiceRequest::class);
    }

    public function payments(): MorphMany
    {
        return $this->morphMany(Payment::class, 'payable');
    }

    public function isGuestRequest(): bool
    {
        return $this->user_id === null && $this->public_service_request_id !== null;
    }

    public function publicContactName(): ?string
    {
        return $this->client?->name ?? $this->publicServiceRequest?->full_name;
    }

    public function publicContactEmail(): ?string
    {
        return $this->client?->email ?? $this->publicServiceRequest?->email;
    }

    public function publicContactPhone(): ?string
    {
        return $this->client?->phone ?? $this->publicServiceRequest?->phone;
    }

    public function hasPublicAccess(): bool
    {
        return $this->isGuestRequest()
            && filled($this->public_access_token)
            && $this->public_access_token_expires_at?->isFuture() === true;
    }

    public function referenceNumber(): string
    {
        $identifier = $this->getKey();

        if ($identifier === null) {
            return 'PRE-EN-ATTENTE';
        }

        return 'PRE-' . str_pad((string) $identifier, 6, '0', STR_PAD_LEFT);
    }
}
