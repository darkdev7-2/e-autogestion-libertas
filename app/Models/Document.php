<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Document extends Model
{
    use SoftDeletes, HasFactory;

    protected $fillable = [
        'user_id',
        'vehicle_id',
        'type',
        'title',
        'file_path',
        'expiry_date',
        'start_date',
        'status',
        'amount',
    ];

    protected $casts = [
        'expiry_date' => 'date',
        'start_date'  => 'date',
        'amount'      => 'decimal:2',
    ];

    // -------------------------------------------------------------------------
    // Accessors
    // -------------------------------------------------------------------------

    /**
     * Statut calculé tenant compte de la proximité de l'expiration.
     * Valeurs : valid | expiring_soon | expired | archived
     * Utiliser $document->computed_status pour l'affichage.
     */
    public function getComputedStatusAttribute(): string
    {
        if ($this->status === 'archived') {
            return 'archived';
        }

        if (!$this->expiry_date) {
            return $this->status ?? 'valid';
        }

        $expiryDate = $this->expiry_date->copy()->startOfDay();
        $today = today();

        if ($expiryDate->lt($today)) {
            return 'expired';
        }

        $warningDays = config('libertas.expiry_warning_days', 30);

        if ($expiryDate->lte($today->copy()->addDays($warningDays))) {
            return 'expiring_soon';
        }

        return 'valid';
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    public function scopeExpiringSoon($query, ?int $days = null)
    {
        $days = $days ?? config('libertas.expiry_warning_days', 30);

        return $query
            ->where('status', '!=', 'archived')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '>=', today())
            ->whereDate('expiry_date', '<=', today()->addDays($days));
    }

    public function scopeExpired($query)
    {
        return $query
            ->where('status', '!=', 'archived')
            ->whereNotNull('expiry_date')
            ->whereDate('expiry_date', '<', today());
    }

    public function scopeValidComputed($query, ?int $days = null)
    {
        $days = $days ?? config('libertas.expiry_warning_days', 30);

        return $query
            ->where('status', '!=', 'archived')
            ->where(function ($innerQuery) use ($days): void {
                $innerQuery
                    ->whereNull('expiry_date')
                    ->orWhereDate('expiry_date', '>', today()->addDays($days));
            });
    }

    public function scopeActive($query)
    {
        return $query->where('status', '!=', 'archived');
    }

    // -------------------------------------------------------------------------
    // Relations
    // -------------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class);
    }

    public function echeance(): HasOne
    {
        return $this->hasOne(Echeance::class);
    }
}
