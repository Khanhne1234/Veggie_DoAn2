<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $fillable = ['user_id', 'total_price', 'status', 'shipping_address_id', 'discount_code', 'discount_amount', 'shipping_fee', 'shipping_address_snapshot'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }
    public function shippingAddress()
    {
        return $this->belongsTo(ShippingAddress::class, 'shipping_address_id');
    }
    public function payment()
    {
        return $this->hasOne(Payment::class);
    }
    public function orderStatusHistory()
    {
        return $this->hasMany(OrderStatusHistory::class);
    }
}
