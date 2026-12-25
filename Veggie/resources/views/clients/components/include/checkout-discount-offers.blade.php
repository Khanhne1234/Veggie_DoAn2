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
