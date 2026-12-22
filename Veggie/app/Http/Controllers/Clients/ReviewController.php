<?php

namespace App\Http\Controllers\Clients;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReviewController extends Controller
{
    public function index(Product $product)
    {
        $product->load(['reviews' => function ($query) {
            $query->latest();
        }, 'reviews.user']);

        return view('clients.components.include.review-list', compact('product'))->render();
    }


    //Hiển thị danh sách đánh giá cho một sản phẩm
    public function createReview(Request $request)
    {
        $validated = $request->validate([
            'product_id' => 'required|integer|exists:products,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'required|string|max:255',
        ], ['comment.max' => 'Nội dung đánh giá không được vượt quá 255 ký tự.']);

        DB::transaction(function () use ($validated) {
            // Serializing per customer makes the existence check safe across
            // concurrent submissions without altering existing review data.
            $user = User::whereKey(Auth::id())->lockForUpdate()->firstOrFail();
            $productId = (int) $validated['product_id'];

            if (!Review::hasCompletedPurchase($user->id, $productId)) {
                throw ValidationException::withMessages(['product_id' => 'Bạn chỉ có thể đánh giá sản phẩm từ đơn hàng đã hoàn thành.']);
            }
            if (Review::where('user_id', $user->id)->where('product_id', $productId)->exists()) {
                throw ValidationException::withMessages(['product_id' => 'Bạn đã đánh giá sản phẩm này.']);
            }

            Review::create([
                'user_id' => $user->id,
                'product_id' => $productId,
                'rating' => $validated['rating'],
                'comment' => $validated['comment'],
            ]);
        });

        return response()->json(['status' => 'success', 'message' => 'Đánh giá đã được thêm thành công!'], 201);
    }
}
