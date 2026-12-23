<?php

namespace App\Http\Controllers\TthisShop;

use App\Http\Controllers\Controller;
use App\Services\AlertThis\PayloadCrypto;
use App\Services\TthisShop\ProductMediaStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ProductMediaController extends Controller
{
    public function __construct(private readonly PayloadCrypto $crypto, private readonly ProductMediaStore $media) {}

    public function upload(Request $request): JsonResponse
    {
        return $this->handle($request, 'media_product_upload', function (array $payload) use ($request): array {
            Validator::make($payload, [
                'product_id' => ['required', 'integer', 'min:1'],
                'image_bytes' => ['required', 'integer', 'min:1'],
                'image_sha256' => ['required', 'regex:/\A[a-f0-9]{64}\z/'],
            ])->validate();
            Validator::make($request->all(), [
                'image' => ['required', 'file', 'mimetypes:image/jpeg,image/png,image/webp', 'max:'.config('tthisshop.media.max_kilobytes', 5120)],
            ])->validate();
            $image = $request->file('image');
            $path = $image->getRealPath();
            if ($path === false || $image->getSize() !== (int) $payload['image_bytes'] || ! hash_equals($payload['image_sha256'], hash_file('sha256', $path))) {
                abort(422, 'Image metadata mismatch.');
            }
            $key = $this->media->stage((int) $payload['product_id'], $image);
            return ['product_id' => (int) $payload['product_id'], 'image_storage_key' => $key];
        });
    }

    public function commit(Request $request): JsonResponse
    {
        return $this->handle($request, 'media_product_commit', function (array $payload): array {
            Validator::make($payload, [
                'product_id' => ['required', 'integer', 'min:1'],
                'new_image_storage_key' => ['required', 'string', 'max:255'],
                'previous_image_storage_key' => ['nullable', 'string', 'max:255'],
            ])->validate();
            $this->media->commit((int) $payload['product_id'], $payload['new_image_storage_key'], $payload['previous_image_storage_key'] ?? null);
            return ['committed' => true, 'product_id' => (int) $payload['product_id'], 'image_storage_key' => $payload['new_image_storage_key']];
        });
    }

    private function handle(Request $request, string $operation, callable $callback): JsonResponse
    {
        try {
            $payload = $this->crypto->decryptJson((string) $request->input('payload', ''));
            Validator::make($payload, [
                'operation' => ['required', 'in:'.$operation],
                'request_id' => ['required', 'string', 'min:16', 'max:64', 'regex:/\A[A-Za-z0-9_-]+\z/'],
                'timestamp' => ['required', 'integer'],
            ])->validate();
            abort_if(abs(time() - (int) $payload['timestamp']) > 300, 422);
            $replayKey = 'tthisshop:media:request:'.hash('sha256', $operation.'|'.$payload['request_id']);
            $fingerprintPayload = $payload;
            unset($fingerprintPayload['timestamp']);
            $fingerprint = hash('sha256', json_encode($fingerprintPayload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $prior = Cache::get($replayKey);
            if (is_array($prior)) {
                abort_unless(hash_equals((string) ($prior['fingerprint'] ?? ''), $fingerprint), 409);

                return $this->success($prior['data']);
            }
            abort_unless(Cache::add($replayKey.':processing', true, 60), 409);
            $data = $callback($payload);
            Cache::put($replayKey, ['fingerprint' => $fingerprint, 'data' => $data], now()->addDay());
            Cache::forget($replayKey.':processing');

            return $this->success($data);
        } catch (Throwable $exception) {
            $status = $exception instanceof HttpExceptionInterface ? $exception->getStatusCode() : 422;

            return response()->json(['message' => 'Unable to process media request.'], $status);
        }
    }

    private function success(array $data): JsonResponse
    {
        return response()->json(['payload' => $this->crypto->encryptJson([
            'success' => true, 'message' => 'ok', 'data' => $data, 'timestamp' => time(),
        ])]);
    }
}
