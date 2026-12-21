<?php

namespace App\Services;

use App\Models\Order;
use App\Models\PaymentRefund;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderCancellation
{
    /** Cancel and restore stock exactly once; the PayPal request happens after commit. */
    public function cancel(int $id, ?int $ownerId = null, bool $stockConfirmed = false): ?PaymentRefund
    {
        $refund = DB::transaction(function () use ($id, $ownerId, $stockConfirmed) {
            $query = Order::whereKey($id)->lockForUpdate();
            if ($ownerId !== null) {
                $query->where('user_id', $ownerId);
            }
            $order = $query->firstOrFail();
            $allowed = $ownerId === null ? ['pending', 'processing'] : ['pending'];
            abort_unless(in_array($order->status, $allowed, true), $ownerId === null ? 409 : 404);
            if ($order->status === 'processing' && !$stockConfirmed) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'stock_confirmed' => 'Vui lòng xác nhận hàng còn trong kho hoặc đã được hoàn về trước khi hủy và cộng lại tồn kho.',
                ]);
            }

            $payment = $order->payment()->lockForUpdate()->first();
            $refund = null;
            if ($payment && $payment->payment_method === 'paypal' && $payment->status === 'completed') {
                $refund = PaymentRefund::create([
                    'payment_id' => $payment->id,
                    'capture_id' => $payment->transaction_id ?? '',
                    'request_id' => (string) Str::uuid(),
                    'requested_by_type' => $ownerId === null ? 'admin' : 'customer',
                    'requested_by_user_id' => $ownerId ?? auth('admin')->id(),
                    'status' => 'pending',
                ]);
            }
            foreach ($order->orderItems()->orderBy('product_id')->get() as $item) {
                $item->product()->increment('stock', $item->quantity);
            }
            $order->update(['status' => 'cancelled']);

            return $refund;
        });

        if ($refund) {
            app(PaypalRefundService::class)->process($refund->id);
            return $refund->fresh();
        }

        return null;
    }
}
