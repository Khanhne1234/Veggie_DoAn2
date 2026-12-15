<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DiscountCode extends Model
{
    protected $fillable = ['code', 'type', 'value', 'usage_limit', 'starts_at', 'ends_at', 'active', 'created_by'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'active' => 'boolean'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function discountAmount($subtotal): int
    {
        $amount = $this->type === 'percent' ? $subtotal * $this->value / 100 : $this->value;
        return (int) min($subtotal, round($amount));
    }
}
