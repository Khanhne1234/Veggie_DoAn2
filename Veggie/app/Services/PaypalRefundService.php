<?php

namespace App\Services;

use App\Models\PaymentRefund;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaypalRefundService
{
    /** Claim a refund without holding database locks over external requests. */
    public function process(int $id): PaymentRefund
    {
        $refund = DB::transaction(function () use ($id) {
            $refund = PaymentRefund::lockForUpdate()->findOrFail($id);
            if ($refund->status === 'completed' || ($refund->status === 'processing' && $refund->updated_at->gt(now()->subMinutes(2)))) {
                return null;
            }
            // PayPal's idempotency retention is finite. Never blindly re-submit old unknown requests.
            if (!$refund->paypal_refund_id && $refund->first_submitted_at && $refund->first_submitted_at->lt(now()->subDays(30))) {
                $refund->update(['status' => 'unknown', 'last_error' => 'Giao dịch cần đối soát thủ công với PayPal.']);
                return null;
            }
            $refund->update(['status' => 'processing', 'processing_token' => (string) Str::uuid(), 'last_error' => null]);
            return $refund;
        });

        if (!$refund) {
            return PaymentRefund::findOrFail($id);
        }

        // The currently authorised scope is Sandbox only, even if live credentials are configured.
        if (config('services.paypal.mode') !== 'sandbox' || config('services.paypal.base_url') !== 'https://api-m.sandbox.paypal.com') {
            return $this->finish($refund, $refund->first_submitted_at ? 'unknown' : 'failed', 'Chỉ hỗ trợ hoàn tiền PayPal Sandbox.');
        }
        if (!preg_match('/^[A-Za-z0-9-]+$/', $refund->capture_id)) {
            return $this->finish($refund, $refund->first_submitted_at ? 'unknown' : 'failed', 'Thiếu mã giao dịch PayPal hợp lệ.');
        }

        try {
            $base = config('services.paypal.base_url');
            $auth = Http::timeout(15)->asForm()->withBasicAuth(config('services.paypal.client_id'), config('services.paypal.client_secret'))
                ->post($base . '/v1/oauth2/token', ['grant_type' => 'client_credentials']);
            if (!$auth->successful() || !$auth->json('access_token')) {
                return $this->finish($refund, $refund->first_submitted_at ? 'unknown' : 'failed', 'Không thể xác thực với PayPal Sandbox.');
            }
            $http = Http::timeout(15)->withToken($auth->json('access_token'))->acceptJson();
            if ($refund->paypal_refund_id) {
                $response = $http->get($base . '/v2/payments/refunds/' . rawurlencode($refund->paypal_refund_id));
            } else {
                if (!$refund->first_submitted_at) {
                    $marked = PaymentRefund::whereKey($refund->id)->where('processing_token', $refund->processing_token)
                        ->whereNull('first_submitted_at')->update(['first_submitted_at' => now()]);
                    if (!$marked) {
                        return $refund->fresh();
                    }
                }
                $response = $http->withHeaders(['PayPal-Request-Id' => $refund->request_id, 'Prefer' => 'return=representation'])
                    ->withBody('{}', 'application/json')
                    ->post($base . '/v2/payments/captures/' . rawurlencode($refund->capture_id) . '/refund');
            }
            if (!$response->successful()) {
                // 409 and server errors do not establish whether PayPal processed a request.
                $uncertain = $response->status() === 409 || $response->serverError()
                    || (!$refund->paypal_refund_id && $refund->first_submitted_at !== null);
                return $this->finish($refund, $uncertain ? 'unknown' : 'failed', 'PayPal trả về HTTP ' . $response->status() . '.');
            }
            $data = $response->json();
            $refundId = data_get($data, 'id');
            if (!is_string($refundId) || !preg_match('/^[A-Za-z0-9-]+$/', $refundId)) {
                return $this->finish($refund, 'unknown', 'Phản hồi PayPal không có mã hoàn tiền hợp lệ.');
            }
            $status = match (data_get($data, 'status')) {
                'COMPLETED' => 'completed',
                'PENDING' => 'pending',
                'FAILED', 'CANCELLED' => 'failed',
                default => 'unknown',
            };
            $this->updateClaim($refund, [
                'paypal_refund_id' => $refundId,
                'status' => $status,
                'amount' => data_get($data, 'amount.value'),
                'currency' => data_get($data, 'amount.currency_code'),
                'last_error' => $status === 'failed' ? 'PayPal không hoàn tất yêu cầu hoàn tiền.' : null,
                'processed_at' => $status === 'completed' ? now() : null,
            ]);
            return $refund->fresh();
        } catch (ConnectionException $exception) {
            return $this->finish($refund, 'unknown', 'Không xác định được kết quả từ PayPal; cần kiểm tra lại.');
        } catch (\Throwable $exception) {
            report($exception);
            return $this->finish($refund, 'unknown', 'Không xác định được kết quả hoàn tiền; cần kiểm tra lại.');
        }
    }

    private function finish(PaymentRefund $refund, string $status, string $error): PaymentRefund
    {
        $this->updateClaim($refund, ['status' => $status, 'last_error' => $error]);
        return $refund->fresh();
    }

    private function updateClaim(PaymentRefund $refund, array $values): void
    {
        // A timed-out worker must not overwrite the result of a later reconciliation.
        PaymentRefund::whereKey($refund->id)->where('processing_token', $refund->processing_token)
            ->update($values + ['processing_token' => null]);
    }
}
