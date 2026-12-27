@extends('layouts.admin')

@section('title', 'Chi tiết đơn hàng')

@section('content')
    @php
        $shipping = json_decode($order->shipping_address_snapshot ?? '', true) ?: [];
        $subtotal = $order->orderItems->sum(fn ($item) => $item->price * $item->quantity);
        $refund = $order->payment?->refund;
    @endphp
    <div class="right_col" role="main" data-live-order-id="{{ $order->id }}" data-live-orders-url="{{ route('admin.orders.live-status') }}">
        <p>Trạng thái đơn: <strong data-live-order-status>{{ ['pending' => 'Chờ xử lý', 'processing' => 'Đang xử lý', 'completed' => 'Hoàn thành', 'cancelled' => 'Đã hủy', 'canceled' => 'Đã hủy'][$order->status] ?? 'Không xác định' }}</strong></p>
        <div class="">
            <div class="page-title">
                <div class="title_left">
                    <h3>Hóa đơn</h3>
                </div>
            </div>

            <div class="clearfix"></div>

            <div class="row">
                <div class="col-md-12">
                    <div class="x_panel">
                        <div class="x_title">
                            <h2>Thông tin hóa đơn</h2>
                            <ul class="nav navbar-right panel_toolbox">
                                <li><a class="collapse-link"><i class="fa fa-chevron-up"></i></a>
                                </li>
                                <li><a class="close-link"><i class="fa fa-close"></i></a>
                                </li>
                            </ul>
                            <div class="clearfix"></div>
                        </div>
                        <div class="x_content">
                            @if (session('toastr.message'))
                                <div class="alert {{ session('toastr.type') === 'success' ? 'alert-success' : 'alert-warning' }}" role="status">
                                    {{ session('toastr.message') }}
                                </div>
                            @endif
                            <section class="content invoice">
                                <!-- title row -->
                                <div class="row">
                                    <div class="  invoice-header">
                                        <h1>
                                            <i class="fa fa-globe"></i> Hóa đơn.
                                            <small class="pull-right">Ngày tạo: {{ $order->created_at->copy()->timezone(config('app.display_timezone'))->format('d/m/Y H:i:s') }}</small>
                                        </h1>
                                    </div>
                                    <!-- /.col -->
                                </div>
                                <!-- info row -->
                                <div class="row invoice-info">
                                    <div class="col-sm-4 invoice-col">
                                        Từ
                                        <address>
                                            <strong>{{ $shipping['full_name'] ?? $order->shippingAddress?->full_name ?? 'Không có dữ liệu' }}</strong>
                                            <br>{{ $shipping['address'] ?? $order->shippingAddress?->address ?? 'Không có dữ liệu' }}
                                            <br>{{ $shipping['city'] ?? $order->shippingAddress?->city ?? '' }}
                                            <br>Email: {{ $order->user->email }}
                                            <br>Số điện thoại: {{ $shipping['phone'] ?? $order->shippingAddress?->phone ?? 'Không có dữ liệu' }}
                                        </address>
                                    </div>
                                    <!-- /.col -->
                                    <div class="col-sm-4 invoice-col">
                                        Đến
                                        <address>
                                            <strong>Veggie Store</strong>
                                            <br>Cà mau, Việt Nam
                                            <br>Số điện thoại: 0312345678
                                            <br>Email: mathghack@gmail.com
                                        </address>
                                    </div>
                                    <!-- /.col -->
                                    <div class="col-sm-4 invoice-col">
                                        <b>Order ID: {{ $order->id }}</b>
                                        <br>
                                        <b>Email: {{ $order->user->email }}</b>
                                        <br>
                                        <b>Account: {{ $order->user->name }}</b>
                                    </div>
                                    <!-- /.col -->
                                </div>
                                <!-- /.row -->

                                <!-- Table row -->
                                <div class="row">
                                    <div class="  table">
                                        <table class="table table-striped">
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
                                                            @if ($item->product->image_url)
                                                                <img src="{{ $item->product->image_url }}"
                                                                    alt="{{ $item->product->name }}" class="image-product"
                                                                    style="width: 100px;">
                                                            @else
                                                                <span>Không có ảnh</span>
                                                            @endif
                                                        </td>
                                                        <td>{{ $item->product->name }}</td>
                                                        <td>{{ number_format($item->price, 0, ',', '.') }}VNĐ
                                                        </td>
                                                        <td>{{ $item->quantity }}</td>
                                                        <td>{{ number_format($item->price * $item->quantity, 0, ',', '.') }}VNĐ
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                    <!-- /.col -->
                                </div>
                                <!-- /.row -->

                                <div class="row">
                                    <!-- accepted payments column -->
                                    <div class="col-md-6">
                                        <p class="lead">Phương thức thanh toán:</p>
                                        @if ($order->payment && $order->payment->payment_method == 'paypal')
                                            <img src="{{ asset('assets/admin/images/paypal.png') }}" alt="Paypal"
                                                style="max-height: 80px; max-width: 200px;">
                                        @else
                                            <img src="{{ asset('assets/admin/images/Delivery.jpg') }}"
                                                alt="Thanh toán tiền mặt (COD)"
                                                style="max-height: 80px; max-width: 200px; object-fit: contain;">
                                        @endif
                                        @if ($order->payment && in_array($order->payment->payment_method, ['cash', 'cod'], true))
                                            <p>Trạng thái thu tiền: <span data-live-cash-status>{{ $order->payment->status === 'completed' ? 'Đã xác nhận thu' : 'Chưa xác nhận thu' }}</span></p>
                                                <form action="{{ route('admin.orders.cash.confirm', $order->id) }}" method="POST" class="no-print" data-live-cash-form @unless($order->status === 'completed' && $order->payment->status === 'pending') hidden @endunless onsubmit="return confirm('Xác nhận cửa hàng đã thực sự thu tiền COD cho đơn này?');">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary">Xác nhận đã thu tiền COD</button>
                                                </form>
                                        @endif
                                            <div class="well well-sm no-shadow" data-live-refund @unless($refund) hidden @endunless style="margin-top: 16px;">
                                                <strong>Hoàn tiền PayPal</strong>
                                                <p data-live-refund-status style="margin: 8px 0;">
                                                    @if ($refund?->status === 'completed')
                                                        Đã hoàn tiền
                                                    @elseif ($refund?->status === 'failed')
                                                        Hoàn tiền thất bại, cần kiểm tra
                                                    @elseif ($refund?->status === 'unknown')
                                                        Chưa xác định kết quả, cần đối soát với PayPal
                                                    @else
                                                        Đang xử lý hoàn tiền
                                                    @endif
                                                </p>
                                                    <p class="text-muted" data-live-refund-id @unless($refund?->paypal_refund_id) hidden @endunless style="overflow-wrap: anywhere;">Mã hoàn tiền: {{ $refund?->paypal_refund_id }}</p>
                                                    <div data-live-refund-retry @if (!$refund || $refund->status === 'completed') hidden @endif><p class="text-muted">Kiểm tra kết quả trước khi xử lý lại để tránh hoàn tiền trùng.</p>
                                                    <form action="{{ route('admin.orders.refund.retry', $order->id) }}" method="POST" class="no-print">
                                                        @csrf
                                                        <button type="submit" class="btn btn-default">Kiểm tra lại hoàn tiền</button>
                                                    </form>
                                                    </div>
                                            </div>
                                    </div>
                                    <!-- /.col -->
                                    <div class="col-md-6">
                                        <div class="table-responsive">
                                            <table class="table">
                                                <tbody>
                                                    <tr>
                                                        <th style="width:50%">Tiền hàng:</th>
                                                        <td>{{ number_format($subtotal, 0, ',', '.') }}VNĐ
                                                        </td>
                                                    </tr>
                                                    @if ($order->discount_code)
                                                        <tr>
                                                            <th>Giảm giá ({{ $order->discount_code }})</th>
                                                            <td>−{{ number_format($order->discount_amount, 0, ',', '.') }} VNĐ</td>
                                                        </tr>
                                                    @endif
                                                    <tr>
                                                        <th>Phí giao hàng</th>
                                                        <td>{{ $order->shipping_fee !== null ? number_format($order->shipping_fee, 0, ',', '.') . ' VNĐ' : 'Không có dữ liệu' }}</td>
                                                    </tr>
                                                    <tr>
                                                        <th>Tổng tiền</th>
                                                        <td>{{ number_format($order->total_price, 0, ',', '.') }}VNĐ</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                    <!-- /.col -->
                                </div>
                                <!-- /.row -->

                                <!-- this row will not appear when printing -->
                                <div class="row no-print">
                                    <div class=" ">
                                            <button class="btn btn-default" data-live-active-order @if (in_array($order->status, ['canceled', 'cancelled'], true)) hidden @endif onclick="window.print();"><i
                                                    class="fa fa-print"></i>In hóa đơn</button>
                                            <button class="btn btn-success pull-right send-invoice-mail" data-live-active-order @if (in_array($order->status, ['canceled', 'cancelled'], true)) hidden @endif
                                                data-id="{{ $order->id }}"><i class="fa fa-send"></i>Gửi
                                                hóa đơn</button>
                                                <button class="btn btn-danger pull-right cancel-order" @unless(in_array($order->status, ['pending', 'processing'], true)) hidden @endunless data-id="{{ $order->id }}" data-processing="{{ $order->status === 'processing' ? '1' : '0' }}" data-paypal="{{ $order->payment?->payment_method === 'paypal' ? '1' : '0' }}"><i
                                                        class="fa fa-remove"></i>Hủy đơn hàng</button>
                                            <span class="pull-right text-muted" data-live-cancelled @unless(in_array($order->status, ['canceled', 'cancelled'], true)) hidden @endunless>Đơn hàng đã hủy</span>
                                    </div>
                                </div>
                            </section>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
