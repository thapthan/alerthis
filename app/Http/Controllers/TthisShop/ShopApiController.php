<?php

namespace App\Http\Controllers\TthisShop;

use App\Http\Controllers\Controller;
use App\Http\Requests\TthisShop\CreateOrderRequest;
use App\Http\Requests\TthisShop\GetOrderRequest;
use App\Http\Requests\TthisShop\UploadSlipRequest;
use App\Http\Requests\TthisShop\TrackOrdersByPhoneRequest;
use App\Http\Requests\TthisShop\SubmitOrderRequest;
use App\Services\TthisShop\TthisShopApiClient;
use App\Services\TthisShop\TthisShopCatalogService;
use App\Services\TthisShop\InvalidOrderItemException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class ShopApiController extends Controller
{
    public function __construct(
        private readonly TthisShopApiClient $client,
        private readonly TthisShopCatalogService $catalog,
    ) {}

    public function catalog(): JsonResponse
    {
        return $this->run(fn () => $this->catalog->catalog());
    }

    public function create(CreateOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $items = $this->catalog->authoritativeOrderItems($data['items']);
        $this->logOrderRequest('create', $data, $items);

        return $this->run(fn () => $this->only($this->client->createOrder(
            $data['request_id'], trim($data['customer_name']), $data['customer_phone'], $items,
        ), ['created', 'order_no', 'total_amount', 'order_access_token', 'transfer']));
    }

    public function submit(SubmitOrderRequest $request): JsonResponse
    {
        $data = $request->validated();
        $cacheKey = 'tthisshop:submitted-order:'.hash('sha256', $data['request_id']);
        $lock = Cache::lock('tthisshop:submitted-order-lock:'.hash('sha256', $data['request_id']), 45);

        return $this->run(fn (): array => $lock->block(5, fn (): array => Cache::remember(
            $cacheKey,
            now()->addDay(),
            fn (): array => $this->submitOrder($data, $request),
        )));
    }

    /** @param array<string, mixed> $data
     *  @return array<string, mixed> */
    private function submitOrder(array $data, SubmitOrderRequest $request): array
    {
            $items = $this->catalog->authoritativeOrderItems($data['items']);
            $this->logOrderRequest('submit', $data, $items, $request);

            $order = $this->client->createOrder(
                $data['request_id'], trim($data['customer_name']), $data['customer_phone'], $items,
            );
            $token = (string) ($order['order_access_token'] ?? '');
            if ($token === '') {
                throw new \RuntimeException('TTHIS Shop did not return an order access token.');
            }

            $slip = $this->client->uploadSlip((string) Str::uuid(), $token, $request->file('slip'));
            $verified = $this->verifySubmittedOrder($token, $order);

            return $this->only(array_replace($order, $slip, $verified, ['verified' => true]), ['created', 'order_no', 'total_amount', 'status', 'payment_status', 'slip_status', 'uploaded', 'verified']);
    }

    public function get(GetOrderRequest $request): JsonResponse
    {
        return $this->run(fn () => $this->only($this->client->getOrder(
            (string) Str::uuid(), $request->validated('order_access_token'),
        ), ['order_no', 'status', 'payment_status', 'slip_status', 'total_amount', 'items', 'transfer', 'created_at', 'updated_at']));
    }

    public function slip(UploadSlipRequest $request): JsonResponse
    {
        return $this->run(fn () => $this->only($this->client->uploadSlip(
            $request->validated('request_id'), $request->validated('order_access_token'), $request->file('slip'),
        ), ['uploaded', 'slip_status', 'order_no']));
    }

    public function trackByPhone(TrackOrdersByPhoneRequest $request): JsonResponse
    {
        return $this->run(function () use ($request): array {
            $orders = $this->client->ordersByPhone((string) Str::uuid(), $request->validated('customer_phone'))['orders'] ?? [];

            return ['orders' => collect($orders)->filter(fn ($order): bool => is_array($order))->map(fn (array $order) => [
                'order_no' => (string) ($order['order_no'] ?? ''),
                'customer_name' => (string) ($order['customer_name'] ?? ''),
                'order_status' => $this->thaiOrderStatus((string) ($order['order_status'] ?? '')),
                'payment_status' => $this->thaiPaymentStatus((string) ($order['payment_status'] ?? '')),
                'total_amount' => $order['total_amount'] ?? null,
                'created_at' => $order['created_at'] ?? null,
                'updated_at' => $order['updated_at'] ?? null,
                'items' => collect(is_array($order['items'] ?? null) ? $order['items'] : [])
                    ->filter(fn ($item): bool => is_array($item))
                    ->map(fn (array $item): array => [
                        'product_name' => (string) ($item['product_name'] ?? $item['name'] ?? 'สินค้า #'.($item['product_id'] ?? '-')),
                        'size_name' => (string) ($item['size_name'] ?? $item['product_size_name'] ?? $item['size'] ?? ''),
                        'quantity' => (int) ($item['quantity'] ?? 0),
                        'jersey_number' => isset($item['jersey_number']) ? (string) $item['jersey_number'] : null,
                    ])->values()->all(),
            ])->values()->all()];
        });
    }

    private function thaiOrderStatus(string $status): string
    {
        return match (strtoupper($status)) {
            'PENDING_PAYMENT' => 'รอชำระเงิน',
            'PAYMENT_SUBMITTED' => 'รอตรวจสอบสลิป',
            'PAYMENT_VERIFIED' => 'ยืนยันการชำระเงินแล้ว',
            'PREPARING' => 'กำลังเตรียมสินค้า',
            'READY_FOR_PICKUP' => 'พร้อมรับสินค้า',
            'COMPLETED' => 'รับสินค้าเรียบร้อย',
            'CANCELLED' => 'ยกเลิกคำสั่งซื้อ',
            default => 'อยู่ระหว่างดำเนินการ',
        };
    }

    /** @param array<string, mixed> $order
     *  @return array<string, mixed> */
    private function verifySubmittedOrder(string $token, array $order): array
    {
        $expectedOrderNo = trim((string) ($order['order_no'] ?? ''));
        $lastException = null;

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                $verified = $this->client->getOrder((string) Str::uuid(), $token);
                $actualOrderNo = trim((string) ($verified['order_no'] ?? ''));

                if ($actualOrderNo !== '' && ($expectedOrderNo === '' || hash_equals($expectedOrderNo, $actualOrderNo))) {
                    return $verified;
                }

                $lastException = new \RuntimeException('TTHIS Shop order verification returned an unexpected order.');
            } catch (Throwable $exception) {
                $lastException = $exception;
            }

            if ($attempt < 2) {
                usleep(250000);
            }
        }

        throw new \RuntimeException('Unable to verify that the order was saved by TTHIS Shop.', previous: $lastException);
    }

    private function thaiPaymentStatus(string $status): string
    {
        return match (strtoupper($status)) {
            'UNPAID' => 'ยังไม่ได้ชำระเงิน',
            'SUBMITTED' => 'ส่งสลิปแล้ว รอตรวจสอบ',
            'VERIFIED' => 'ตรวจสอบการชำระเงินแล้ว',
            'REJECTED' => 'ไม่ผ่านการตรวจสอบสลิป',
            default => 'อยู่ระหว่างดำเนินการ',
        };
    }

    private function only(array $data, array $keys): array
    {
        return array_intersect_key($data, array_flip($keys));
    }

    /** @param array<string, mixed> $data
     *  @param array<int, array<string, mixed>> $items */
    private function logOrderRequest(string $action, array $data, array $items, ?SubmitOrderRequest $request = null): void
    {
        $phone = (string) ($data['customer_phone'] ?? '');

        Log::build([
            'driver' => 'single',
            'path' => storage_path('logs/tthisshop-order-requests.log'),
        ])->info('TTHIS Shop order request queued for upstream API.', [
            'action' => $action,
            'request_id' => $data['request_id'] ?? null,
            'customer_phone_last4' => $phone === '' ? null : substr($phone, -4),
            'items' => $items,
            'slip' => $request?->hasFile('slip') ? [
                'original_name' => $request->file('slip')?->getClientOriginalName(),
                'mime_type' => $request->file('slip')?->getClientMimeType(),
                'size_bytes' => $request->file('slip')?->getSize(),
            ] : null,
        ]);
    }

    private function run(callable $callback): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'data' => $callback()]);
        } catch (Throwable $exception) {
            if ($exception instanceof InvalidOrderItemException || str_contains(strtolower($exception->getMessage()), 'invalid_jersey_number')) {
                return response()->json(['success' => false, 'error' => [
                    'code' => 'INVALID_JERSEY_NUMBER',
                    'message' => 'หมายเลขเสื้อไม่ถูกต้อง กรุณาระบุตัวเลข 1 หรือ 2 หลักเท่านั้น',
                ]], 422);
            }
            Log::warning('TTHIS Shop upstream request failed.', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'code' => $exception->getCode(),
                'previous_exception' => $exception->getPrevious() ? $exception->getPrevious()::class : null,
                'previous_message' => $exception->getPrevious()?->getMessage(),
            ]);

            $upstreamStatus = (int) $exception->getCode();
            $isUpstreamValidationError = $upstreamStatus === 422;

            return response()->json(['success' => false, 'error' => [
                'code' => $isUpstreamValidationError ? 'TTHIS_UPSTREAM_VALIDATION_FAILED' : 'SHOP_SERVICE_UNAVAILABLE',
                'message' => $isUpstreamValidationError
                    ? 'TTHIS ปฏิเสธข้อมูลคำสั่งซื้อ (HTTP 422) กรุณาตรวจสอบข้อมูลสินค้า/ไซซ์ หรือแจ้งผู้ดูแลระบบ'
                    : 'ไม่สามารถเชื่อมต่อระบบร้านค้าได้ในขณะนี้ กรุณาลองใหม่อีกครั้ง',
            ]], $isUpstreamValidationError ? 422 : 503);
        }
    }
}
