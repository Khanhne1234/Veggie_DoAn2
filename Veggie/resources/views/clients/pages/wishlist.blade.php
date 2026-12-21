@extends('layouts.client')
@section('title', 'Yêu thích')
@section('breadcrumb', 'Yêu thích')

@section('content')
    <!-- SHOPING CART AREA START -->
    <div class="liton__shoping-cart-area mb-120" data-wishlist-live-url="{{ route('wishlist.live') }}">
        <div class="container">
            <div class="row">
                <div class="col-lg-12">
                    <div class="shoping-cart-inner">
                        <div class="shoping-cart-table table-responsive">
                            <table class="table">
                                <tbody data-wishlist-rows>

                                    @forelse ($wishlist as $item)
                                        <tr data-wishlist-product="{{ $item->product->id }}" style="vertical-align: middle;">
                                            <td class="wishlist-product-remove" data-id="{{ $item->product->id }}">
                                                <button class="ltn__utilize-closecla">×</button>
                                            </td>
                                            <td class="cart-product-image">
                                                <a href="{{ route('product.detail', $item->product->slug) }}">
                                                    <img src="{{ $item->product->image_url }}" alt="Sản phẩm">
                                                </a>
                                            </td>
                                            <td class="cart-product-info">
                                                <h4><a
                                                        href="{{ route('product.detail', $item->product->slug) }}">{{ $item->product->name }}</a>
                                                </h4>
                                            </td>
                                            <td class="cart-product-price" data-wishlist-price>
                                                {{ number_format($item->product->price, 0, ',', '.') }}
                                                VNĐ</td>
                                            <td class="cart-product-stock" data-wishlist-stock>
                                                {{ trim($item->product->status) === 'in_stock' && $item->product->stock > 0 ? 'Còn hàng' : 'Hết hàng' }}
                                            </td>
                                            <td>
                                                <a href="{{ route('product.detail', $item->product->slug) }}"
                                                    class="submit-button-1 " title="Xem sản phẩm">
                                                    <span>Xem sản phẩm</span>
                                                </a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center">Danh sách yêu thích của bạn đang trống
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- SHOPING CART AREA END -->
@endsection

@push('scripts')
    <script src="{{ asset('assets/clients/js/wishlist-live.js') }}?v={{ filemtime(public_path('assets/clients/js/wishlist-live.js')) }}" defer></script>
@endpush
