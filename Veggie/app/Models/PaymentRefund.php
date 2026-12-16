<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentRefund extends Model
{
    protected $fillable = [
        'payment_id', 'capture_id', 'request_id', 'processing_token', 'requested_by_type', 'requested_by_user_id', 'paypal_refund_id', 'status',
        'amount', 'currency', 'last_error', 'processed_at', 'first_submitted_at',
    ];

    protected $casts = ['processed_at' => 'datetime', 'first_submitted_at' => 'datetime', 'amount' => 'decimal:2'];

    public function payment()
    {
        return $this->belongsTo(Payment::class);
    }
}
