<?php

namespace App\Http\Controllers\TthisShop;

use App\Http\Controllers\Controller;
use App\Services\TthisShop\TthisShopApiClient;
use App\Services\TthisShop\ReviewApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class TthisShopReviewController extends Controller
{
    private const ORDER_STATUSES = ['PENDING_PAYMENT', 'PAYMENT_SUBMITTED', 'PAYMENT_VERIFIED', 'PREPARING', 'READY_FOR_PICKUP', 'COMPLETED', 'CANCELLED'];
    private const PAYMENT_STATUSES = ['UNPAID', 'SUBMITTED', 'VERIFIED', 'REJECTED'];

    public function orders(Request $request, TthisShopApiClient $client): JsonResponse
    {
        $input = Validator::make($request->query(), [
            'page' => ['nullable', 'integer', 'min:1', 'max:999999'],
            'search' => ['nullable', 'string', 'max:150'],
            'order_status' => ['nullable', 'in:'.implode(',', self::ORDER_STATUSES)],
            'payment_status' => ['nullable', 'in:'.implode(',', self::PAYMENT_STATUSES)],
        ])->validate();

        try {
            $data = $client->reviewOrders((string) Str::uuid(), $this->pid($request), (int) ($input['page'] ?? 1), trim((string) ($input['search'] ?? '')), (string) ($input['order_status'] ?? ''), (string) ($input['payment_status'] ?? ''));

            return response()->json([
                'orders' => collect($data['orders'] ?? [])->filter(fn (mixed $order): bool => is_array($order))->map(fn (array $order) => $this->orderData($order))->values(),
                'pagination' => $this->pagination($data['pagination'] ?? []),
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function order(Request $request, TthisShopApiClient $client): JsonResponse
    {
        try {
            $data = $client->reviewOrder((string) Str::uuid(), $this->pid($request), $this->routeOrderId($request));
            if (! is_array($data['order'] ?? null)) {
                throw new RuntimeException('Order was not returned.');
            }

            return response()->json(['order' => $this->orderData($data['order'])]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function slip(Request $request, TthisShopApiClient $client)
    {
        try {
            $slip = $client->reviewSlip((string) Str::uuid(), $this->pid($request), $this->routeOrderId($request));

            return response($slip['content'], 200, [
                'Content-Type' => $slip['content_type'],
                'Cache-Control' => 'private, no-store',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (Throwable $exception) {
            return $this->error($exception);
        }
    }

    public function transition(Request $request, TthisShopApiClient $client): JsonResponse
    {
        $input = Validator::make($request->all(), [
            'order_status' => ['required', 'in:'.implode(',', self::ORDER_STATUSES)],
            'payment_status' => ['required', 'in:'.implode(',', self::PAYMENT_STATUSES)],
            'note' => ['nullable', 'string', 'max:500'],
        ])->validate();
        $note = trim((string) ($input['note'] ?? ''));
        $orderId = $this->routeOrderId($request);
        $lock = Cache::lock('tthisshop:review-transition:'.hash('sha256', $request->session()->getId().':'.$orderId), 70);

        if (! $lock->get()) {
            return response()->json(['message' => 'กำลังบันทึกสถานะนี้อยู่ กรุณารอสักครู่'], 409);
        }

        try {
            $authorization = $client->authorizeReviewTransition((string) Str::uuid(), $this->pid($request), $orderId, $input['order_status'], $input['payment_status'], $note);
            $cookie = $authorization['review_cookie'];
            if (! is_string($cookie) || $cookie === '' || $authorization['expires_at'] < time()) {
                throw new RuntimeException('TTHIS Shop transition authorization expired.');
            }
            $request->session()->put('tthisshop.admin.review_cookie', $cookie);
            $data = $client->reviewTransition((string) Str::uuid(), $this->pid($request), $orderId, $input['order_status'], $input['payment_status'], $note, $authorization['access_code'], $cookie);
            if (! is_array($data['order'] ?? null)) {
                throw new RuntimeException('Updated order was not returned.');
            }

            return response()->json(['order' => $this->orderData($data['order'])]);
        } catch (Throwable $exception) {
            return $this->error($exception, true);
        } finally {
            $lock->release();
        }
    }

    private function pid(Request $request): string
    {
        $pid = (string) $request->session()->get('tthisshop.admin.pid', '');
        if (preg_match('/\A[0-9]{13}\z/', $pid) !== 1) {
            throw new RuntimeException('Verified staff identity is unavailable.');
        }

        return $pid;
    }

    private function routeOrderId(Request $request): int
    {
        $orderId = (string) $request->route('order');
        if (preg_match('/\A[1-9][0-9]*\z/', $orderId) !== 1) {
            throw new RuntimeException('Invalid order route parameter.', 422);
        }

        return (int) $orderId;
    }

    /** @param array<string, mixed> $order @return array<string, mixed> */
    private function orderData(array $order): array
    {
        return [
            'order_id' => (string) ($order['order_id'] ?? ''), 'order_no' => (string) ($order['order_no'] ?? ''),
            'customer_name' => (string) ($order['customer_name'] ?? ''), 'customer_phone' => (string) ($order['customer_phone'] ?? ''),
            'order_status' => (string) ($order['order_status'] ?? ''), 'payment_status' => (string) ($order['payment_status'] ?? ''),
            'subtotal_amount' => $order['subtotal_amount'] ?? null, 'total_amount' => $order['total_amount'] ?? null,
            'payment_note' => $order['payment_note'] ?? null, 'fulfillment_note' => $order['fulfillment_note'] ?? null,
            'payment_submitted_at' => $order['payment_submitted_at'] ?? null, 'payment_verified_at' => $order['payment_verified_at'] ?? null,
            'fulfilled_at' => $order['fulfilled_at'] ?? null, 'cancelled_at' => $order['cancelled_at'] ?? null,
            'created_at' => $order['created_at'] ?? null, 'updated_at' => $order['updated_at'] ?? null,
            'has_payment_slip' => (int) ($order['has_payment_slip'] ?? 0) === 1,
            'items' => collect($order['items'] ?? [])->filter(fn (mixed $item): bool => is_array($item))->map(fn (array $item) => [
                'order_item_id' => (string) ($item['order_item_id'] ?? ''), 'product_name_snapshot' => (string) ($item['product_name_snapshot'] ?? ''),
                'size_name_snapshot' => (string) ($item['size_name_snapshot'] ?? ''), 'jersey_number' => isset($item['jersey_number']) ? (string) $item['jersey_number'] : null,
                'quantity' => (int) ($item['quantity'] ?? 0), 'unit_price' => $item['unit_price'] ?? null, 'line_total' => $item['line_total'] ?? null,
            ])->values()->all(),
        ];
    }

    private function pagination(mixed $pagination): array
    {
        $pagination = is_array($pagination) ? $pagination : [];
        return ['page' => (int) ($pagination['page'] ?? 1), 'per_page' => (int) ($pagination['per_page'] ?? 20), 'total' => (int) ($pagination['total'] ?? 0), 'total_pages' => (int) ($pagination['total_pages'] ?? 0)];
    }

    private function error(Throwable $exception, bool $isWrite = false): JsonResponse
    {
        $code = $exception instanceof ReviewApiException ? $exception->upstreamCode : '';
        $status = in_array((int) $exception->getCode(), [403, 404, 409, 422, 503], true) ? (int) $exception->getCode() : 503;
        Log::warning('TTHIS Shop review BFF request failed.', [
            'exception' => $exception::class,
            'http_status' => $status,
            'upstream_code' => $code ?: null,
            'is_write' => $isWrite,
        ]);
        $message = match ($code) {
            'access_denied' => 'ไม่มีสิทธิ์ดำเนินการกับคำสั่งซื้อนี้',
            'invalid_order_id' => 'เลขอ้างอิงคำสั่งซื้อไม่ถูกต้อง กรุณาโหลดรายการใหม่',
            'order_not_found' => 'ไม่พบคำสั่งซื้อ กรุณาโหลดรายการใหม่',
            'slip_not_found' => 'ไม่พบสลิปการชำระเงิน',
            'invalid_access_code', 'review_session_actor_mismatch' => 'สิทธิ์บันทึกสถานะหมดอายุหรือไม่ถูกต้อง กรุณาโหลดข้อมูลใหม่',
            default => $status === 409 ? 'สถานะคำสั่งซื้อมีการเปลี่ยนแปลง กรุณาโหลดข้อมูลใหม่' : 'ไม่สามารถดำเนินการกับข้อมูลคำสั่งซื้อได้',
        };

        return response()->json(['message' => $message, 'refresh_detail' => $isWrite && in_array($status, [409, 503], true)], $status);
    }
}
