<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceRequest extends Model
{
    use HasFactory;

    private const BROKER_TRANSITIONS = [
        'pending' => ['in_progress', 'completed'],
        'in_progress' => ['completed'],
    ];

    protected $fillable = [
        'user_id',
        'vehicle_id',
        'type',
        'status',
        'description',
        'admin_notes',
    ];

    protected $casts = [
        'quoted_service_fee' => 'integer',
        'quoted_external_amount' => 'integer',
        'quote_validated_at' => 'datetime',
    ];

    public function availableBrokerStatuses(): array
    {
        return self::BROKER_TRANSITIONS[$this->status] ?? [];
    }

    /**
     * Get the user that owns the service request.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the vehicle associated with the service request.
     */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    /**
     * Scope to get pending requests.
     */
    public function scopePending($query)
    {
        return $query->where('status', 'pending');
    }

    /**
     * Scope to get in progress requests.
     */
    public function scopeInProgress($query)
    {
        return $query->where('status', 'in_progress');
    }

    /**
     * Scope to get completed requests.
     */
    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }
}
