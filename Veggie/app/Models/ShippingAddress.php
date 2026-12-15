<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingAddress extends Model
{
    protected $fillable = [
        'user_id', 'full_name', 'phone', 'address', 'city', 'default',
        'location_version', 'province_code', 'province_name', 'district_code', 'district_name',
        'ward_code', 'ward_name', 'street_address',
    ];
    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
