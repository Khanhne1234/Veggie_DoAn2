@extends('layouts.client')
@section('title', 'Chi tiết sản phẩm')
@section('breadcrumb', 'Chi tiết sản phẩm')

@section('content')


    <!-- SHOP DETAILS AREA START -->
    <div class="ltn__shop-details-area pb-85">
        <div class="container">
            <div class="row">
                <div class="col-lg-12 col-md-12">
                    <div class="ltn__shop-details-inner mb-60">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="ltn__shop-details-img-gallery">
                                    <div class="ltn__shop-details-large-img">
                                        <div class="single-large-img">
                                            @forelse ($product->images as $image)
                                                <a href="{{ asset('storage/' . $image->image) }}"
                                                    data-rel="lightcase:myCollection">
                                                    <img src="{{ asset('storage/' . $image->image) }}"
                                                        alt="{{ $product->name }}">
                                                </a>
                                            @empty
                                                <img src="{{ asset('storage/uploads/products/default_product.webp') }}"
                                                    alt="{{ $product->name }}">
                                            @endforelse
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="modal-product-info shop-details-info pl-0" data-live-product="{{ $product->id }}">
                                    <div class="product-ratting">
                                        @include('clients.components.include.rating', [
                                            'product' => $product,
                                        ])
                                    </div>
                                    <h3><span data-live-name>{{ $product->name }}</span> <span class="product-stock-inline">(<span data-live-stock aria-live="polite">{{ $product->status === 'in_stock' && $product->stock > 0 ? 'Còn '.$product->stock : 'Hết hàng' }}</span>)</span></h3>
                                    <div class="product-price">
                                        <span data-live-price>{{ number_format($product->price, 0, ',', '.') }} VNĐ</span>
                                    </div>
                                    <div class="modal-product-meta ltn__product-details-menu-1">
                                        <ul>
                                            <li>
                                                <strong>Categories:</strong>
                                                <span>
                                                    <a href="javascript:void(0)">{{ $product->category->name }}</a>
                                                </span>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="ltn__product-details-menu-2">
                                        <ul>
                                            <li>
                                                <div class="cart-plus-minus">
                                                    <div class="dec qtybutton">-</div>
                                                    <input type="text" value="1" name="qtybutton"
                                                        class="cart-plus-minus-box" readonly
                                                        data-max="{{ $product->stock }}" data-id="{{ $product->id }}"
                                                        data-name="{{ $product->name }}" data-unit="{{ trim($product->unit ?? '') ?: 'sản phẩm' }}">
                                                    <div class="inc qtybutton">+</div>
                                                </div>
                                            </li>
                                            <li>
                                                <a href="javascript:void(0)"
                                                    class="theme-btn-1 btn btn-effect-1 add-to-cart-btn"
                                                    title="Thêm vào giỏ hàng" data-id="{{ $product->id }}" aria-disabled="{{ $product->stock <= 0 || $product->status !== 'in_stock' ? 'true' : 'false' }}">
                                                    <i class="fas fa-shopping-cart"></i>
                                                    <span>Thêm vào giỏ hàng</span>
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                    <div class="ltn__product-details-menu-3">
                                        <ul>
                                            <li>
                                                <a href="javascript:void(0)" title="Yêu thích" class="add-to-wishlist"
                                                    data-id="{{ $product->id }}">
                                                    <i class="far fa-heart"></i></a>
                                                <span>Thêm vào danh sách yêu thích</span>
                                            </li>
                                        </ul>
                                    </div>
                                    <hr>
                                    <div class="ltn__social-media">
                                        <ul>
                                            <li>Chia sẻ:</li>
                                            <li><a href="#" title="Facebook"><i class="fab fa-facebook-f"></i></a>
                                            </li>
                                            <li><a href="#" title="Twitter"><i class="fab fa-twitter"></i></a></li>
                                            <li><a href="#" title="Linkedin"><i class="fab fa-linkedin"></i></a>
                                            </li>
                                            <li><a href="#" title="Instagram"><i class="fab fa-instagram"></i></a>
                                            </li>

                                        </ul>
                                    </div>
                                    <hr>
                                    <div class="ltn__safe-checkout">
                                        <h5>Garantie thanh toán an toàn</h5>
                                        <img src="{{ asset('assets/clients/img/icons/payment-2.png') }}"
                                            alt="Payment Image">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Shop Tab Start -->
                    <div class="ltn__shop-details-tab-inner ltn__shop-details-tab-inner-2">
                        <div class="ltn__shop-details-tab-menu">
                            <div class="nav">
                                <a class="active show" data-bs-toggle="tab" href="#liton_tab_details_description">Mô tả</a>
                                <a data-bs-toggle="tab" href="#liton_tab_details_reviews" class="">Đánh giá</a>
                            </div>
                        </div>
                        <div class="tab-content">
                            <div class="tab-pane fade active show" id="liton_tab_details_description">
                                <div class="ltn__shop-details-tab-content-inner">
                                    <h4 class="title-2">Mô tả sản phẩm</h4>
                                    <p>{{ $product->description }}</p>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="liton_tab_details_reviews">
                                <div class="ltn__shop-details-tab-content-inner">
                                    <h4 class="title-2">Đánh giá khách hàng</h4>
                                    <div class="product-ratting">
                                        <ul>
                                            @for ($i = 1; $i <= 5; $i++)
                                                @if ($i <= floor($averageRating))
                                                    <li><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
                                                @elseif ($i == ceil($averageRating) && $averageRating - floor($averageRating) >= 0.5)
                                                    <li><a href="javascript:void(0)"><i
                                                                class="fas fa-star-half-alt"></i></a></li>
                                                @else
                                                    <li><a href="javascript:void(0)"><i class="far fa-star"></i></a></li>
                                                @endif
                                            @endfor
                                            <li class="review-total"> <a href="javascript:void(0)"> (
                                                    {{ $product->reviews->count() }} Đánh giá )</a></li>
                                        </ul>
                                    </div>
                                    <hr>
                                    <!-- comment-area -->
                                    <div class="ltn__comment-area mb-30">
                                        <div class="ltn__comment-inner">
                                            @include('clients.components.include.review-list', [
                                                'product' => $product,
                                            ])
                                        </div>
                                    </div>
                                    <!-- comment-reply -->
                                    @if (Auth::check() && $hasPurchased && !$hasReviewed)
                                        <div class="ltn__comment-reply-area ltn__form-box mb-30">
                                            <form id="review-form" data-product-id="{{ $product->id }}">
                                                <h4 class="title-2">Thêm đánh giá</h4>
                                                <div class="mb-30">
                                                    <div class="add-a-review">
                                                        <h6>Số sao :</h6>
                                                        <div class="product-ratting">
                                                            <ul>
                                                                @for ($i = 1; $i <= 5; $i++)
                                                                    <li><a href="javascript:void(0)" class="rating-star"
                                                                            data-value="{{ $i }}"><i
                                                                                class="far fa-star"></i></a></li>
                                                                @endfor
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                                <input type="hidden" name="rating" id="rating-value" value="0">
                                                <div class="input-item input-item-textarea ltn__custom-icon">
                                                    <textarea placeholder="Nhập đánh giá của bạn (tối đa 255 ký tự)..." id="review-content" maxlength="255" required></textarea>
                                                </div>
                                                <div class="btn-wrapper">
                                                    <button class="btn theme-btn-1 btn-effect-1 text-uppercase"
                                                        type="submit">Gửi</button>
                                                </div>
                                            </form>
                                        </div>
                                    @elseif (Auth::check() && $hasReviewed)
                                        <p>Bạn đã đánh giá sản phẩm này.</p>
                                    @elseif (Auth::check())
                                        <p>Bạn có thể đánh giá sau khi xác nhận đã nhận sản phẩm trong đơn hàng.</p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- Shop Tab End -->
                </div>
            </div>
        </div>
    </div>
    <!-- SHOP DETAILS AREA END -->
    @include('clients.components.include.include_modals')

    <!-- PRODUCT SLIDER AREA START -->
    <div class="ltn__product-slider-area ltn__product-gutter pb-70">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="section-title-area ltn__section-title-2">
                        <h1 class="section-title">Sản phẩm liên quan<span>.</span></h1>
                    </div>
                </div>
            </div>
            <div class="row ltn__related-product-slider-one-active slick-arrow-1">
                @foreach ($relatedProducts as $product)
                    <div class="col-lg-12">
                        <div class="ltn__product-item ltn__product-item-3 text-center" data-live-product="{{ $product->id }}">
                            <div class="product-img">
                                <a href="{{ route('product.detail', $product->slug) }}">
                                    <img src="{{ $product->image_url ?? asset('storage/uploads/products/default_product.webp') }}"
                                        alt="{{ $product->name }}"></a>
                                <div class="product-hover-action">
                                    <ul>
                                        <li>
                                            <a href="javascript:void(0)" title="Xem nhanh" data-bs-toggle="modal"
                                                data-bs-target="#quick_view_modal-{{ $product->id }}">
                                                <i class="far fa-eye"></i>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0)" title="Thêm vào giỏ hàng"
                                                class="add-to-cart-btn" data-id="{{ $product->id }}" aria-disabled="{{ $product->stock <= 0 || $product->status !== 'in_stock' ? 'true' : 'false' }}">
                                                <i class="fas fa-shopping-cart"></i>
                                            </a>
                                        </li>
                                        <li>
                                            <a href="javascript:void(0)" title="Yêu thích" class="add-to-wishlist"
                                                data-id="{{ $product->id }}">
                                                <i class="far fa-heart"></i></a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                            <div class="product-info">
                                <div class="product-ratting">
                                    @include('clients.components.include.rating', [
                                        'product' => $product,
                                    ])
                                </div>
                                <h2 class="product-title"><a
                                        href="{{ route('product.detail', $product->slug) }}" data-live-name>{{ $product->name }}</a> <span class="product-stock-inline">(<span data-live-stock>{{ $product->status === 'in_stock' && $product->stock > 0 ? 'Còn '.$product->stock : 'Hết hàng' }}</span>)</span>
                                </h2>
                                <div class="product-price">
                                    <span data-live-price>{{ number_format($product->price, 0, ',', '.') }} VNĐ</span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
    <!-- PRODUCT SLIDER AREA END -->

    @foreach ($relatedProducts as $product)
        @include('clients.components.include.include_modals')
    @endforeach

@endsection
