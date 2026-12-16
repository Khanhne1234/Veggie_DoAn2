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
                $message->subject('Hóa đơn đặt tour của khách hàng' . $order->shippingAddress->full_name);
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
        $request->validate(['id' => 'required|integer']);
        $refund = app(OrderCancellation::class)->cancel((int) $request->id);
        return response()->json(['success' => true, 'message' => $refund
            ? ($refund->status === 'completed' ? 'Đã hủy đơn và hoàn tiền PayPal.' : 'Đã hủy đơn; hoàn tiền PayPal đang xử lý hoặc cần kiểm tra.')
            : 'Hủy đơn hàng thành công']);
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
