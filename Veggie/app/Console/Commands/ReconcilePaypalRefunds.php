<?php

namespace App\Console\Commands;

use App\Models\PaymentRefund;
use App\Services\PaypalRefundService;
use Illuminate\Console\Command;

class ReconcilePaypalRefunds extends Command
{
    protected $signature = 'paypal:reconcile-refunds {--limit=50 : Số giao dịch tối đa}';

    protected $description = 'Kiểm tra hoặc tiếp tục các yêu cầu hoàn tiền PayPal Sandbox chưa hoàn tất';

    public function handle(PaypalRefundService $service): int
    {
        $limit = max(1, min(500, (int) $this->option('limit')));
        $ids = PaymentRefund::whereIn('status', ['pending', 'unknown', 'processing'])
            ->where('updated_at', '<=', now()->subMinutes(2))
            ->orderBy('updated_at')->limit($limit)->pluck('id');
        foreach ($ids as $id) {
            $refund = $service->process($id);
            $this->line("#{$refund->id}: {$refund->status}");
        }
        $this->info('Đã kiểm tra ' . $ids->count() . ' yêu cầu.');
        return self::SUCCESS;
    }
}
