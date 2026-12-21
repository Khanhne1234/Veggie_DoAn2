<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Http\Controllers\Clients\CheckoutController;
use App\Models\PaypalPaymentAttempt;
use Illuminate\Support\Facades\Schedule;

// Requires the Laravel scheduler to be running on the host.
Schedule::command('paypal:reconcile-refunds')->everyFiveMinutes()->withoutOverlapping()
    ->when(fn () => config('services.paypal.mode') === 'sandbox');
Schedule::command('paypal:reconcile')->everyFiveMinutes()->withoutOverlapping()
    ->when(fn () => config('services.paypal.mode') === 'sandbox');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('paypal:reconcile {attempt? : Payment attempt ID}', function (CheckoutController $checkout) {
    if (config('services.paypal.mode') !== 'sandbox') {
        $this->error('Đối soát chỉ được bật cho PayPal Sandbox.');
        return 1;
    }
    $query = PaypalPaymentAttempt::whereIn('status', ['capturing', 'unknown', 'needs_review']);
    if ($this->argument('attempt')) {
        $query->whereKey($this->argument('attempt'));
    }
    foreach ($query->orderBy('id')->cursor() as $attempt) {
        $status = $checkout->reconcilePaypalAttempt($attempt);
        $this->line("Attempt #{$attempt->id}: {$status}");
    }
    return 0;
})->purpose('Đối soát giao dịch PayPal Sandbox chưa hoàn tất');
