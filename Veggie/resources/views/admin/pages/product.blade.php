@extends('layouts.admin')

@section('title', 'Danh sách sản phẩm')

@section('content')
    <!-- page content -->
    <div class="right_col" role="main">
        <div class="">
            <div class="page-title">
                <div class="title_left">
                    <h3>Quản lí sản phẩm <small>Danh sách tất cả sản phẩm</small></h3>
                </div>
            </div>
            <div class="clearfix"></div>

            <div class="row">
                <div class="col-md-12 col-sm-12 ">
                    <div class="x_panel">
                        <div class="x_title">
                            <h2>Danh sách sản phẩm<small></small></h2>
                            <ul class="nav navbar-right panel_toolbox">
                                <li><a class="collapse-link"><i class="fa fa-chevron-up"></i></a>
                                </li>
                                <li><a class="close-link"><i class="fa fa-close"></i></a>
                                </li>
                            </ul>
                            <div class="clearfix"></div>
                        </div>
                        <div class="x_content">
                            <div class="row">

                                <div class="col-md-12 col-sm-12 ">
                                    <div class="x_panel">
                                        <div class="x_content">
                                            <div class="row">
                                                <div class="col-sm-12">
                                                    <div class="card-box table-responsive">
                                                        <p class="text-muted font-13 m-b-30">
                                                            Trang quản lí sản phẩm cho phép admin tạo, chỉnh sửa và xóa các
                                                            sản phẩm.
                                                            Các sản phẩm có tổ chức theo từng nhóm, giúp khách hàng
                                                            dễ dàng tìm kiếm và lựa chọn.
                                                            Dữ liệu được hiển thị dưới dang bảng, hỗ trợ tìm kiếm, sắp xếp
                                                            và thao tác nhanh.
                                                        </p>
                                                        <table id="datatable-buttons" data-admin-live-table="products"
                                                            class="table table-striped table-bordered" style="width:100%">
                                                            <thead>
                                                                <tr>
                                                                    <th>Hình ảnh</th>
                                                                    <th>Tên sản phẩm</th>
                                                                    <th>Danh mục</th>
                                                                    <th>Slug</th>
                                                                    <th>Mô tả</th>
                                                                    <th>Số lượng</th>
                                                                    <th>Giá</th>
                                                                    <th>Đơn vị</th>
                                                                    <th>Trạng thái</th>
                                                                    <th>Chỉnh sửa</th>
                                                                    <th>Xóa</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach ($products as $product)
                                                                    <tr id="product-row-{{ $product->id }}">
                                                                        <td>
                                                                            @if ($product->image_url)
                                                                                <img src="{{ $product->image_url }}" loading="lazy" decoding="async"
                                                                                    alt="{{ $product->name }}"
                                                                                    class="image-product"
                                                                                    style="width: 100px;">
                                                                            @else
                                                                                <span>Không có ảnh</span>
                                                                            @endif
                                                                        </td>
                                                                        <td>{{ $product->name }}</td>
                                                                        <td>{{ $product->category->name }}</td>
                                                                        <td>{{ $product->slug }}</td>
                                                                        <td>{{ $product->description }}</td>
                                                                        <td>{{ $product->stock }}</td>
                                                                        <td>{{ number_format($product->price, 0, ',', '.') }}VNĐ
                                                                        </td>
                                                                        <td>{{ $product->unit }}</td>
                                                                        <td>{{ $product->status == 'in_stock' ? 'Còn hàng' : 'Hết hàng' }}
                                                                        </td>
                                                                        <td>
                                                                            <a class="btn btn-app btn-update-product"
                                                                                href="{{ route('admin.product.edit-form', $product) }}">
                                                                                <i class="fa fa-edit"></i>
                                                                                Chỉnh sửa
                                                                            </a>
                                                                        </td>
                                                                        <td><a class="btn btn-app btn-delete-product"
                                                                                data-id="{{ $product->id }}"><i
                                                                                    class="fa fa-trash"></i>
                                                                                Xóa
                                                                            </a>
                                                                        </td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
