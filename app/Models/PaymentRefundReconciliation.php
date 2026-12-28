<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaymentRefundReconciliation extends Model
{
    protected $fillable = ['refunded_amount', 'evidence', 'recorded_by'];

    protected $casts = ['refunded_amount' => 'integer'];

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }
}
