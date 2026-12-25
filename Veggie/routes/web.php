<?php

use App\Http\Controllers\Clients\AccountController;
use App\Http\Middleware\RedirectIfNotAuthenticated;
use App\Http\Middleware\PreservePollingFlash;
use App\Http\Controllers\Clients\AuthController;
use App\Http\Controllers\Clients\ForgotPasswordController;
use App\Http\Controllers\Clients\HomeController;
use App\Http\Controllers\Clients\ProductController;
use App\Http\Controllers\Clients\CartController;
use App\Http\Controllers\Clients\OrderController;
use App\Http\Controllers\Clients\CheckoutController;
use App\Http\Controllers\Clients\WishlistController;
use App\Http\Controllers\Clients\ContactController;
use App\Http\Controllers\Clients\ReviewController;
use App\Http\Controllers\Clients\SearchController;
use App\Http\Controllers\Clients\ResetPasswordController;
use App\Http\Controllers\Clients\ChatController;
use App\Http\Controllers\Clients\LocationController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/about', function () {
    return view('clients.pages.about');
})->name('about');

Route::get('/service', function () {
    return view('clients.pages.service');
})->name('service');

Route::get('/team', function () {
    return view('clients.pages.team');
})->name('team');

Route::get('/faq', function () {
    return view('clients.pages.faq');
})->name('faq');

//guest
Route::middleware('guest')->group(function () {
    Route::get('/register', [AuthController::class, 'Showregister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:registration')->name('post.register');

    Route::get('/login', [AuthController::class, 'Showlogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:customer-login')->name('post.login');
    Route::post('/activation/resend', [AuthController::class, 'resendActivation'])->middleware('throttle:activation-resend')->name('activation.resend');

    Route::get('/forgot-password', [ForgotPasswordController::class, 'ShowforgotPassword'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'forgotPassword'])->name('post.forgot-password');

    Route::get('/reset-password/{token}', [ResetPasswordController::class, 'ShowresetPassword'])->name('password.reset');
    Route::post('/reset-password', [ResetPasswordController::class, 'resetPassword'])->name('post.reset-password');
});

Route::get('/activate/{token}', [AuthController::class, 'activate'])->name('activate');

Route::middleware(RedirectIfNotAuthenticated::class)->group(function () {
    Route::get('/locations/provinces', [LocationController::class, 'provinces']);
    Route::get('/locations/provinces/{province}/districts', [LocationController::class, 'districts'])->whereNumber('province');
    Route::get('/locations/provinces/{province}/wards', [LocationController::class, 'provinceWards'])->whereNumber('province');
    Route::get('/locations/districts/{district}/wards', [LocationController::class, 'districtWards'])->whereNumber('district');
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
    // Các route khác dành cho người dùng đã đăng nhập
    Route::prefix('account')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('account');
        Route::get('/orders/statuses', [OrderController::class, 'accountStatuses'])->middleware(PreservePollingFlash::class)->name('account.orders.statuses');
        Route::put('/update', [AccountController::class, 'update'])->name('account.update');

        //change password
        Route::get('/change-password', [AccountController::class, 'showChangePasswordForm'])->name('account.change-password');
        Route::post('/change-password', [AccountController::class, 'changePassword'])->name('account.post-change-password');

        //address
        Route::post('/addresses', [AccountController::class, 'addAddress'])->name('account.address.add');
        Route::put('/addresses/{id}', [AccountController::class, 'updateAddress'])->name('account.address.update');
        Route::put('/addresses/{id}/details', [AccountController::class, 'updateAddressDetails'])->name('account.address.details');
        Route::delete('/addresses/{id}', [AccountController::class, 'deleteAddress'])->name('account.address.delete');
    });
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout');
    Route::get('/checkout/discount-offers', [CheckoutController::class, 'availableDiscounts'])->middleware(PreservePollingFlash::class)->name('checkout.discount-offers');
    Route::post('/checkout/validate-stock', [CheckoutController::class, 'validateStock'])->name('checkout.validate-stock');
    Route::post('/checkout/quote', [CheckoutController::class, 'quote'])->name('checkout.quote');
    Route::get('/checkout/get-address', [CheckoutController::class, 'getAddress'])->name('checkout.get-address');
    Route::post('/checkout', [CheckoutController::class, 'placeOrder'])->name('checkout.placeOrder');
    Route::post('/checkout/paypal/prepare', [CheckoutController::class, 'preparePaypal'])->name('checkout.preparePaypal');
    Route::post('/checkout/paypal', [CheckoutController::class, 'placeOrderPaypal'])->name('checkout.placeOrderPaypal');
    Route::get('/csrf-token', function () {
        return response()->json(['token' => csrf_token()]);
    })->name('csrf.token');

    //Order
    Route::get('/order/{id}', [OrderController::class, 'ShowOrders'])->name('orders.show');
    Route::get('/order/{id}/status', [OrderController::class, 'status'])->middleware(PreservePollingFlash::class)->name('orders.status');
    Route::post('/order/{id}/received', [OrderController::class, 'receivedOrder'])->name('orders.received');
    Route::post('/order/{id}/cancel', [OrderController::class, 'cancelOrder'])->name('orders.cancel');
    //Rating
    Route::post('/review', [ReviewController::class, 'createReview'])->name('review.store');
    Route::get('/review/{product}', [ReviewController::class, 'index'])->name('review.index');
    //Wishlist
    Route::get('/wishlist', [WishlistController::class, 'index'])->name('wishlist');
    Route::get('/wishlist/live', [WishlistController::class, 'live'])->middleware(PreservePollingFlash::class)->name('wishlist.live');
    Route::post('/wishlist/add', [WishlistController::class, 'addToWishlist'])->name('wishlist.add');
    Route::post('/wishlist/remove', [WishlistController::class, 'removeFromWishlist'])->name('wishlist.remove');
});

