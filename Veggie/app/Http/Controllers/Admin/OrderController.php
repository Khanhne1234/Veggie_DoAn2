<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use App\Mail\InvoiceMail;

class OrderController extends Controller
{
    public function index()
    {
        $order = Order::with('orderItems.product', 'shippingAddress', 'user', 'payment')->get();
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
        $order = Order::with('orderItems.product', 'shippingAddress', 'user', 'payment')->findOrFail($id);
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
        $cancelled = DB::transaction(function () use ($request) {
            $order = Order::lockForUpdate()->findOrFail($request->id);
            if (!in_array($order->status, ['pending', 'processing'], true)) {
                return false;
            }
            foreach ($order->orderItems()->orderBy('product_id')->get() as $item) {
                $item->product()->increment('stock', $item->quantity);
            }
            $order->update(['status' => 'canceled']);
            return true;
        });

        if (!$cancelled) {
            return response()->json(['success' => false, 'message' => 'Không thể hủy đơn hàng đã hoàn tất hoặc đã hủy.'], 409);
        }
        return response()->json(['success' => true, 'message' => 'Hủy đơn hàng thành công']);
    }
}
