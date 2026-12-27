@extends('layouts.client')
@section('title', 'Chi tiết đơn hàng')
@section('breadcrumb', 'Chi tiết đơn hàng')

@section('content')
    @php
        $shipping = json_decode($order->shipping_address_snapshot ?? '', true) ?: [];
        $subtotal = $order->orderItems->sum(fn ($item) => $item->price * $item->quantity);
        $refund = $order->payment?->refund;
    @endphp
    <section class="liton_shoping-cart-area mb-120 order-detail-page" data-order-status-url="{{ route('orders.status', $order->id) }}">
        <div class="container mt-4">
            @if ((string) session('checkout_success_order_id') === (string) $order->id)
                <div class="alert alert-success" role="status">
                    <strong>Đặt hàng thành công!</strong>
                    @if ($order->payment && $order->payment->payment_method === 'paypal' && $order->payment->status === 'completed')
                        Thanh toán PayPal đã được xác nhận. Bạn có thể theo dõi đơn hàng bên dưới.
                    @elseif ($order->payment && in_array($order->payment->payment_method, ['cash', 'cod'], true))
                        Bạn sẽ thanh toán khi nhận hàng. Bạn có thể theo dõi đơn hàng bên dưới.
                    @else
                        Bạn có thể theo dõi đơn hàng bên dưới.
                    @endif
                </div>
            @endif
            <div class="order-detail-card">
                <div class="order-detail-header">
                    <h3>Chi tiết đơn hàng #{{ $order->id }}</h3>
                    <p class="order-detail-date">Ngày đặt: {{ $order->created_at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y') }}</p>
                </div>

                <div class="order-summary-grid">
                    <div class="order-summary-item">
                        <span class="summary-label">Trạng thái</span>
                        <div class="summary-value" data-order-status role="status" aria-live="polite">
                            @if ($order->status == 'pending')
                                <span class="badge bg-warning">Đang chờ xử lý</span>
                            @elseif ($order->status == 'processing')
                                <span class="badge bg-info">Đang xử lý</span>
                            @elseif ($order->status == 'completed')
                                <span class="badge bg-success">Hoàn thành</span>
                            @elseif (in_array($order->status, ['cancelled', 'canceled'], true))
                                <span class="badge bg-danger">Đã hủy</span>
                            @else
                                <span class="badge bg-secondary">{{ ucfirst($order->status) }}</span>
                            @endif
                        </div>
                    </div>

                    <div class="order-summary-item">
                        <span class="summary-label">Thanh toán</span>
                        <div class="summary-value">
                            @if ($order->payment && in_array($order->payment->payment_method, ['cash', 'cod'], true))
                                <span class="badge bg-primary">Thanh toán khi nhận hàng (COD)</span>
                            @elseif ($order->payment && $order->payment->payment_method === 'paypal')
                                <span class="badge bg-primary">Thanh toán qua PayPal</span>
                            @elseif (!$order->payment)
                                <span class="badge bg-secondary">Chưa có thông tin thanh toán</span>
                            @else
                                <span class="badge bg-secondary">Không xác định</span>
                            @endif
                        </div>
                    </div>

                    <div class="order-summary-item total">
                        <span class="summary-label">Tổng tiền</span>
                        <div class="summary-value total-price">{{ number_format($order->total_price, 0, ',', '.') }} VNĐ
                        </div>
                    </div>
                </div>

                    <div class="refund-status" role="status" data-refund-status @unless($refund) hidden @endunless>
                        <div>
                            <span class="refund-status__label">Hoàn tiền PayPal</span>
                            @if ($refund?->status === 'completed')
                                <strong data-refund-title>Đã hoàn tiền</strong>
                                <p data-refund-description>PayPal đã xác nhận hoàn tiền cho giao dịch này.</p>
                            @elseif (in_array($refund?->status, ['failed', 'unknown'], true))
                                <strong data-refund-title>Đang kiểm tra hoàn tiền</strong>
                                <p data-refund-description>Trạng thái hoàn tiền cần được cửa hàng kiểm tra. Vui lòng liên hệ cửa hàng nếu cần hỗ trợ.</p>
                            @else
                                <strong data-refund-title>Đang xử lý hoàn tiền</strong>
                                <p data-refund-description>Cửa hàng đã ghi nhận yêu cầu hoàn tiền. Vui lòng kiểm tra lại sau hoặc liên hệ cửa hàng để được hỗ trợ.</p>
                            @endif
                        </div>
                    </div>
            </div>

            <div class="order-detail-card mt-4">
                <div class="order-section-head">
                    <h4>Sản phẩm trong đơn hàng</h4>
                </div>
                <div class="table-responsive">
                    <table class="table order-items-table">
                        <thead>
                            <tr>
                                <th>Ảnh</th>
                                <th>Sản phẩm</th>
                                <th>Giá</th>
                                <th>Số lượng</th>
                                <th>Thành tiền</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->orderItems as $item)
                                <tr>
                                    <td>
                                        <img class="order-item-thumb"
                                            src="{{ $item->product?->image_url ?? asset('storage/uploads/products/default_product.webp') }}"
                                            alt="{{ $item->product?->name ?? 'Sản phẩm' }}">
                                    </td>
                                    <td class="order-item-name">{{ $item->product->name }}</td>
                                    <td>{{ number_format($item->price, 0, ',', '.') }} VNĐ</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ number_format($item->price * $item->quantity, 0, ',', '.') }} VNĐ</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="text-end mt-3">
                    <div>Tiền hàng: {{ number_format($subtotal, 0, ',', '.') }} VNĐ</div>
                    @if ($order->discount_code)
                        <div>Giảm giá ({{ $order->discount_code }}): −{{ number_format($order->discount_amount, 0, ',', '.') }} VNĐ</div>
                    @endif
                    <div>Phí giao hàng: {{ $order->shipping_fee !== null ? number_format($order->shipping_fee, 0, ',', '.') . ' VNĐ' : 'Không có dữ liệu' }}</div>
                    <strong>Tổng tiền: {{ number_format($order->total_price, 0, ',', '.') }} VNĐ</strong>
                </div>
            </div>

            <div class="order-detail-card mt-4">
                <div class="order-section-head">
                    <h4>Thông tin giao hàng</h4>
                </div>
                <div class="shipping-grid">
                    <div class="shipping-item"><span>Người nhận:</span> {{ $shipping['full_name'] ?? $order->shippingAddress?->full_name ?? 'Không có dữ liệu' }}</div>
                    <div class="shipping-item"><span>Số điện thoại:</span> {{ $shipping['phone'] ?? $order->shippingAddress?->phone ?? 'Không có dữ liệu' }}</div>
                    <div class="shipping-item shipping-full"><span>Địa chỉ:</span> {{ $shipping['address'] ?? $order->shippingAddress?->address ?? 'Không có dữ liệu' }}
                    </div>
                    <div class="shipping-item"><span>Tỉnh/Thành phố:</span> {{ $shipping['city'] ?? $order->shippingAddress?->city ?? 'Không có dữ liệu' }}</div>
                </div>

                <div data-order-cancel @unless($order->status === 'pending') hidden @endunless>
                    @if ($order->payment?->payment_method === 'paypal')
                        <p class="cancel-order-note">Khi hủy đơn, yêu cầu hoàn tiền PayPal sẽ được xử lý riêng. Bạn có thể theo dõi trạng thái hoàn tiền tại đây.</p>
                    @endif
                    <form action="{{ route('orders.cancel', $order->id) }}" method="POST" class="cancel-order-form"
                        onsubmit="return confirm('Bạn có chắc chắn muốn hủy đơn hàng này?');">
                        @csrf
                        @method('POST')
                        <button type="submit" class="btn btn-danger mt-3">Hủy đơn hàng</button>
                    </form>
                </div>
                <div data-order-received @unless($order->status === 'processing') hidden @endunless>
                    <form action="{{ route('orders.received', $order->id) }}" method="POST" class="received-order-form"
                        onsubmit="return confirm('Đã nhận được đơn hàng');">
                        @csrf
                        @method('POST')
                        <button type="submit" class="btn btn-success mt-3">Đã nhận được hàng</button>
                    </form>
                </div>
            </div>

                <div class="order-detail-card mt-4" data-order-review @unless($order->status === 'completed') hidden @endunless>
                    <div class="order-section-head">
                        <h4>Đánh giá sản phẩm</h4>
                    </div>
                    <div class="table-responsive">
                        <table class="table review-table">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Đánh giá</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order->orderItems as $item)
                                    <tr>
                                        <td>{{ $item->product->name }}</td>
                                        <td>
                                            <a href="{{ route('product.detail', $item->product->slug) }}"
                                                class="btn theme-btn-1 btn-effect-1 review-btn">Đánh giá</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
        </div>
    </section>
@endsection

@push('scripts')
    <script src="{{ asset('assets/clients/js/order-live.js') }}?v={{ filemtime(public_path('assets/clients/js/order-live.js')) }}" defer></script>
@endpush