Route::get('/products', [ProductController::class, 'index'])->name('products.index');
Route::get('/products/live', [ProductController::class, 'live'])->middleware(PreservePollingFlash::class)->name('products.live');
Route::get('/products/live-list', [ProductController::class, 'index'])->middleware(PreservePollingFlash::class)->name('products.live-list');
Route::get('/products/filter-live', [ProductController::class, 'filter'])->middleware(PreservePollingFlash::class)->name('products.filter-live');
Route::get('/products/categories-live', function () {
    return response()->json(['categories' => \App\Models\Category::orderBy('id')->get(['id', 'name'])])
        ->header('Cache-Control', 'private, no-store');
})->middleware(PreservePollingFlash::class)->name('products.categories-live');
Route::get('/products/filter', [ProductController::class, 'filter'])->name('products.filter');
//Detail product
Route::get('/product/{slug}', [ProductController::class, 'detail'])->name('product.detail');



//Handel cart
Route::post('/cart/add', [CartController::class, 'addToCart'])->block(10, 10)->name('cart.add');
Route::post('/cart/remove', [CartController::class, 'removeFromCart'])->block(10, 10)->name('cart.remove');
Route::get('/mini-cart', [CartController::class, 'loadMiniCart'])->middleware(PreservePollingFlash::class)->block(10, 10)->name('cart.mini');

//Handle page cart
Route::get('/cart', [CartController::class, 'showCart'])->name('cart');
Route::post('/cart/update', [CartController::class, 'updateCart'])->block(10, 10)->name('cart.update');
Route::post('/cart/remove-cart', [CartController::class, 'removeCart'])->block(10, 10)->name('cart.remove');

//Handle contact
Route::get('/contact', [ContactController::class, 'index'])->name('contact.index');
Route::post('/contact', [ContactController::class, 'sendContact'])->name('contact.send');

//Search
Route::get('/search', [SearchController::class, 'index'])->name('search');
Route::get('/search/live', [SearchController::class, 'index'])->middleware(PreservePollingFlash::class)->name('search.live');

//Chat AI
Route::get('/chat/history', [ChatController::class, 'getHistory'])
    ->middleware(['throttle:60,1', PreservePollingFlash::class])
    ->name('chat.history');
Route::post('/chat/send', [ChatController::class, 'sendMessage'])
    ->middleware('throttle:20,1')
    ->name('chat.send');

require __DIR__ . '/admin.php';
