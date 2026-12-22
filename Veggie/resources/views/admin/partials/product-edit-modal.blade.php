<div class="modal fade"
    id="modalUpdate-{{ $product->id }}" tabindex="-1"
    aria-labelledby="productModalLabel"
    aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"
                    id="productModalLabel">Chỉnh sửa
                </h5>
                <button type="button" class="btn-close"
                    data-dismiss="modal"
                    aria-label="Close">
                    <span
                        aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <form id="update-product" method="POST"
                    class="form-horizontal form-label-left"
                    enctype="multipart/form-data">
                    @csrf
                    <div class="item form-group">
                        <label
                            class="col-form-label col-md-3 col-sm-3 label-align"
                            for="product-name">Tên
                            sản phẩm
                            <span
                                class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 ">
                            <input type="text"
                                id="product-name"
                                required
                                class="form-control "
                                value="{{ $product->name }}"
                                name="name">
                        </div>
                    </div>
                    <div class="item form-group">
                        <label
                            class="col-form-label col-md-3 col-sm-3 label-align"
                            for="product-name">Danh mục
                            <span
                                class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 ">
                            <select name="category_id"
                                id="category_id"
                                class="form-control">
                                @foreach ($categories as $category)
                                    <option
                                        value="{{ $category->id }}"
                                        {{ $product->category_id == $category->id ? 'selected' : '' }}>
                                        {{ $category->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="item form-group">
                        <label
                            class="col-form-label col-md-3 col-sm-3 label-align"
                            for="product-description">Mô
                            tả sản phẩm
                            <span
                                class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 ">
                            <input type="text"
                                id="product-description"
                                name="description"
                                required
                                class="form-control"
                                value="{{ $product->description }}">
                        </div>
                    </div>
                    <div class="item form-group">
                        <label
                            class="col-form-label col-md-3 col-sm-3 label-align"
                            for="product-price">Giá
                            <span
                                class="required">*</span>
                        </label>
                        <div class="col-md-6 col-sm-6 ">
                            <input type="text"
                                id="product-price"
                                name="price"
                                required
                                class="form-control"
                                value="{{ $product->price }}">
                        </div>
                    </div>
                    <div class="item form-group">
                        <label
                            class="col-form-label col-md-3 col-sm-3 label-align"
                            for="product-stock">Số
                            lượng
                            <span
                                class="required">*</span>
                        </label>
                        <div
                            class="col-md-6 col-sm-6 ">
                            <input type="number" min="0" step="1" max="2147483647"
                                id="product-stock"
                                name="stock"
                                required
                                class="form-control"
                                value="{{ $product->stock }}">
                        </div>
                    </div>
                    <div class="item form-group">
                        <label
                            class="col-form-label col-md-3 col-sm-3 label-align"
                            for="product-unit">Đơn vị
                            <span
                                class="required">*</span>
                        </label>
                        <div
                            class="col-md-6 col-sm-6 ">
                            <input type="text"
                                id="product-unit"
                                name="unit"
                                required
                                class="form-control"
                                value="{{ $product->unit }}">
                        </div>
                    </div>
                    <div class="item form-group">
                        <img src=""
                            alt="">
                        <label
                            class="col-form-label col-md-3 col-sm-3 label-align"
                            for="product-image">Hình
                            ảnh</label>
                        <div
                            class="col-md-6 col-sm-6 ">
                            <label
                                class="custom-file-upload"
                                for="product-image-{{ $product->id }}">Chọn
                                ảnh</label>
                            <input type="file"
                                id="product-image-{{ $product->id }}"
                                name="images[]"
                                class="product-image"
                                data-id="{{ $product->id }}"
                                accept="image/*"
                                multiple>
                            <div class="image-preview-container-{{ $product->id }}"
                                class="imgae-preview-container image-preview-listproduct"
                                data-id="{{ $product->id }}">
                                @foreach ($product->images as $key => $image)
                                    <img src="{{ asset('storage/' . $image->image) }}"
                                        alt="Ảnh sản phẩm"
                                        style="width: 100px; height: 100px;">
                                @endforeach
                            </div>
                        </div>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button"
                    class="btn btn-secondary"
                    data-dismiss="modal">Đóng</button>
                <button type="button"
                    class="btn btn-primary btn-update-submit-product"
                    data-id="{{ $product->id }}">Lưu
                    thay
                    đổi</button>
            </div>
        </div>
    </div>
</div>
