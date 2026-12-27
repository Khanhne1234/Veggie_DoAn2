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
use App\Models\PaypalPaymentAttempt;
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
use Illuminate\Support\Str;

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
        $availableDiscounts = DiscountCode::available()->orderBy('ends_at')->get();

        return view('clients.pages.checkout', compact('addresses', 'defaultAddress', 'cartItems', 'totalPrice', 'availableDiscounts'));
    }

    public function validateStock()
    {
        $cartItems = CartItem::where('user_id', Auth::id())->with('product')->get();

        return $this->stockResponse($this->inventoryIssues($cartItems));
    }

    public function availableDiscounts()
    {
        $availableDiscounts = DiscountCode::available()->orderBy('ends_at')->get();

        return response()->json([
            'html' => view('clients.components.include.checkout-discount-offers', compact('availableDiscounts'))->render(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function quote(Request $request)
    {
        $request->validate(['discount_code' => ['nullable', 'string', 'max:50']]);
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
        $shipping = $this->shippingDetails($address);
        $shippingFee = $shipping['fee'];

        $request->session()->put('checkout_quote', $this->quoteFingerprint(
            $items, $address, $discount?->code, $subtotal, $discountAmount, $shippingFee
        ));

        return response()->json([
            'subtotal' => $subtotal,
            'shipping_fee' => $shippingFee,
            'shipping_zone_label' => $shipping['label'],
            'discount_amount' => $discountAmount,
            'total' => $subtotal - $discountAmount + $shippingFee,
            'paypal_sandbox_rate' => $this->paypalSandboxRate(),
            'paypal_sandbox_usd' => number_format(($subtotal - $discountAmount + $shippingFee) / $this->paypalSandboxRate(), 2, '.', ''),
        ]);
    }

    private function paypalSandboxRate(): float
    {
        $rate = (float) config('services.paypal.sandbox_vnd_per_usd', 23000);
        if (!is_finite($rate) || $rate <= 0) {
            throw new \RuntimeException('Invalid PayPal Sandbox exchange rate.');
        }
        return $rate;
    }

    private function shippingFee(ShippingAddress $address): float
    {
        return $this->shippingDetails($address)['fee'];
    }

    private function shippingDetails(ShippingAddress $address): array
    {
        $version = $address->location_version;
        $zones = config('shipping.provinces.' . $version, []);
        $code = (string) $address->province_code;

        if (!$version || !$code || !$address->ward_code || ($version === 'v1' && !$address->district_code)) {
            throw ValidationException::withMessages([
                'address_id' => 'Vui lòng bổ sung và xác nhận địa chỉ giao hàng trước khi tính phí.',
            ]);
        }

        $options = [
            'local' => ['default_fee', 'Cùng tỉnh/thành'],
            'near' => ['near_fee', 'Tỉnh lân cận'],
            'far' => ['far_fee', 'Tỉnh xa'],
        ];
        foreach ($options as $zone => [$feeKey, $label]) {
            if (in_array($code, $zones[$zone] ?? [], true)) {
                $fee = config('shipping.' . $feeKey);
                if (!is_numeric($fee) || !is_finite((float) $fee) || (float) $fee < 0) {
                    throw new \RuntimeException('Invalid shipping fee configuration.');
                }

                return ['fee' => (float) $fee, 'label' => $label];
            }
        }

        throw ValidationException::withMessages([
            'address_id' => 'Không xác định được khu vực giao hàng. Vui lòng bổ sung và xác nhận địa chỉ.',
        ]);
    }

    private function quoteFingerprint(Collection $items, ShippingAddress $address, ?string $discountCode, $subtotal, $discountAmount, $shippingFee, ?int $userId = null): string
    {
        $data = [
            'user_id' => (int) ($userId ?? Auth::id()),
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
            'paypal_sandbox_rate' => $this->paypalSandboxRate(),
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
            $order = $this->createOrder($request, 'cash');
            $request->session()->forget('checkout_quote');

            return redirect()->route('orders.show', $order->id)->with('checkout_success_order_id', $order->id)->with('toastr', [
                'type' => 'success',
                'message' => 'Đặt hàng thành công! Bạn sẽ thanh toán khi nhận hàng.',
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

    public function preparePaypal(Request $request)
    {
        $request->validate(['discount_code' => ['nullable', 'string', 'max:50']]);
        // This integration is deliberately limited to test transactions.
        if (!$this->paypalSandboxOnly()) {
            return response()->json(['message' => 'Thanh toán PayPal chỉ hỗ trợ môi trường Sandbox.'], 503);
        }
        if (PaypalPaymentAttempt::where('user_id', Auth::id())->whereIn('status', ['capturing', 'unknown', 'needs_review'])->exists()) {
            return response()->json(['message' => 'Bạn có giao dịch PayPal đang được đối soát. Vui lòng liên hệ cửa hàng trước khi thanh toán lại.'], 409);
        }
        $address = ShippingAddress::where('user_id', Auth::id())->findOrFail($request->input('address_id'));
        $items = CartItem::where('user_id', Auth::id())->with('product')->orderBy('product_id')->orderBy('id')->get();
        $issues = $this->inventoryIssues($items);
        if ($issues !== []) {
            return $this->stockResponse($issues);
        }
        $subtotal = $items->sum(fn ($item) => $item->quantity * $item->product->price);
        $discount = $request->filled('discount_code') ? app(DiscountCodeService::class)->validateCode($request->input('discount_code'), $subtotal) : null;
        $discountAmount = $discount ? $discount->discountAmount($subtotal) : 0;
        $shippingFee = $this->shippingFee($address);
        $fingerprint = $this->quoteFingerprint($items, $address, $discount?->code, $subtotal, $discountAmount, $shippingFee);
        $quoted = $request->session()->get('checkout_quote');
        if (!is_string($quoted) || !hash_equals($quoted, $fingerprint)) {
            throw ValidationException::withMessages(['quote' => 'Thông tin đơn hàng đã thay đổi. Vui lòng cập nhật tổng tiền.']);
        }
        $total = $subtotal - $discountAmount + $shippingFee;
        $attempt = PaypalPaymentAttempt::create([
            'user_id' => Auth::id(), 'capture_request_id' => (string) Str::uuid(),
            'quote_fingerprint' => $fingerprint, 'address_id' => $address->id,
            'discount_code' => $discount?->code, 'amount_vnd' => $total,
            'amount_usd' => number_format($total / $this->paypalSandboxRate(), 2, '.', ''),
        ]);
        try {
            $token = $this->paypalToken();
            $created = Http::timeout(15)->withToken($token)
                ->withHeaders(['PayPal-Request-Id' => 'create-' . $attempt->capture_request_id])
                ->post(config('services.paypal.base_url') . '/v2/checkout/orders', [
                    'intent' => 'CAPTURE', 'purchase_units' => [[
                        'amount' => ['currency_code' => 'USD', 'value' => (string) $attempt->amount_usd],
                    ]],
                ])->throw()->json();
            if (!is_string($created['id'] ?? null) || !preg_match('/^[A-Za-z0-9-]+$/', $created['id'])) {
                throw new \RuntimeException('Missing PayPal order ID');
            }
            $attempt->update(['paypal_order_id' => $created['id'], 'status' => 'created']);
            return response()->json(['attempt_id' => $attempt->id, 'order_id' => $created['id']]);
        } catch (\Throwable $exception) {
            report($exception);
            $attempt->update(['status' => 'create_failed', 'last_error' => 'Không thể tạo giao dịch PayPal.']);
            return response()->json(['message' => 'Không thể bắt đầu thanh toán PayPal. Vui lòng thử lại.'], 503);
        }
    }

    public function placeOrderPaypal(Request $request)
    {
        if (!$this->paypalSandboxOnly()) {
            return response()->json(['message' => 'Thanh toán PayPal chỉ hỗ trợ môi trường Sandbox.'], 503);
        }
        $request->validate(['attempt_id' => 'required|integer']);
        $attempt = PaypalPaymentAttempt::where('user_id', Auth::id())->findOrFail($request->input('attempt_id'));
        if (!$attempt->paypal_order_id || !in_array($attempt->status, ['created', 'capturing', 'unknown', 'needs_review', 'completed'], true)) {
            return response()->json(['message' => 'Giao dịch PayPal không hợp lệ.'], 422);
        }
        if ($attempt->status === 'completed') {
            return $this->paypalCompletedResponse($request, $attempt);
        }
        // Serialize capture attempts per customer and re-check the quote before charging.
        // Persist the intent before contacting PayPal, so an interrupted request is recoverable.
        DB::transaction(function () use ($attempt) {
            User::whereKey($attempt->user_id)->lockForUpdate()->firstOrFail();
            $locked = PaypalPaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'created') {
                return;
            }
            if (PaypalPaymentAttempt::where('user_id', $locked->user_id)->whereKeyNot($locked->id)
                ->whereIn('status', ['capturing', 'unknown', 'needs_review'])->exists()) {
                throw ValidationException::withMessages(['payment' => 'Bạn có giao dịch đang được đối soát.']);
            }
            $items = CartItem::where('user_id', $locked->user_id)->orderBy('product_id')->orderBy('id')->lockForUpdate()->get();
            $products = Product::whereIn('id', $items->pluck('product_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            foreach ($items as $item) {
                $item->setRelation('product', $products->get($item->product_id));
            }
            if ($this->inventoryIssues($items) !== []) {
                throw ValidationException::withMessages(['payment' => 'Giỏ hàng đã thay đổi, vui lòng kiểm tra lại.']);
            }
            $address = ShippingAddress::where('user_id', $locked->user_id)->lockForUpdate()->findOrFail($locked->address_id);
            $subtotal = $items->sum(fn ($item) => $item->quantity * $item->product->price);
            $discount = $locked->discount_code ? app(DiscountCodeService::class)->validateCode($locked->discount_code, $subtotal, true) : null;
            $discountAmount = $discount ? $discount->discountAmount($subtotal) : 0;
            $fingerprint = $this->quoteFingerprint($items, $address, $discount?->code, $subtotal, $discountAmount, $this->shippingFee($address), $locked->user_id);
            if (!hash_equals($locked->quote_fingerprint, $fingerprint)) {
                throw ValidationException::withMessages(['payment' => 'Thông tin đơn hàng đã thay đổi, vui lòng báo giá lại.']);
            }
            // Reserve inventory and promotion atomically before capture. Persist the
            // agreed order so reconciliation never depends on the live cart or prices.
            $snapshot = [
                'address' => $address->only(self::ADDRESS_SNAPSHOT_FIELDS),
                'shipping_fee' => $this->shippingFee($address),
                'discount_id' => $discount?->id,
                'discount_code' => $discount?->code,
                'discount_amount' => $discountAmount,
                'total' => $subtotal - $discountAmount + $this->shippingFee($address),
                'items' => $items->map(fn ($item) => [
                    'cart_id' => $item->id, 'product_id' => $item->product_id,
                    'quantity' => (int) $item->quantity, 'price' => (string) $item->product->price,
                ])->all(),
            ];
            foreach ($items as $item) {
                $item->product->decrement('stock', $item->quantity);
            }
            if ($discount) {
                $discount->increment('used_count');
            }
            $locked->update(['status' => 'capturing', 'capture_requested_at' => now(), 'reservation_snapshot' => $snapshot]);
        });
        $attempt->refresh();
        $result = $this->reconcilePaypalAttempt($attempt);
        if ($result === 'completed') {
            return $this->paypalCompletedResponse($request, $attempt->fresh());
        }
        if ($result === 'failed') {
            return response()->json(['success' => false, 'terminal_failed' => true, 'message' => 'PayPal xác nhận giao dịch đã hủy và không thu tiền. Bạn có thể đặt lại đơn hàng.'], 422);
        }
        return response()->json(['success' => false, 'message' => 'Giao dịch đang được đối soát. Không thanh toán lại; vui lòng liên hệ cửa hàng nếu trạng thái chưa cập nhật.'], 202);
    }

    private function paypalCompletedResponse(Request $request, PaypalPaymentAttempt $attempt)
    {
        $order = Order::where('user_id', $attempt->user_id)->find($attempt->order_id);

        if (!$order) {
            return response()->json(['success' => false, 'message' => 'Chưa xác nhận được đơn hàng. Không thanh toán lại; vui lòng liên hệ cửa hàng để được hỗ trợ.'], 202);
        }

        $message = 'Thanh toán PayPal thành công và đơn hàng đã được ghi nhận.';
        $request->session()->flash('checkout_success_order_id', $order->id);
        $request->session()->flash('toastr', ['type' => 'success', 'message' => $message]);

        return response()->json([
            'success' => true,
            'message' => $message,
            'redirect_url' => route('orders.show', ['id' => $order->id]),
        ]);
    }

    /** Reconcile independently of the browser session; safe to retry with the same capture request ID. */
    public function reconcilePaypalAttempt(PaypalPaymentAttempt $attempt): string
    {
        if ($attempt->status === 'completed') {
            return 'completed';
        }
        if (!$this->paypalSandboxOnly() || !$attempt->paypal_order_id
            || !in_array($attempt->status, ['capturing', 'unknown', 'needs_review'], true)) {
            return $attempt->status;
        }
        // Claim briefly under a row lock, but never hold a database transaction across HTTP.
        // A unique lease token fences late workers after a lease expires or is reclaimed.
        $lease = (string) Str::uuid();
        $claimed = PaypalPaymentAttempt::whereKey($attempt->id)
            ->whereIn('status', ['capturing', 'unknown', 'needs_review'])
            ->where(function ($query) { $query->whereNull('lease_until')->orWhere('lease_until', '<', now()); })
            ->update(['lease_token' => $lease, 'lease_until' => now()->addMinutes(2)]);
        if (!$claimed) {
            return PaypalPaymentAttempt::findOrFail($attempt->id)->status;
        }
        $attempt->refresh();
        try {
            $token = $this->paypalToken();
            $base = config('services.paypal.base_url');
            $url = $base . '/v2/checkout/orders/' . $attempt->paypal_order_id;
            $details = Http::timeout(15)->withToken($token)->get($url)->throw()->json();
            if (($details['status'] ?? null) === 'APPROVED' && in_array($attempt->status, ['capturing', 'unknown'], true)) {
                // Never blindly repeat a capture outside a conservative idempotency window.
                if (!$attempt->capture_requested_at || \Illuminate\Support\Carbon::parse($attempt->capture_requested_at)->lt(now()->subHour())) {
                    return $this->finishPaypalAttemptLease($attempt->id, $lease, ['status' => 'needs_review', 'last_error' => 'Yêu cầu capture đã cũ; cần kiểm tra thủ công trước khi xử lý.']);
                }
                // Same key on all retries, including after timeouts or process crashes.
                $details = Http::timeout(15)->withToken($token)->withHeaders([
                    'PayPal-Request-Id' => $attempt->capture_request_id,
                    'Prefer' => 'return=representation',
                ])->post($url . '/capture', (object) [])->throw()->json();
            }
            $capture = data_get($details, 'purchase_units.0.payments.captures.0');
            // VOIDED with no capture is terminal evidence that this order cannot
            // charge; only then release reserved goods and unblock the customer.
            if (!$attempt->capture_id && ($details['status'] ?? null) === 'VOIDED' && !empty($details['purchase_units'])
                && collect($details['purchase_units'])->every(fn ($unit) => empty(data_get($unit, 'payments.captures')))) {
                return $this->releasePaypalReservation($attempt->id, $lease);
            }
            if (($details['status'] ?? null) !== 'COMPLETED' || data_get($capture, 'status') !== 'COMPLETED') {
                return $this->finishPaypalAttemptLease($attempt->id, $lease, ['status' => 'unknown', 'last_error' => 'Chưa xác nhận được giao dịch PayPal.']);
            }
            $captureId = data_get($capture, 'id');
            if (!is_string($captureId) || $captureId === '' || data_get($capture, 'amount.currency_code') !== 'USD'
                || data_get($capture, 'amount.value') !== number_format((float) $attempt->amount_usd, 2, '.', '')) {
                return $this->finishPaypalAttemptLease($attempt->id, $lease, ['status' => 'needs_review', 'last_error' => 'Thông tin thanh toán không khớp báo giá.']);
            }
            $saved = PaypalPaymentAttempt::whereKey($attempt->id)->where('lease_token', $lease)
                ->whereIn('status', ['capturing', 'unknown', 'needs_review'])->update(['capture_id' => $captureId]);
            if (!$saved) {
                return PaypalPaymentAttempt::findOrFail($attempt->id)->status;
            }
            $request = Request::create('/checkout/paypal', 'POST', [
                'address_id' => $attempt->address_id, 'discount_code' => $attempt->discount_code,
                'transactionID' => $captureId,
            ]);
            if ($attempt->reservation_snapshot) {
                $this->createReservedPaypalOrder($attempt, $lease);
            } else {
                // Existing attempts created before reservations were introduced.
                $this->createOrder($request, 'paypal', $attempt, $lease);
            }
            return 'completed';
        } catch (\Throwable $exception) {
            report($exception);
            $attempt->refresh();
            // Capture ID, if present, is persisted before order creation; otherwise the PayPal order ID allows recovery.
            return $this->finishPaypalAttemptLease($attempt->id, $lease, [
                'status' => $attempt->capture_id ? 'needs_review' : 'unknown',
                'last_error' => 'Cần đối soát giao dịch PayPal.',
            ]);
        }
    }

    private function finishPaypalAttemptLease(int $id, string $lease, array $changes): string
    {
        PaypalPaymentAttempt::whereKey($id)->where('lease_token', $lease)
            ->whereIn('status', ['capturing', 'unknown', 'needs_review'])
            ->update($changes + ['lease_token' => null, 'lease_until' => null]);
        return PaypalPaymentAttempt::findOrFail($id)->status;
    }

    private function releasePaypalReservation(int $id, string $lease): string
    {
        return DB::transaction(function () use ($id, $lease) {
            $userId = PaypalPaymentAttempt::whereKey($id)->value('user_id');
            User::whereKey($userId)->lockForUpdate()->firstOrFail();
            $attempt = PaypalPaymentAttempt::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($attempt->lease_token !== $lease || !in_array($attempt->status, ['capturing', 'unknown', 'needs_review'], true)) {
                return $attempt->status;
            }
            $snapshot = $attempt->reservation_snapshot;
            if ($snapshot) {
                foreach (collect($snapshot['items'])->sortBy('product_id') as $item) {
                    $product = Product::whereKey($item['product_id'])->lockForUpdate()->firstOrFail();
                    $product->increment('stock', $item['quantity']);
                }
                if (!empty($snapshot['discount_id'])) {
                    $discount = DiscountCode::whereKey($snapshot['discount_id'])->lockForUpdate()->first();
                    if ($discount && $discount->used_count > 0) {
                        $discount->decrement('used_count');
                    }
                }
            }
            $attempt->update(['status' => 'failed', 'last_error' => 'PayPal đã hủy giao dịch, không có khoản capture.', 'lease_token' => null, 'lease_until' => null]);
            return 'failed';
        });
    }

    private function createReservedPaypalOrder(PaypalPaymentAttempt $attempt, string $lease): Order
    {
        return DB::transaction(function () use ($attempt, $lease) {
            $user = User::whereKey($attempt->user_id)->lockForUpdate()->firstOrFail();
            $attempt = PaypalPaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            if ($attempt->order_id) {
                return Order::findOrFail($attempt->order_id);
            }
            if ($attempt->lease_token !== $lease || !$attempt->capture_id || !$attempt->reservation_snapshot
                || Payment::where('transaction_id', $attempt->capture_id)->exists()) {
                throw new \RuntimeException('Invalid PayPal reservation or reconciliation lease.');
            }
            $snapshot = $attempt->reservation_snapshot;
            $order = Order::create([
                'user_id' => $user->id, 'shipping_address_id' => $attempt->address_id,
                'shipping_address_snapshot' => json_encode($snapshot['address'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                'shipping_fee' => $snapshot['shipping_fee'], 'discount_code' => $snapshot['discount_code'],
                'discount_amount' => $snapshot['discount_amount'], 'total_price' => $snapshot['total'], 'status' => 'pending',
            ]);
            foreach ($snapshot['items'] as $item) {
                OrderItem::create(['order_id' => $order->id, 'product_id' => $item['product_id'], 'quantity' => $item['quantity'], 'price' => $item['price']]);
                // Preserve edits made while payment was being processed.
                $cart = CartItem::where('user_id', $user->id)->whereKey($item['cart_id'])->lockForUpdate()->first();
                if ($cart && $cart->product_id == $item['product_id']) {
                    if ($cart->quantity == $item['quantity']) {
                        $cart->delete();
                    } elseif ($cart->quantity > $item['quantity']) {
                        $cart->decrement('quantity', $item['quantity']);
                    }
                }
            }
            Payment::create(['order_id' => $order->id, 'payment_method' => 'paypal', 'amount' => $snapshot['total'],
                'status' => 'completed', 'paid_at' => now(), 'transaction_id' => $attempt->capture_id]);
            $attempt->update(['order_id' => $order->id, 'status' => 'completed', 'last_error' => null, 'lease_token' => null, 'lease_until' => null]);
            Notification::create(['user_id' => $user->id, 'type' => 'order',
                'message' => 'Có đơn hàng mới từ '.$user->email.' vào lúc '.now()->format('d/m/Y'),
                'link' => '/orders', 'is_read' => false]);
            return $order;
        });
    }

    private function paypalToken(): string
    {
        $token = Http::timeout(15)->asForm()->withBasicAuth(config('services.paypal.client_id'), config('services.paypal.client_secret'))
            ->post(config('services.paypal.base_url') . '/v1/oauth2/token', ['grant_type' => 'client_credentials'])->throw()->json('access_token');
        if (!is_string($token) || $token === '') {
            throw new \RuntimeException('PayPal access token missing');
        }
        return $token;
    }

    private function paypalSandboxOnly(): bool
    {
        return config('services.paypal.mode') === 'sandbox'
            && rtrim((string) config('services.paypal.base_url'), '/') === 'https://api-m.sandbox.paypal.com';
    }

    private function createOrder(Request $request, string $paymentMethod, ?PaypalPaymentAttempt $attempt = null, ?string $lease = null): Order
    {
        $request->validate(['discount_code' => ['nullable', 'string', 'max:50']]);
        return DB::transaction(function () use ($request, $paymentMethod, $attempt, $lease) {
            // All checkout paths take the customer lock before the attempt lock.
            $user = User::whereKey($attempt?->user_id ?? Auth::id())->lockForUpdate()->firstOrFail();
            if ($paymentMethod === 'cash' && PaypalPaymentAttempt::where('user_id', $user->id)->whereIn('status', ['capturing', 'unknown', 'needs_review'])->exists()) {
                throw ValidationException::withMessages(['payment' => 'Bạn có giao dịch PayPal đang được đối soát. Vui lòng liên hệ cửa hàng trước khi đặt hàng lại.']);
            }
            if ($attempt) {
                $attempt = PaypalPaymentAttempt::whereKey($attempt->id)->lockForUpdate()->firstOrFail();
                if ($attempt->order_id) {
                    return Order::findOrFail($attempt->order_id);
                }
                if (!$lease || $attempt->lease_token !== $lease) {
                    throw new \RuntimeException('PayPal reconciliation lease lost');
                }
            }
            // Serialize checkout and cart writes for the same customer.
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
                $fingerprint = $this->quoteFingerprint($cartItems, $address, $discount?->code, $subtotal, $discountAmount, $shippingFee, $user->id);
                if (!$attempt || !$attempt->capture_id || !hash_equals($attempt->quote_fingerprint, $fingerprint)
                    || Payment::where('transaction_id', $attempt->capture_id)->exists()) {
                    throw ValidationException::withMessages(['payment' => 'Giao dịch cần được đối soát.']);
                }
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
            if ($attempt) {
                $attempt->update(['order_id' => $order->id, 'status' => 'completed', 'last_error' => null, 'lease_token' => null, 'lease_until' => null]);
            }
            CartItem::where('user_id', $user->id)->whereIn('id', $cartItems->pluck('id'))->delete();

            Notification::create([
                'user_id' => $user->id,
                'type' => 'order',
                'message' => 'Có đơn hàng mới từ ' . $user->email . ' vào lúc ' . now()->format('d/m/Y'),
                'link' => '/orders',
                'is_read' => false,
            ]);

            return $order;
        });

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
