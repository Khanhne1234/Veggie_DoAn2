<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaypalPaymentAttempt extends Model
{
    protected $guarded = [];

    protected $casts = ['reservation_snapshot' => 'array'];
}
