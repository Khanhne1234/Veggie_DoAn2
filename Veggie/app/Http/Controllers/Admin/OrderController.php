<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use App\Mail\InvoiceMail;
use App\Services\OrderCancellation;
use App\Services\PaypalRefundService;

class OrderController extends Controller
{
    public function index()
    {
        $order = Order::with('orderItems.product', 'shippingAddress', 'user', 'payment.refund')->get();
        return view('admin.pages.orders', compact('order'));
    }

    public function liveStatus(Request $request)
    {
        $data = $request->validate(['order_id' => 'nullable|integer|min:1']);
        $orders = Order::query()->when(isset($data['order_id']), fn ($query) => $query->whereKey($data['order_id']))
            ->select(['id', 'status'])->with(['payment:id,order_id,payment_method,status', 'payment.refund:id,payment_id,status,paypal_refund_id'])
            ->orderBy('id')->get()->map(fn ($order) => [
                'id' => $order->id,
                'status' => $order->status,
                'payment_method' => $order->payment?->payment_method,
                'payment_status' => $order->payment?->status,
                'refund_status' => $order->payment?->refund?->status,
                'refund_id' => $order->payment?->refund?->paypal_refund_id,
            ]);

        return response()->json(['orders' => $orders])->header('Cache-Control', 'private, no-store');
    }

    public function confirm(Request $request)
    {
        try {
            $updated = DB::transaction(function () use ($request) {
                $order = Order::lockForUpdate()->findOrFail($request->id);
                if ($order->status !== 'pending') {
                    return false;
                }
                $order->update(['status' => 'processing']);
                return true;
            });
            if (!$updated) {
                return response()->json(['success' => false, 'message' => 'Chỉ có thể xác nhận đơn hàng đang chờ xử lý.'], 409);
            }
            return response()->json([
                'success' => true,
                'message' => 'Xác nhận đơn hàng thành công'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Đã có lỗi xảy ra'
            ]);
        }
    }

    public function showOrderDetail($id)
    {
        $order = Order::with('orderItems.product', 'shippingAddress', 'user', 'payment.refund')->findOrFail($id);
        return view('admin.pages.order_detail', compact('order'));
    }
    public function sendMailInvoice(Request $request)
    {
        $id = $request->id;
        $order = Order::with('orderItems.product', 'shippingAddress', 'user', 'payment')->findOrFail($id);
        $userEmail = $order->user->email;
        try {
            Mail::send('admin.email.invoice', compact('order'), function ($message) use ($order) {
                $message->to($order->user->email);
                $message->subject('Hóa đơn đơn hàng #'.$order->id.' - Veggie Shop');
            });
            return response()->json([
                'success' => true,
                'message' => 'Email đã được gửi thành công'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Đã có lỗi xảy ra'
            ]);
        }
    }
    public function cancelOrder(Request $request)
    {
        $request->validate(['id' => 'required|integer', 'stock_confirmed' => 'nullable|boolean']);
        $refund = app(OrderCancellation::class)->cancel((int) $request->id, null, $request->boolean('stock_confirmed'));
        return response()->json(['success' => true, 'message' => $refund
            ? ($refund->status === 'completed' ? 'Đã hủy đơn và hoàn tiền PayPal.' : 'Đã hủy đơn; hoàn tiền PayPal đang xử lý hoặc cần kiểm tra.')
            : 'Hủy đơn hàng thành công']);
    }

    public function confirmCashPayment(Order $order)
    {
        $updated = DB::transaction(function () use ($order) {
            $order = Order::lockForUpdate()->findOrFail($order->id);
            $payment = $order->payment()->lockForUpdate()->first();
            if ($order->status !== 'completed' || !$payment || !in_array($payment->payment_method, ['cash', 'cod'], true) || $payment->status !== 'pending') {
                return false;
            }
            $payment->update(['status' => 'completed', 'paid_at' => now()]);
            return true;
        });

        return back()->with('toastr', [
            'type' => $updated ? 'success' : 'warning',
            'message' => $updated ? 'Đã xác nhận thu tiền COD.' : 'Không thể xác nhận thu tiền cho đơn hàng này.',
        ]);
    }

    public function retryRefund(Order $order, PaypalRefundService $refunds)
    {
        $refund = $order->payment?->refund;
        abort_unless($refund && $order->status === 'cancelled', 404);
        $refund = $refunds->process($refund->id);
        return back()->with('toastr', [
            'type' => $refund->status === 'completed' ? 'success' : 'warning',
            'message' => $refund->status === 'completed'
                ? 'PayPal đã xác nhận hoàn tiền.'
                : 'Chưa xác nhận hoàn tiền. Vui lòng xem trạng thái và kiểm tra lại.',
        ]);
    }
}
