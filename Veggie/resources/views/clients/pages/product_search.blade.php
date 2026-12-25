@extends('layouts.client')
@section('title', 'Tìm kiếm sản phẩm')
@section('breadcrumb', 'Tìm kiếm sản phẩm')

@section('content')

    <!-- PRODUCT DETAILS AREA START -->
    <div class="ltn__product-area ltn__product-gutter mb-120">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="tab-content">
                        <div class="tab-pane fade active show" id="liton_product_grid"
                            data-search-live-url="{{ route('search.live') }}"
                            data-search-keyword="{{ $keyword }}" data-search-page="{{ $products->currentPage() }}">
                            <div class="ltn__product-tab-content-inner ltn__product-grid-view">
                                <div class="row">
                                    @forelse ($products as $product)
                                        <div class="col-xl-3 col-lg-4 col-sm-6 col-6">
                                            <div class="ltn__product-item ltn__product-item-3 text-center" data-live-product="{{ $product->id }}">
                                                <div class="product-img">
                                                    <a href="{{ route('product.detail', $product->slug) }}">
                                                        <img src="{{ $product->image_url ?? asset('storage/uploads/products/default_product.webp') }}"
                                                            alt="{{ $product->name }}">
                                                    </a>
                                                    <div class="product-hover-action">
                                                        <ul>
                                                            <li>
                                                                <a href="javascript:void(0)" title="Xem nhanh"
                                                                    data-bs-toggle="modal"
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
                                                                <a href="javascript:void(0)" title="Yêu thích"
                                                                    class="add-to-wishlist" data-id="{{ $product->id }}">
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
                                    @empty
                                        <div class="col-12">
                                            <div class="alert alert-info text-center">
                                                <p>Không tìm thấy sản phẩm nào phù hợp với từ khóa của bạn.</p>
                                            </div>
                                        </div>
                                    @endforelse
                                </div>
                                {{-- Render the modal targets used by the product action buttons. --}}
                                @foreach ($products as $product)
                                    @include('clients.components.include.include_modals')
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- PRODUCT DETAILS AREA END -->

@endsection

@push('scripts')
<script src="{{ asset('assets/clients/js/search-live.js') }}?v={{ filemtime(public_path('assets/clients/js/search-live.js')) }}"></script>
@endpush
