<?php

namespace App\Http\Controllers\Clients;

use App\Exceptions\CartInventoryException;
use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\DiscountCode;
use App\Models\Notification;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ShippingAddress;
use App\Models\User;
use App\Services\CartInventory;
use App\Services\DiscountCodeService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    private const ADDRESS_SNAPSHOT_FIELDS = [
        'full_name', 'phone', 'address', 'city', 'location_version',
        'province_code', 'province_name', 'district_code', 'district_name',
        'ward_code', 'ward_name', 'street_address',
    ];

    public function index(Request $request)
    {
        $user = Auth::user();
        $cartItems = CartItem::where('user_id', $user->id)->with('product')->get();
        $issues = $this->inventoryIssues($cartItems);

        if ($issues !== []) {
            return $this->redirectToCart($issues);
        }

        $addresses = ShippingAddress::where('user_id', $user->id)->get();
        $defaultAddress = $addresses->where('default', 1)->first() ?? $addresses->first();
        $selectedAddressId = $request->query('address_id', old('address_id'));
        if ($selectedAddressId) {
            $defaultAddress = $addresses->firstWhere('id', $selectedAddressId) ?? $defaultAddress;
        }
        $totalPrice = $cartItems->sum(fn ($item) => $item->quantity * $item->product->price);
        $availableDiscounts = DiscountCode::where('active', true)
            ->where('starts_at', '<=', now())->where('ends_at', '>=', now())
            ->whereColumn('used_count', '<', 'usage_limit')->orderBy('ends_at')->get();

        return view('clients.pages.checkout', compact('addresses', 'defaultAddress', 'cartItems', 'totalPrice', 'availableDiscounts'));
    }

    public function validateStock()
    {
        $cartItems = CartItem::where('user_id', Auth::id())->with('product')->get();

        return $this->stockResponse($this->inventoryIssues($cartItems));
    }

    public function quote(Request $request)
    {
        $address = ShippingAddress::where('user_id', Auth::id())->findOrFail($request->input('address_id'));
        $items = CartItem::where('user_id', Auth::id())->with('product')
            ->orderBy('product_id')->orderBy('id')->get();
        $issues = $this->inventoryIssues($items);
        if ($issues !== []) {
            return $this->stockResponse($issues);
        }

        $subtotal = $items->sum(fn ($item) => $item->quantity * $item->product->price);
        $discount = $request->filled('discount_code')
            ? app(DiscountCodeService::class)->validateCode($request->input('discount_code'), $subtotal)
            : null;
        $discountAmount = $discount ? $discount->discountAmount($subtotal) : 0;
        $shippingFee = $this->shippingFee($address);

        $request->session()->put('checkout_quote', $this->quoteFingerprint(
            $items, $address, $discount?->code, $subtotal, $discountAmount, $shippingFee
        ));

        return response()->json([
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'discount_amount' => $discountAmount,
            'total' => $subtotal - $discountAmount + $shippingFee,
        ]);
    }

    private function shippingFee(ShippingAddress $address): float
    {
        return (float) (config('shipping.city_fees')[$address->city] ?? config('shipping.default_fee', 15000));
    }

    private function quoteFingerprint(Collection $items, ShippingAddress $address, ?string $discountCode, $subtotal, $discountAmount, $shippingFee): string
    {
        $data = [
            'user_id' => (int) Auth::id(),
            'address' => $address->only(['id', ...self::ADDRESS_SNAPSHOT_FIELDS]),
            'items' => $items->map(fn ($item) => [
                'product_id' => (int) $item->product_id,
                'quantity' => (int) $item->quantity,
                'price' => number_format((float) $item->product->price, 2, '.', ''),
            ])->values()->all(),
            'discount_code' => $discountCode,
            'subtotal' => number_format((float) $subtotal, 2, '.', ''),
            'discount' => number_format((float) $discountAmount, 2, '.', ''),
            'shipping' => number_format((float) $shippingFee, 2, '.', ''),
        ];

        return hash('sha256', json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function getAddress(Request $request)
    {
        $address = ShippingAddress::where('id', $request->address_id)
            ->where('user_id', Auth::id())->first();

        if (!$address) {
            return response()->json(['success' => false, 'message' => 'Địa chỉ không tồn tại'], 404);
        }

        return response()->json(['success' => true, 'address' => $address]);
    }

    public function placeOrder(Request $request)
    {
        if ($request->input('payment_method') !== 'cash') {
            return redirect()->back()->withInput()->with('toastr', [
                'type' => 'warning',
                'message' => 'Vui lòng chọn phương thức thanh toán.',
            ]);
        }

        try {
            $this->createOrder($request, 'cash');
            $request->session()->forget('checkout_quote');

            return redirect()->route('account')->with('toastr', [
                'type' => 'success',
                'message' => 'Đặt hàng thành công! Vui lòng kiểm tra email để biết chi tiết đơn hàng.',
            ]);
        } catch (CartInventoryException $exception) {
            return $this->redirectToCart($exception->issues);
        } catch (ValidationException $exception) {
            return redirect()->back()->withInput()->withErrors($exception->errors());
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()->route('checkout')->with('toastr', [
                'type' => 'error',
                'message' => 'Đã có lỗi xảy ra khi đặt hàng. Vui lòng thử lại.',
            ]);
        }
    }

    public function placeOrderPaypal(Request $request)
    {
        try {
            $this->createOrder($request, 'paypal');

            return response()->json([
                'success' => true,
                'message' => 'Đặt hàng thành công! Vui lòng kiểm tra email để biết chi tiết đơn hàng.',
            ]);
        } catch (CartInventoryException $exception) {
            return $this->stockResponse($exception->issues);
        } catch (ValidationException $exception) {
            return response()->json(['message' => $exception->getMessage(), 'errors' => $exception->errors()], 422);
        } catch (\Throwable $exception) {
            report($exception);

            return response()->json([
                'success' => false,
                'message' => 'Đã có lỗi xảy ra khi đặt hàng. Vui lòng thử lại.',
            ], 500);
        }
    }

    private function createOrder(Request $request, string $paymentMethod): Order
    {
        return DB::transaction(function () use ($request, $paymentMethod) {
            // Serialize checkout and cart writes for the same customer.
            $user = User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $cartItems = CartItem::where('user_id', $user->id)
                ->orderBy('product_id')->orderBy('id')->lockForUpdate()->get();
            $products = Product::whereIn('id', $cartItems->pluck('product_id'))
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            foreach ($cartItems as $item) {
                $item->setRelation('product', $products->get($item->product_id));
            }

            // Validate every line against locked, current stock before any writes.
            $issues = $this->inventoryIssues($cartItems);
            if ($issues !== []) {
                throw new CartInventoryException($issues);
            }

            $address = ShippingAddress::where('user_id', $user->id)->lockForUpdate()->find($request->input('address_id'));
            if (!$address) {
                throw ValidationException::withMessages(['address_id' => 'Vui lòng chọn địa chỉ giao hàng hợp lệ.']);
            }
            $subtotal = $cartItems->sum(fn ($item) => $item->quantity * $item->product->price);
            $discount = $request->filled('discount_code')
                ? app(DiscountCodeService::class)->validateCode($request->input('discount_code'), $subtotal, true)
                : null;
            $discountAmount = $discount ? $discount->discountAmount($subtotal) : 0;
            $shippingFee = $this->shippingFee($address);
            $total = $subtotal - $discountAmount + $shippingFee;
            if ($paymentMethod === 'cash') {
                $quotedFingerprint = $request->session()->get('checkout_quote');
                $currentFingerprint = $this->quoteFingerprint($cartItems, $address, $discount?->code, $subtotal, $discountAmount, $shippingFee);
                if (!is_string($quotedFingerprint) || !hash_equals($quotedFingerprint, $currentFingerprint)) {
                    throw ValidationException::withMessages([
                        'quote' => 'Thông tin đơn hàng hoặc số tiền đã thay đổi. Vui lòng kiểm tra tổng tiền và đặt hàng lại.',
                    ]);
                }
            }
            if ($paymentMethod === 'paypal') {
                $this->verifyPaypalPayment($request, $total);
            }

            $order = Order::create([
                'user_id' => $user->id,
                'shipping_address_id' => $address->id,
                'shipping_address_snapshot' => json_encode($address->only(self::ADDRESS_SNAPSHOT_FIELDS), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'shipping_fee' => $shippingFee,
                'discount_code' => $discount?->code,
                'discount_amount' => $discountAmount,
                'total_price' => $total,
                'status' => 'pending',
            ]);

            if ($discount) {
                $discount->increment('used_count');
            }

            foreach ($cartItems as $item) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity,
                    'price' => $item->product->price,
                ]);

                $item->product->stock -= $item->quantity;
                $item->product->save();
            }

            $payment = [
                'order_id' => $order->id,
                'payment_method' => $paymentMethod,
                'amount' => $order->total_price,
                'status' => $paymentMethod === 'paypal' ? 'completed' : 'pending',
                'paid_at' => $paymentMethod === 'paypal' ? now() : null,
            ];

            if ($paymentMethod === 'paypal') {
                $payment['transaction_id'] = $request->input('transactionID');
            }

            Payment::create($payment);
            CartItem::where('user_id', $user->id)->whereIn('id', $cartItems->pluck('id'))->delete();

            if ($paymentMethod === 'cash') {
                Notification::create([
                    'user_id' => $user->id,
                    'type' => 'order',
                    'message' => 'Có đơn hàng mới từ ' . $user->email . ' vào lúc ' . now()->format('d/m/Y'),
                    'link' => '/orders',
                    'is_read' => false,
                ]);
            }

            return $order;
        });
    }

    private function verifyPaypalPayment(Request $request, float $total): void
    {
        $orderId = $request->input('orderID');
        $captureId = $request->input('transactionID');
        if (!is_string($orderId) || !preg_match('/^[A-Za-z0-9-]+$/', $orderId) || !is_string($captureId) || $captureId === '') {
            throw ValidationException::withMessages(['payment' => 'Không xác minh được giao dịch PayPal.']);
        }
        if (Payment::where('transaction_id', $captureId)->exists()) {
            throw ValidationException::withMessages(['payment' => 'Giao dịch PayPal đã được sử dụng.']);
        }
        $baseUrl = config('services.paypal.base_url');
        $token = Http::asForm()->withBasicAuth(config('services.paypal.client_id'), config('services.paypal.client_secret'))
            ->post($baseUrl . '/v1/oauth2/token', ['grant_type' => 'client_credentials'])->throw()->json('access_token');
        $details = Http::withToken($token)->get($baseUrl . '/v2/checkout/orders/' . $orderId)->throw()->json();
        $capture = data_get($details, 'purchase_units.0.payments.captures.0');
        $expected = number_format($total / 23000, 2, '.', '');
        if (data_get($details, 'status') !== 'COMPLETED' || data_get($capture, 'status') !== 'COMPLETED'
            || data_get($capture, 'id') !== $captureId || data_get($capture, 'amount.currency_code') !== 'USD'
            || data_get($capture, 'amount.value') !== $expected) {
            throw ValidationException::withMessages(['payment' => 'Số tiền hoặc trạng thái giao dịch PayPal không hợp lệ.']);
        }
    }

    private function inventoryIssues(Collection $cartItems): array
    {
        if ($cartItems->isEmpty()) {
            return [[
                'code' => 'empty_cart',
                'product_id' => null,
                'name' => '',
                'unit' => '',
                'stock' => 0,
                'cart_quantity' => 0,
                'message' => 'Giỏ hàng của bạn đang trống.',
            ]];
        }

        return CartInventory::issues($cartItems);
    }

    private function redirectToCart(array $issues)
    {
        return redirect()->route('cart')->with('toastr', [
            'type' => 'warning',
            'message' => implode(' ', array_column($issues, 'message')),
        ]);
    }

    private function stockResponse(array $issues)
    {
        $valid = $issues === [];

        return response()->json([
            'success' => $valid,
            'valid' => $valid,
            'message' => $valid ? 'Giỏ hàng đủ tồn kho.' : implode(' ', array_column($issues, 'message')),
            'issues' => $issues,
            'redirect_url' => $valid ? null : route('cart'),
        ], $valid ? 200 : 422);
    }
}
