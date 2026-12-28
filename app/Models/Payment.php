<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reminder_id',
        'payable_id',
        'payable_type',
        'provider',
        'reference',
        'amount',
        'currency',
        'status',
        'channel',
        'gateway',
        'gateway_environment',
        'gateway_transaction_id',
        'transaction_ref',
        'payment_method',
        'description',
        'metadata',
        'paid_at',
        'refunded_at',
        'callback_url',
        'cancel_url',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'metadata' => 'array',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    // -----------------------------------------------------------------------
    // Relations
    // -----------------------------------------------------------------------

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reminder(): BelongsTo
    {
        return $this->belongsTo(Reminder::class);
    }

    public function payable(): MorphTo
    {
        return $this->morphTo();
    }

    public function refundReconciliations(): HasMany
    {
        return $this->hasMany(PaymentRefundReconciliation::class);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    public function paymentMethodLabel(): ?string
    {
        return match ($this->payment_method) {
            'mtn', 'mtn_open' => __('MTN Mobile Money'),
            'moov' => __('Moov Money'),
            'sbin' => __('Celtiis Cash'),
            'card' => __('Carte de crédit'),
            null, '' => null,
            default => Str::headline($this->payment_method),
        };
    }

    public function isPaid(): bool
    {
        return $this->status === 'approved' && $this->paid_at !== null;
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRefunded(): bool
    {
        return $this->refunded_at !== null;
    }

    public function canReconcilePartialRefund(): bool
    {
        return $this->gateway === 'fedapay' && $this->gateway_environment === 'live' && $this->currency === 'XOF'
            && filled($this->gateway_transaction_id) && $this->isPaid() && ! $this->isRefunded();
    }

    public function hasFedapayPartialRefund(): bool
    {
        return in_array($this->metadata['fedapay_status'] ?? null, self::FEDAPAY_PARTIAL_REFUND_STATUSES, true);
    }

    public const FEDAPAY_PARTIAL_REFUND_STATUSES = ['approved_partially_refunded', 'transferred_partially_refunded'];
}
