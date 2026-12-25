@if (Auth::check() && $hasPurchased && !$hasReviewed)
    <div class="ltn__comment-reply-area ltn__form-box mb-30">
        <form id="review-form" data-product-id="{{ $product->id }}">
            <h4 class="title-2">Thêm đánh giá</h4>
            <div class="mb-30">
                <div class="add-a-review">
                    <h6>Số sao :</h6>
                    <div class="product-ratting"><ul>
                        @for ($i = 1; $i <= 5; $i++)
                            <li><a href="javascript:void(0)" class="rating-star" data-value="{{ $i }}"><i class="far fa-star"></i></a></li>
                        @endfor
                    </ul></div>
                </div>
            </div>
            <input type="hidden" name="rating" id="rating-value" value="0">
            <div class="input-item input-item-textarea ltn__custom-icon">
                <textarea placeholder="Nhập đánh giá của bạn (tối đa 255 ký tự)..." id="review-content" maxlength="255" required></textarea>
            </div>
            <div class="btn-wrapper"><button class="btn theme-btn-1 btn-effect-1 text-uppercase" type="submit">Gửi</button></div>
        </form>
    </div>
@elseif (Auth::check() && $hasReviewed)
    <p>Bạn đã đánh giá sản phẩm này.</p>
@elseif (Auth::check())
    <p>Bạn có thể đánh giá sau khi xác nhận đã nhận sản phẩm trong đơn hàng.</p>
@endif
