<?php

namespace App\Http\Controllers\AlertThis;

use App\Http\Controllers\Controller;
use App\Services\AlertThis\InternalApiClient;
use App\Services\AlertThis\PayloadCrypto;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Throwable;

class AlertThisApiProxyController extends Controller
{
    public function __construct(
        private readonly PayloadCrypto $crypto,
        private readonly InternalApiClient $client,
    ) {}

    public function visits(Request $request): JsonResponse
    {
        return $this->handle($request, function (array $payload): array {
            $this->validatePayload($payload, ['cid' => ['required', 'digits:13']]);

            return $this->client->visits((string) $payload['cid']);
        });
    }

    public function status(Request $request): JsonResponse
    {
        return $this->handle($request, function (array $payload): array {
            $this->validatePayload($payload, [
                'cid' => ['required', 'digits:13'],
                'vn' => ['required', 'string', 'max:32'],
                'main_dep' => ['nullable', 'string', 'max:32'],
            ]);

            return $this->client->status(
                (string) $payload['cid'],
                (string) $payload['vn'],
                isset($payload['main_dep']) ? (string) $payload['main_dep'] : null,
            );
        });
    }

    public function timeline(Request $request): JsonResponse
    {
        return $this->handle($request, function (array $payload): array {
            $this->validatePayload($payload, [
                'cid' => ['required', 'digits:13'],
                'vn' => ['required', 'string', 'max:32'],
            ]);

            return $this->client->timeline((string) $payload['cid'], (string) $payload['vn']);
        });
    }

    public function serviceStatus(Request $request): JsonResponse
    {
        return $this->handle($request, function (array $payload): array {
            $this->validatePayload($payload, [
                'cid' => ['required', 'digits:13'],
                'mode' => ['nullable', 'in:summary,timeline,all'],
                'vn' => ['nullable', 'string', 'max:32'],
            ]);

            return $this->client->serviceStatusByPayload(
                (string) $payload['cid'],
                (string) ($payload['mode'] ?? 'all'),
                isset($payload['vn']) ? (string) $payload['vn'] : null,
            );
        });
    }

    private function handle(Request $request, callable $callback): JsonResponse
    {
        try {
            $payload = $this->crypto->decryptJson((string) $request->input('payload', ''));
            $this->assertFreshTimestamp($payload);
            $data = $callback($payload);

            return response()->json(['payload' => $this->crypto->encryptJson($data)]);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json(['message' => 'Unable to process AlertThis request.'], 422);
        }
    }

    private function validatePayload(array $payload, array $rules): void
    {
        Validator::make($payload, $rules + [
            'timestamp' => ['required', 'integer'],
        ])->validate();
    }

    private function assertFreshTimestamp(array $payload): void
    {
        $timestamp = (int) ($payload['timestamp'] ?? 0);
        $createdAt = Carbon::createFromTimestamp($timestamp);

        abort_if($timestamp <= 0 || now()->diffInSeconds($createdAt, true) > 300, 422);
    }
}
