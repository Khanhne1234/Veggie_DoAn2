@if (!empty($product))
    @php
        $rating = array_key_exists('reviews_avg_rating', $product->getAttributes())
            ? ($product->reviews_avg_rating ?? 0)
            : $product->average_rating;
        $reviewCount = $product->reviews_count ?? $product->reviews->count();
    @endphp
    <ul>
        @for ($i = 1; $i <= 5; $i++)
            @if ($i <= floor($rating))
                <li><a href="javascript:void(0)"><i class="fas fa-star"></i></a></li>
            @elseif ($i == ceil($rating) && $rating - floor($rating) >= 0.5)
                <li><a href="javascript:void(0)"><i class="fas fa-star-half-alt"></i></a></li>
            @else
                <li><a href="javascript:void(0)"><i class="far fa-star"></i></a></li>
            @endif
        @endfor
        <li class="review-total"> <a href="javascript:void(0)"> (
                {{ $reviewCount }} Đánh giá )</a></li>
    </ul>
@else
    <ul>
        @for ($i = 1; $i <= 5; $i++)
            <li><a href="javascript:void(0)"><i class="far fa-star"></i></a></li>
        @endfor
        <li class="review-total"> <a href="javascript:void(0)"> (0 Đánh giá )</a></li>
    </ul>
@endif
