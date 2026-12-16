<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderCancellation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function ShowOrders($id)
    {
        $order = Order::with(['orderItems.product.firstImage', 'user', 'shippingAddress', 'payment.refund'])
            ->where('user_id', Auth::id())->findOrFail($id);
        return view('clients.pages.order_detail', compact('order'));
    }

    public function cancelOrder($id)
    {
        $refund = app(OrderCancellation::class)->cancel((int) $id, Auth::id());
        return redirect()->back()->with('toastr', [
            'type' => $refund && $refund->status !== 'completed' ? 'warning' : 'success',
            'message' => $refund
                ? ($refund->status === 'completed' ? 'Đơn hàng đã hủy và PayPal xác nhận hoàn tiền.' : 'Đơn hàng đã hủy. Hoàn tiền PayPal đang được xử lý hoặc cần kiểm tra.')
                : 'Đơn hàng đã được hủy thành công.'
        ]);
    }
    public function receivedOrder($id)
    {
        DB::transaction(function () use ($id) {
            $order = Order::where('id', $id)
                ->where('user_id', Auth::id())
                ->where('status', 'processing')
                ->lockForUpdate()
                ->firstOrFail();
            $order->update(['status' => 'completed']);
        });
        return redirect()->back()->with('toastr', [
            'type' => 'success',
            'message' => 'Xác nhận đơn hàng thành công.'
        ]);
    }
}
