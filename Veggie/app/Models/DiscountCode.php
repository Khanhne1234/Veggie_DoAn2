<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class DiscountCode extends Model
{
    // Existing datetime-local values were saved as Vietnamese wall-clock time.
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';

    protected $fillable = ['code', 'type', 'value', 'usage_limit', 'starts_at', 'ends_at', 'active', 'created_by'];

    protected $casts = ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'active' => 'boolean'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeAvailable(Builder $query): Builder
    {
        $localNow = now(self::TIMEZONE)->format('Y-m-d H:i:s');

        return $query->where('active', true)
            ->where('starts_at', '<=', $localNow)
            ->where('ends_at', '>=', $localNow)
            ->whereColumn('used_count', '<', 'usage_limit');
    }

    public function availabilityStatus(): string
    {
        // Compare wall-clock values: Laravel's default datetime cast otherwise
        // interprets these legacy values in the application's UTC timezone.
        $localNow = now(self::TIMEZONE)->format('Y-m-d H:i:s');

        return match (true) {
            !$this->active => 'inactive',
            $this->ends_at->format('Y-m-d H:i:s') < $localNow => 'expired',
            $this->used_count >= $this->usage_limit => 'exhausted',
            $this->starts_at->format('Y-m-d H:i:s') > $localNow => 'upcoming',
            default => 'active',
        };
    }

    public function discountAmount($subtotal): int
    {
        $amount = $this->type === 'percent' ? $subtotal * $this->value / 100 : $this->value;
        return (int) min($subtotal, round($amount));
    }
}
