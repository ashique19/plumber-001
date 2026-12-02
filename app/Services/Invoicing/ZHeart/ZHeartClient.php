<?php

namespace App\Services\Invoicing\ZHeart;

use App\Business\BusinessContext;
use App\Models\BusinessSetting;
use App\Support\Invoicing\ZHeartApiUserMessage;
use App\Support\Invoicing\ZHeartConnectionTestReport;
use App\Support\Invoicing\ZHeartCredentials;
use App\Support\Invoicing\ZHeartZatcaPayloadNormalizer;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class ZHeartClient
{
    /**
     * @param  array<string, mixed>  $invoicePayload
     * @return array{data: array<string, mixed>, request_id: ?string}
     */
    public function sign(array $invoicePayload): array
    {
        return $this->invoiceCall('invoices/sign', $invoicePayload, (int) config('zheart.timeout_sign_seconds', 45));
    }

    /**
     * @param  array<string, mixed>  $invoicePayload
     * @return array{data: array<string, mixed>, request_id: ?string}
     */
    public function report(array $invoicePayload): array
    {
        return $this->invoiceCall('invoices/report', $invoicePayload, (int) config('zheart.timeout_submit_seconds', 120));
    }

    /**
     * @param  array<string, mixed>  $invoicePayload
     * @return array{data: array<string, mixed>, request_id: ?string}
     */
    public function clear(array $invoicePayload): array
    {
        return $this->invoiceCall('invoices/clear', $invoicePayload, (int) config('zheart.timeout_submit_seconds', 120));
    }

    public function health(): bool
    {
        return $this->testConnection()['ok'];
    }

    /**
     * @return array{
     *     ok: bool,
     *     health_ok: bool,
     *     auth_ok: bool,
     *     message: string,
     *     http_status: ?int,
     *     severity: 'ok'|'error'|'warn',
     *     reason: ?string,
     *     card: ?array<string, mixed>,
     *     warnings: list<string>
     * }
     */
    public function testConnection(?string $baseUrl = null, ?string $apiKey = null, ?BusinessSetting $business = null): array
    {
        $base = rtrim($baseUrl ?? $this->baseUrl(), '/');
        $apiKey ??= $this->resolveApiKey();
        $business ??= BusinessContext::get();

        if ($base === '' || $apiKey === null || $apiKey === '') {
            return [
                'ok' => false,
                'health_ok' => false,
                'auth_ok' => false,
                'message' => __('business.zheart.test_reason_not_configured'),
                'http_status' => null,
                'severity' => 'error',
                'reason' => 'not_configured',
                'card' => null,
                'warnings' => [],
                'request_id' => $requestId ?? null,
            ];
        }

        $timeout = (int) config('zheart.timeout_health_seconds', 5);
        $healthOk = false;

        try {
            $health = Http::timeout($timeout)
                ->acceptJson()
                ->get($base.'/api/v1/health');
            $healthOk = $health->successful() && ($health->json('status') === 'ok');
        } catch (\Throwable) {
            $healthOk = false;
        }

        $authStatus = null;
        /** @var array<string, mixed>|null $authBody */
        $authBody = null;
        $auth = null;

        try {
            $auth = Http::timeout($timeout)
                ->acceptJson()
                ->withToken($apiKey)
                ->get($base.'/api/v1/auth');
            $authStatus = $auth->status();
            $payload = $auth->json();
            $authBody = is_array($payload) ? $payload : null;
        } catch (\Throwable) {
            $authStatus = null;
        }

        $requestId = self::requestIdFrom($auth);

        if ($authStatus === 200 && is_array($authBody) && ($authBody['status'] ?? '') === 'ok') {
            $report = ZHeartConnectionTestReport::successFromAuthPayload($authBody, $business);
            $notReady = $report['ready'] === false;

            return [
                'ok' => true,
                'health_ok' => $healthOk,
                'auth_ok' => true,
                'message' => $report['message'],
                'http_status' => 200,
                'severity' => $notReady ? 'warn' : 'ok',
                'reason' => $notReady ? 'not_ready' : null,
                'card' => $report['card'],
                'warnings' => $report['warnings'],
                'ready' => $report['ready'],
                'issues' => $report['issues'],
                'request_id' => $requestId,
            ];
        }

        if ($authStatus === 404) {
            $failure = ZHeartConnectionTestReport::failureReason(404, $healthOk, $authBody, $requestId);

            return [
                'ok' => false,
                'health_ok' => $healthOk,
                'auth_ok' => false,
                'message' => $failure['message'],
                'http_status' => 404,
                'severity' => 'warn',
                'reason' => $failure['reason'],
                'card' => null,
                'warnings' => [],
                'request_id' => $requestId ?? null,
            ];
        }

        if (in_array($authStatus, [401, 403], true)) {
            $failure = ZHeartConnectionTestReport::failureReason($authStatus, $healthOk, $authBody, $requestId);

            return [
                'ok' => false,
                'health_ok' => $healthOk,
                'auth_ok' => false,
                'message' => $failure['message'],
                'http_status' => $authStatus,
                'severity' => 'error',
                'reason' => $failure['reason'],
                'card' => null,
                'warnings' => [],
                'request_id' => $requestId ?? null,
            ];
        }

        $failure = ZHeartConnectionTestReport::failureReason($authStatus, $healthOk, $authBody, $requestId);

        return [
            'ok' => false,
            'health_ok' => $healthOk,
            'auth_ok' => false,
            'message' => $failure['message'],
            'http_status' => $authStatus,
            'severity' => $failure['reason'] === 'outdated' ? 'warn' : 'error',
            'reason' => $failure['reason'],
            'card' => null,
            'warnings' => [],
            'request_id' => $requestId,
        ];
    }

    /**
     * GET /api/v1/vat-returns
     *
     * @return array{data: array<string, mixed>, request_id: ?string}
     */
    public function listVatReturns(): array
    {
        return $this->vatReturnJsonCall('get', 'vat-returns');
    }

    /**
     * GET /api/v1/vat-returns/{periodKey}
     *
     * @return array{data: array<string, mixed>, request_id: ?string}
     */
    public function getVatReturn(string $periodKey): array
    {
        return $this->vatReturnJsonCall('get', 'vat-returns/'.rawurlencode($periodKey));
    }

    /**
     * PUT /api/v1/vat-returns/{periodKey}/inputs
     *
     * @param  array<string, mixed>  $inputs
     * @return array{data: array<string, mixed>, request_id: ?string}
     */
    public function updateVatReturnInputs(string $periodKey, array $inputs): array
    {
        return $this->vatReturnJsonCall('put', 'vat-returns/'.rawurlencode($periodKey).'/inputs', $inputs);
    }

    /**
     * GET /api/v1/vat-returns/{periodKey}/pack.pdf
     *
     * @return array{body: string, content_type: string, filename: string, request_id: ?string}
     */
    public function downloadVatReturnPackPdf(string $periodKey): array
    {
        return $this->vatReturnDownloadCall(
            'vat-returns/'.rawurlencode($periodKey).'/pack.pdf',
            'application/pdf',
            "vat-return-{$periodKey}.pdf",
        );
    }

    /**
     * GET /api/v1/vat-returns/{periodKey}/sales-register.csv
     *
     * @return array{body: string, content_type: string, filename: string, request_id: ?string}
     */
    public function downloadVatReturnSalesRegisterCsv(string $periodKey): array
    {
        return $this->vatReturnDownloadCall(
            'vat-returns/'.rawurlencode($periodKey).'/sales-register.csv',
            'text/csv; charset=UTF-8',
            "vat-sales-register-{$periodKey}.csv",
        );
    }

    /**
     * @param  'get'|'put'  $method
     * @param  array<string, mixed>|null  $payload
     * @return array{data: array<string, mixed>, request_id: ?string}
     */
    private function vatReturnJsonCall(string $method, string $path, ?array $payload = null): array
    {
        $base = $this->baseUrl();
        $apiKey = $this->resolveApiKey();
        if ($base === '' || $apiKey === null || $apiKey === '') {
            throw new ZHeartApiException(__('zheart_api.not_configured'), 0);
        }

        $url = $base.'/api/v1/'.$path;
        $timeoutSeconds = (int) config('zheart.timeout_sign_seconds', 45);

        try {
            $pending = Http::timeout($timeoutSeconds)
                ->acceptJson()
                ->withToken($apiKey);

            $response = $method === 'put'
                ? $pending->put($url, $payload ?? [])
                : $pending->get($url);
        } catch (ConnectionException $e) {
            throw new ZHeartApiException(__('zheart_api.server_error', ['id' => '—']), 503, null, null, $e);
        }

        $requestId = self::requestIdFrom($response);
        $json = $response->json();

        if ($response->successful() && is_array($json)) {
            $data = array_key_exists('data', $json) && is_array($json['data'])
                ? $json['data']
                : $json;

            return [
                'data' => $data,
                'request_id' => $requestId,
            ];
        }

        $status = $response->status();
        $message = ZHeartApiUserMessage::fromResponse($status, is_array($json) ? $json : null, $requestId);
        $errorCode = is_string(data_get($json, 'data.error')) ? (string) data_get($json, 'data.error') : null;

        throw new ZHeartApiException(
            $message,
            $status,
            $requestId,
            $errorCode,
            null,
            is_array($json) ? $json : null,
        );
    }

    /**
     * @return array{body: string, content_type: string, filename: string, request_id: ?string}
     */
    private function vatReturnDownloadCall(string $path, string $fallbackContentType, string $fallbackFilename): array
    {
        $base = $this->baseUrl();
        $apiKey = $this->resolveApiKey();
        if ($base === '' || $apiKey === null || $apiKey === '') {
            throw new ZHeartApiException(__('zheart_api.not_configured'), 0);
        }

        $url = $base.'/api/v1/'.$path;
        $timeoutSeconds = (int) config('zheart.timeout_sign_seconds', 45);

        try {
            $response = Http::timeout($timeoutSeconds)
                ->withToken($apiKey)
                ->get($url);
        } catch (ConnectionException $e) {
            throw new ZHeartApiException(__('zheart_api.server_error', ['id' => '—']), 503, null, null, $e);
        }

        $requestId = self::requestIdFrom($response);

        if ($response->successful()) {
            $contentType = $response->header('Content-Type') ?: $fallbackContentType;
            $disposition = (string) $response->header('Content-Disposition');
            $filename = $fallbackFilename;
            if (preg_match('/filename="?([^";]+)"?/i', $disposition, $matches) === 1) {
                $filename = basename($matches[1]);
            }

            return [
                'body' => $response->body(),
                'content_type' => $contentType,
                'filename' => $filename,
                'request_id' => $requestId,
            ];
        }

        $json = $response->json();
        $status = $response->status();
        $message = ZHeartApiUserMessage::fromResponse($status, is_array($json) ? $json : null, $requestId);
        $errorCode = is_string(data_get($json, 'data.error')) ? (string) data_get($json, 'data.error') : null;

        throw new ZHeartApiException(
            $message,
            $status,
            $requestId,
            $errorCode,
            null,
            is_array($json) ? $json : null,
        );
    }

    /**
     * @param  array<string, mixed>  $invoicePayload
     * @return array{data: array<string, mixed>, request_id: ?string}
     */
    private function invoiceCall(string $path, array $invoicePayload, int $timeoutSeconds): array
    {
        $base = $this->baseUrl();
        $apiKey = $this->resolveApiKey();
        if ($base === '' || $apiKey === null || $apiKey === '') {
            throw new ZHeartApiException(__('zheart_api.not_configured'), 0);
        }

        $url = $base.'/api/v1/'.$path;
        $body = ['invoice' => $invoicePayload];
        $submitPath = str_contains($path, 'report') || str_contains($path, 'clear');
        $attempts = $submitPath
            ? 1
            : 1 + max(0, (int) config('zheart.retry_times', 2));
        $sleepMs = max(0, (int) config('zheart.retry_sleep_ms', 500));

        $lastException = null;

        for ($attempt = 1; $attempt <= $attempts; $attempt++) {
            try {
                $response = Http::timeout($timeoutSeconds)
                    ->acceptJson()
                    ->withToken($apiKey)
                    ->post($url, $body);

                $requestId = $response->header('X-Request-Id') ?: $response->json('request_id');
                $json = $response->json();

                if ($response->successful() && is_array($json) && ($json['status'] ?? '') === 'ok') {
                    $data = is_array($json['data'] ?? null) ? $json['data'] : [];

                    if ($submitPath) {
                        $normalized = ZHeartZatcaPayloadNormalizer::normalize($data);
                        Log::info('zheart.invoice_submit', [
                            'path' => $path,
                            'invoice_uuid' => $invoicePayload['uuid'] ?? null,
                            'request_id' => is_string($requestId) ? $requestId : null,
                            'reporting_status' => $normalized['reporting_status'],
                            'clearance_status' => $normalized['remote_submission']['clearance_status'] ?? null,
                            'zatca_ok' => $normalized['zatca_ok'],
                            'zatca_http_status' => $normalized['zatca_http_status'],
                            'delivery' => $normalized['delivery'],
                        ]);
                    }

                    return [
                        'data' => $data,
                        'request_id' => is_string($requestId) ? $requestId : null,
                    ];
                }

                $status = $response->status();
                $message = ZHeartApiUserMessage::fromResponse($status, is_array($json) ? $json : null, is_string($requestId) ? $requestId : null);
                $errorCode = is_string(data_get($json, 'data.error')) ? (string) data_get($json, 'data.error') : null;

                if (! $submitPath && $status >= 500 && $attempt < $attempts) {
                    usleep($sleepMs * 1000);

                    continue;
                }

                throw new ZHeartApiException(
                    $message,
                    $status,
                    is_string($requestId) ? $requestId : null,
                    $errorCode,
                    null,
                    is_array($json) ? $json : null,
                );
            } catch (ConnectionException $e) {
                $lastException = $e;
                if (! $submitPath && $attempt < $attempts) {
                    usleep($sleepMs * 1000);

                    continue;
                }
            } catch (RequestException $e) {
                if (
                    ! $submitPath
                    && $e->response !== null
                    && $e->response->status() >= 500
                    && $attempt < $attempts
                ) {
                    usleep($sleepMs * 1000);

                    continue;
                }

                throw $e;
            }
        }

        Log::warning('zheart.request_failed', [
            'path' => $path,
            'invoice_uuid' => $invoicePayload['uuid'] ?? null,
            'attempts' => $attempts,
        ]);

        throw new ZHeartApiException(__('zheart_api.server_error', ['id' => '—']), 503, null, null, $lastException);
    }

    private static function requestIdFrom(mixed $response): ?string
    {
        if (! $response instanceof Response) {
            return null;
        }

        $id = $response->header('X-Request-Id');
        if (! is_string($id) || $id === '') {
            try {
                $id = $response->json('request_id');
            } catch (\Throwable) {
                $id = null;
            }
        }

        return is_string($id) && $id !== '' ? $id : null;
    }

    private function baseUrl(): string
    {
        return ZHeartCredentials::baseUrl();
    }

    private function resolveApiKey(): ?string
    {
        return ZHeartCredentials::apiKey();
    }
}
