<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class PublicServiceRequest extends Model
{
    use HasFactory;
    use SoftDeletes;

    public const TYPE_VISITE_TECHNIQUE = 'visite_technique';

    public const STATUS_NEW = 'new';
    public const STATUS_CONTACTED = 'contacted';
    public const STATUS_QUALIFIED = 'qualified';
    public const STATUS_CONVERTED = 'converted';
    public const STATUS_CANCELLED = 'cancelled';

    public const PICKUP_DROPOFF = 'dropoff';
    public const PICKUP_AUTOSUR = 'autosur_pickup';
    public const PICKUP_CALLBACK = 'callback_first';

    protected $fillable = [
        'service_type',
        'full_name',
        'phone',
        'email',
        'immatriculation',
        'type_vehicule',
        'vehicle_make',
        'vehicle_model',
        'requested_date',
        'requested_time',
        'pickup_mode',
        'pickup_address',
        'notes',
        'admin_notes',
        'status',
        'converted_service_request_id',
        'converted_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'requested_date' => 'date',
            'requested_time' => 'datetime:H:i',
        ];
    }

    /** @return array<string, string> */
    public static function technicalVisitVehicleTypes(): array
    {
        return array_intersect_key(Vehicle::TYPES, array_flip(['auto', 'tricycle', 'camion']));
    }

    /**
     * @return list<string>
     */
    public static function statuses(): array
    {
        return [
            self::STATUS_NEW,
            self::STATUS_CONTACTED,
            self::STATUS_QUALIFIED,
            self::STATUS_CONVERTED,
            self::STATUS_CANCELLED,
        ];
    }

    /**
     * @return list<string>
     */
    public static function pickupModes(): array
    {
        return [
            self::PICKUP_DROPOFF,
            self::PICKUP_AUTOSUR,
            self::PICKUP_CALLBACK,
        ];
    }

    public function convertedServiceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class, 'converted_service_request_id');
    }

    public function convertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_by_user_id');
    }

    public function referenceNumber(): string
    {
        $identifier = $this->getKey();

        if ($identifier === null) {
            return 'PUB-EN-ATTENTE';
        }

        return 'PUB-' . str_pad((string) $identifier, 6, '0', STR_PAD_LEFT);
    }
}
