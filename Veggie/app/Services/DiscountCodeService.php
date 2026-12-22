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
        $status = $discount?->availabilityStatus();
        $message = match (true) {
            !$discount => 'Mã giảm giá không tồn tại.',
            $subtotal <= 0 => 'Không thể áp dụng mã cho giỏ hàng này.',
            $status === 'inactive' => 'Mã giảm giá đã ngừng hoạt động.',
            $status === 'expired' => 'Mã giảm giá đã hết hạn.',
            $status === 'exhausted' => 'Mã giảm giá đã hết lượt sử dụng.',
            $status === 'upcoming' => 'Mã giảm giá chưa bắt đầu. Thời gian bắt đầu: '.$discount->starts_at->format('d/m/Y H:i').' (giờ Việt Nam).',
            default => null,
        };
        if ($message !== null) {
            throw ValidationException::withMessages(['discount_code' => $message]);
        }
        return $discount;
    }
}
