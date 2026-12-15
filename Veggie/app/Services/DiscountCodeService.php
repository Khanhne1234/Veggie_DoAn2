<?php

namespace App\Services;

use App\Models\DiscountCode;
use Illuminate\Validation\ValidationException;

class DiscountCodeService
{
    public static function validateCode(string $code, $subtotal, bool $lock = false): DiscountCode
    {
        $query = DiscountCode::where('code', strtoupper(trim($code)));
        if ($lock) {
            $query->lockForUpdate();
        }
        $discount = $query->first();
        if (!$discount || !$discount->active || $discount->starts_at->isFuture() || $discount->ends_at->isPast() || $discount->used_count >= $discount->usage_limit || $subtotal <= 0) {
            throw ValidationException::withMessages(['discount_code' => 'Mã giảm giá không hợp lệ, chưa bắt đầu hoặc đã hết lượt sử dụng.']);
        }
        return $discount;
    }
}
