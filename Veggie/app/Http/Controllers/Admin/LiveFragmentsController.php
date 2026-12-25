<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Models\Order;

class LiveFragmentsController extends Controller
{
    private function responseFor(Request $request, ?View $view = null)
    {
        $content = $view ? ($view->renderSections()['content'] ?? '') : null;
        $navigation = view('admin.partials.top_nagivation')->render();
        // A background read must not consume a message intended for navigation.
        $request->session()->reflash();

        return response()->json(['content' => $content, 'navigation' => $navigation])
            ->header('Cache-Control', 'private, no-store');
    }

    public function navigation(Request $request) { return $this->responseFor($request); }
    public function dashboard(Request $request, DashboardController $controller) { return $this->responseFor($request, $controller->index($request)); }
    public function products(Request $request, ProductController $controller) { return $this->responseFor($request, $controller->index()); }
    public function orders(Request $request)
    {
        $data = $request->validate(['ids' => 'required|array|min:1|max:100', 'ids.*' => 'required|integer|min:1']);
        $orders = Order::with('orderItems.product', 'shippingAddress', 'user', 'payment.refund')
            ->whereIn('id', $data['ids'])->get();

        return $this->responseFor($request, view('admin.pages.orders', ['order' => $orders]));
    }
    public function categories(Request $request, CategoryController $controller) { return $this->responseFor($request, $controller->index()); }
    public function users(Request $request, UsersController $controller) { return $this->responseFor($request, $controller->index($request)); }
    public function discounts(Request $request, DiscountCodeController $controller) { return $this->responseFor($request, $controller->index()); }
    public function notifications(Request $request, NotificationController $controller) { return $this->responseFor($request, $controller->index()); }
}
