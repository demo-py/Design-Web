<?php

namespace Modules\Timesheets\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class InvoicingClient
{
    public function __construct(private BillingReconciliationService $billing) {}

    /** Send a stored batch to the configured, trusted Invoicing endpoint. */
    public function sendBatch(string $company, string $project, int $batchId, int $actor): array
    {
        $batch = $this->billing->invoicingPayload($company, $project, $batchId, $actor);
        if ($batch['status'] === 'confirmed') {
            return ['status' => 'confirmed', 'invoice_ref' => $batch['invoice_ref']];
        }

        $config = config('timesheets_invoicing');
        $endpoint = $config['endpoint'] ?? '';
        $token = $config['token'] ?? '';
        $url = is_string($endpoint) ? parse_url($endpoint) : false;
        if (($config['enabled'] ?? false) !== true || !$url || ($url['scheme'] ?? '') !== 'https'
            || empty($url['host']) || isset($url['user']) || isset($url['pass']) || isset($url['fragment'])
            || !is_string($token) || trim($token) === '') {
            throw new InvoicingException('Kết nối Invoicing chưa được cấu hình HTTPS và token hợp lệ.', 503);
        }

        $payload = $batch;
        unset($payload['status'], $payload['invoice_ref']);
        $timeout = max(1, min(60, (int) ($config['timeout_seconds'] ?? 10)));
        try {
            $response = Http::acceptJson()->asJson()->withToken($token)
                ->withHeaders(['Idempotency-Key' => $batch['request_id']])
                ->withOptions(['allow_redirects' => false])->connectTimeout($timeout)->timeout($timeout)
                ->post($endpoint, $payload);
        } catch (ConnectionException) {
            // The remote side may have received the request. Keep the same batch and key.
            throw new InvoicingException('Mất kết nối Invoicing. Đợt vẫn chờ đối soát; tra cứu hoặc gửi lại cùng request_id.', 502);
        }
        if (!$response->successful()) {
            throw new InvoicingException('Invoicing trả HTTP '.$response->status().'. Đợt vẫn chờ đối soát.', 502);
        }
        $ack = $response->json();
        if (!is_array($ack) || ($ack['request_id'] ?? null) !== $batch['request_id']
            || ($ack['company_ref'] ?? null) !== $company || ($ack['project_ref'] ?? null) !== $project) {
            throw new InvoicingException('Phản hồi Invoicing không khớp đợt. Đợt vẫn chờ đối soát.', 502);
        }
        if (($ack['status'] ?? null) === 'pending_confirmation') {
            return ['status' => 'pending_confirmation'];
        }
        $invoice = $ack['invoice_ref'] ?? null;
        if (($ack['status'] ?? null) !== 'confirmed' || !is_string($invoice)
            || trim($invoice) === '' || mb_strlen($invoice) > 100) {
            throw new InvoicingException('Thiếu xác nhận hóa đơn hợp lệ. Đợt vẫn chờ đối soát.', 502);
        }
        $this->billing->confirmBatch($company, $project, $batchId, $actor, $invoice);
        return ['status' => 'confirmed', 'invoice_ref' => $invoice];
    }
}
