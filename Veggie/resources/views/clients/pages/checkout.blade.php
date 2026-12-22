@extends('layouts.client')
@section('title', 'Đặt hàng')
@section('breadcrumb', 'Đặt hàng')

@section('content')

    <div class="ltn__checkout-area mb-105">
        <div class="container">
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
            @endif
            <div class="row">
                <div class="col-lg-12">
                    <div class="ltn__checkout-inner">
                        <div class="ltn__checkout-single-content mt-50">
                            <h4 class="title-2">Chi tiết thanh toán</h4>
                            <div class="select-address mb-30 p-4" style="border: 1px solid #e8eef5; border-radius: 8px;">
                                <div class="row align-items-end g-3">
                                    <div class="col-lg-7">
                                        <h6 class="mb-2">Chọn địa chỉ khác</h6>
                                        <select name="address_id" id="list_address" class="input-item w-100">
                                            @forelse ($addresses as $address)
                                                <option value="{{ $address->id }}"
                                                    data-needs-review="{{ !$address->location_version || !$address->province_code || !$address->ward_code || ($address->location_version === 'v1' && !$address->district_code) ? '1' : '0' }}"
                                                    data-review-url="{{ route('account', ['return_to' => 'checkout', 'edit_address_id' => $address->id]) }}"
                                                    {{ $defaultAddress?->id === $address->id ? 'selected' : '' }}>
                                                    {{ $address->full_name }} - {{ $address->city }}
                                                </option>
                                            @empty
                                                <option value="">Chưa có địa chỉ giao hàng</option>
                                            @endforelse
                                        </select>
                                    </div>
                                    <div class="col-lg-5 text-lg-end">
                                        <a href="#new-checkout-address" id="show-checkout-address"
                                            class="btn theme-btn-1 btn-effect-1 text-uppercase px-4 py-2"
                                            style="width: fit-content; min-width: 180px;">
                                            Thêm địa chỉ mới
                                        </a>
                                    </div>
                                </div>
                                @php
                                    $addressNeedsReview = $defaultAddress && (!$defaultAddress->location_version || !$defaultAddress->province_code || !$defaultAddress->ward_code || ($defaultAddress->location_version === 'v1' && !$defaultAddress->district_code));
                                @endphp
                                <div id="legacy-address-notice" class="alert alert-warning mt-3 mb-0" role="status" @unless($addressNeedsReview) hidden @endunless>
                                    Địa chỉ này chưa có đầy đủ mã địa phương. Bạn vẫn có thể sử dụng hoặc
                                    <a id="legacy-address-review" href="{{ $defaultAddress ? route('account', ['return_to' => 'checkout', 'edit_address_id' => $defaultAddress->id]) : route('account', ['return_to' => 'checkout']) }}">bổ sung và xác nhận địa chỉ</a>.
                                </div>
                            </div>

                            <form id="new-checkout-address" action="{{ route('account.address.add') }}" method="POST" class="address-form address-form--checkout mb-30" data-address-form hidden>
                                @csrf
                                <input type="hidden" name="return_to" value="checkout">
                                <h6>Thêm địa chỉ giao hàng</h6>
                                <div class="row">
                                    <div class="col-md-6"><label for="new-name">Họ và tên</label><input id="new-name" name="full_name" required maxlength="255"></div>
                                    <div class="col-md-6"><label for="new-phone">Số điện thoại</label><input id="new-phone" name="phone" type="tel" required maxlength="20"></div>
                                    <div class="col-12">@include('clients.partials.address-location-fields', ['prefix' => 'new'])</div>
                                    <div class="col-12"><label for="new-street">Số nhà, tên đường</label><input id="new-street" name="address" required maxlength="255"></div>
                                </div>
                                <p class="text-danger" data-address-error role="alert"></p>
                                <div class="address-form__actions">
                                    <button class="btn theme-btn-1" type="submit">Lưu địa chỉ</button>
                                    <button class="address-form__cancel" type="button" id="cancel-checkout-address">Hủy</button>
                                </div>
                            </form>

                            <div class="ltn__checkout-single-content-info p-4"
                                style="border: 1px solid #e8eef5; border-radius: 8px;">
                                <h6 class="mb-4">Thông tin cá nhân</h6>
                                <div class="row g-4">
                                    <div class="col-lg-6 col-md-6">
                                        <h6>Họ và tên</h6>
                                        <div class="input-item input-item-name ltn__custom-icon">
                                            <input type="text" name="full_name" readonly placeholder="Họ và tên"
                                                value="{{ old('full_name', $defaultAddress->full_name ?? '') }}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6">
                                        <h6>Số điện thoại</h6>
                                        <div class="input-item input-item-name ltn__custom-icon">
                                            <input type="text" name="phone" readonly placeholder="Số điện thoại"
                                                value="{{ old('phone', $defaultAddress->phone ?? '') }}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6">
                                        <h6>Địa chỉ</h6>
                                        <div class="input-item">
                                            <input type="text" name="address" readonly placeholder="Số nhà và tên đường"
                                                value="{{ old('address', $defaultAddress->address ?? '') }}">
                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-md-6">
                                        <h6>Thành phố</h6>
                                        <div class="input-item">
                                            <input type="text" name="city" readonly placeholder="Thành phố"
                                                value="{{ old('city', $defaultAddress->city ?? '') }}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="ltn__checkout-payment-method mt-50">
                        <h4 class="title-2">Phương thức thanh toán</h4>
                        <form action="{{ route('checkout.placeOrder') }}" method="POST">
                            @csrf
                            <input type="hidden" name="address_id" value="{{ $defaultAddress->id ?? '' }}">
                            <input type="hidden" name="discount_code" id="submitted-discount-code">
                            <div id="checkout_patment">
                                <div class="card">
                                    <h5 class="ltn__card-title">
                                        <input type="radio" name="payment_method" value="cash" id="payment_cod">
                                        <label for="payment_cod">
                                            Thanh toán khi nhận hàng <img
                                                src="{{ asset('assets/clients/img/icons/cash.png') }}"">
                                        </label>
                                    </h5>
                                </div>
                                <div class="card">
                                    <h5 class="collapsed ltn__card-title">
                                        <input type="radio" name="payment_method" value="paypal" id="payment_paypal">
                                        <label for="payment_paypal">
                                            PayPal <img src="{{ asset('assets/clients/img/icons/payment-3.png') }}"
                                                alt="#">
                                        </label>
                                    </h5>
                                </div>
                            </div>
                            <div id="payment-method-warning" class="text-danger mt-2 d-none">
                                Vui lòng chọn phương thức thanh toán.
                            </div>
                            <div class="ltn__payment-note mt-30 mb-30">
                                <p>Dữ liệu cá nhân của bạn sẽ được sử dụng để xử lý đơn hàng, hỗ trợ trải nghiệm của bạn
                                    trên
                                    website này và cho các mục đích khác được mô tả trong chính sách bảo mật của chúng tôi.
                                </p>
                            </div>
                            <button class="btn theme-btn-1 btn-effect-1 text-uppercase" type="submit"
                                id="order_button_cash" disabled>Đặt hàng</button>
                            <div id="paypal-button-container"></div>
                        </form>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="shoping-cart-total checkout-summary mt-50">
                        <h4 class="title-2">Tổng sản phẩm</h4>
                        <div class="checkout-summary__card">
                            <div class="checkout-summary__items">
                                @foreach ($cartItems as $item)
                                    <div class="checkout-summary__product" data-checkout-product="{{ $item->product_id }}" data-quantity="{{ $item->quantity }}" data-price="{{ $item->product->price }}">
                                        <span>{{ $item->product->name }} <span class="checkout-summary__quantity">× {{ $item->quantity }}</span></span>
                                        <span>{{ number_format($item->quantity * $item->product->price, 0, ',', '.') }} đ</span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="checkout-summary__discount">
                                <label for="discount-code">Mã giảm giá</label>
                                <p class="checkout-summary__discount-hint">Chọn ưu đãi đang có hoặc nhập mã và nhấn Áp dụng.</p>
                                <div class="checkout-summary__code">
                                    <input id="discount-code" type="text" placeholder="Nhập mã giảm giá" value="{{ old('discount_code') }}" autocomplete="off" maxlength="50" aria-describedby="quote-message">
                                    <button type="button" id="apply-discount">Áp dụng</button>
                                </div>
                                @if ($availableDiscounts->isNotEmpty())
                                    <details class="checkout-summary__offers" id="discount-offers">
                                        <summary>Chọn mã đang có ({{ $availableDiscounts->count() }})</summary>
                                        <div class="checkout-summary__offer-list">
                                            @foreach ($availableDiscounts as $discount)
                                                <button type="button" class="checkout-summary__offer" data-discount-code="{{ $discount->code }}">
                                                    <span><strong>{{ $discount->code }}</strong><span>Giảm {{ rtrim(rtrim(number_format($discount->value, 2, ',', '.'), '0'), ',') }}{{ $discount->type === 'percent' ? '%' : ' đ' }}</span></span>
                                                    <small>Hết hạn {{ $discount->ends_at->format('d/m/Y H:i') }}</small>
                                                </button>
                                            @endforeach
                                        </div>
                                    </details>
                                @else
                                    <p class="checkout-summary__discount-hint checkout-summary__discount-hint--empty">Hiện chưa có mã đang phát hành. Bạn vẫn có thể nhập mã của mình.</p>
                                @endif
                                <p id="quote-message" role="status" aria-live="polite"></p>
                            </div>

                            <div class="checkout-summary__amounts">
                                <div><span>Tạm tính</span><span id="checkout-subtotal">{{ number_format($totalPrice, 0, ',', '.') }} đ</span></div>
                                <div><span>Phí vận chuyển</span><span id="shipping-fee">{{ number_format(15000, 0, ',', '.') }} đ</span></div>
                                <div><span>Giảm giá</span><span id="discount-amount">0 đ</span></div>
                            </div>
                            <div class="checkout-summary__total">
                                <span>Tổng tiền</span>
                                <strong class="totalPrice_Checkout" data-total-vnd="{{ $totalPrice + 15000 }}">{{ number_format($totalPrice + 15000, 0, ',', '.') }} đ</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script src="{{ asset('assets/clients/js/address-form.js') }}"></script>
<script src="{{ asset('assets/clients/js/checkout-address.js') }}?v={{ filemtime(public_path('assets/clients/js/checkout-address.js')) }}"></script>
@endpush
