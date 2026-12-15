<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function ShowOrders($id)
    {
        $order = Order::with(['orderItems.product.firstImage', 'user', 'shippingAddress', 'payment'])->findOrFail($id);

        $userId = Auth::id();
        return view('clients.pages.order_detail', compact('order'));
    }

    public function cancelOrder($id)
    {
        DB::transaction(function () use ($id) {
            $order = Order::where('id', $id)
                ->where('user_id', Auth::id())
                ->lockForUpdate()
                ->firstOrFail();
            abort_unless($order->status === 'pending', 404);

            foreach ($order->orderItems()->orderBy('product_id')->get() as $item) {
                $item->product()->increment('stock', $item->quantity);
            }
            $order->update(['status' => 'cancelled']);
        });
        return redirect()->back()->with('toastr', [
            'type' => 'success',
            'message' => 'Đơn hàng đã được hủy thành công.'
        ]);
    }
    public function receivedOrder($id)
    {
        $order = Order::where('id', $id)
            ->where('user_id', Auth::id())
            ->where('status', 'processing')
            ->firstOrFail();

        //update order status to completed
        $order->update(['status' => 'completed']);
        return redirect()->back()->with('toastr', [
            'type' => 'success',
            'message' => 'Xác nhận đơn hàng thành công.'
        ]);
    }
}
