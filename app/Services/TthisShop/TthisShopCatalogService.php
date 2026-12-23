<?php

namespace App\Services\TthisShop;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class TthisShopCatalogService
{
    private const CATALOG_CACHE_SECONDS = 60;

    public function __construct(private readonly TthisShopApiClient $client) {}

    /** @return array{products: array<int, array<string, mixed>>} */
    public function catalog(): array
    {
        return Cache::remember('tthisshop:bff:catalog:v2', now()->addSeconds(self::CATALOG_CACHE_SECONDS), function (): array {
            $requestId = (string) Str::uuid();
            try {
                $data = $this->client->catalog($requestId);
            } catch (\Throwable $exception) {
                Log::warning('TTHIS Shop catalog fetch failed.', [
                    'request_id' => $requestId,
                    'error_category' => 'upstream_catalog',
                ]);

                throw $exception;
            }
            $products = $data['products'] ?? [];
            if (! is_array($products)) {
                throw new RuntimeException('TTHIS Shop catalog is malformed.');
            }

            return ['products' => collect($products)
                ->filter(fn (mixed $product): bool => is_array($product) && $this->availableForSale($product))
                ->map(fn (array $product): array => $this->product($product))
                ->filter()
                ->values()
                ->all()];
        });
    }

    /** @param array<int, array<string, mixed>> $items
     *  @return array<int, array<string, int|string>> */
    public function authoritativeOrderItems(array $items): array
    {
        $data = $this->client->catalog((string) Str::uuid());
        $products = collect($data['products'] ?? [])->filter(fn (mixed $product): bool => is_array($product))->keyBy(fn (array $product) => (int) ($product['product_id'] ?? 0));

        return collect($items)->map(function (array $item) use ($products): array {
            $productId = (int) $item['product_id'];
            $product = $products->get($productId);
            if (! is_array($product)) {
                throw new InvalidOrderItemException('ไม่พบสินค้าที่เลือก');
            }
            if (! $this->availableForSale($product)) {
                throw new InvalidOrderItemException('สินค้านี้ปิดขายหรือหมดเวลาสั่งซื้อแล้ว');
            }

            $normalized = [
                'product_id' => $productId,
                'product_size_id' => (int) $item['product_size_id'],
                'quantity' => (int) $item['quantity'],
            ];
            $type = strtoupper((string) ($product['product_type'] ?? 'GENERAL'));
            if ($type === 'FOOTBALL') {
                $number = $item['jersey_number'] ?? null;
                if (! is_string($number) || preg_match('/\A[0-9]{1,2}\z/', $number) !== 1) {
                    throw new InvalidOrderItemException('กรุณาระบุหมายเลขเสื้อเป็นตัวเลข 1 หรือ 2 หลักเท่านั้น');
                }
                $normalized['jersey_number'] = $number;
            }

            return $normalized;
        })->all();
    }

    /** @param array<string, mixed> $product @return array<string, mixed> */
    private function product(array $product): array
    {
        $productId = (int) ($product['product_id'] ?? 0);
        if ($productId < 1) {
            throw new RuntimeException('TTHIS Shop catalog contains an invalid product.');
        }

        $hasImage = (bool) ($product['has_image'] ?? false);
        $version = is_string($product['image_version'] ?? null) ? strtolower($product['image_version']) : null;
        $imageUrl = $hasImage && $this->validVersion($version)
            ? $this->imageUrl($productId, $version)
            : $this->forgetImage($productId);

        return array_filter([
            'product_id' => $productId,
            'product_name' => (string) ($product['product_name'] ?? ''),
            'product_description' => (string) ($product['product_description'] ?? ''),
            'base_price' => $product['base_price'] ?? null,
            'product_type' => strtoupper((string) ($product['product_type'] ?? 'GENERAL')) === 'FOOTBALL' ? 'FOOTBALL' : 'GENERAL',
            'is_active' => (int) ($product['is_active'] ?? 1) === 1,
            'sale_ends_at' => ($saleEndsAt = trim((string) ($product['sale_ends_at'] ?? ''))) !== '' ? $saleEndsAt : null,
            'sizes' => is_array($product['sizes'] ?? null) ? $product['sizes'] : [],
            'image_url' => $imageUrl,
        ], static fn (mixed $value): bool => $value !== null);
    }

    /** @param array<string, mixed> $product */
    private function availableForSale(array $product): bool
    {
        if ((int) ($product['is_active'] ?? 1) !== 1) {
            return false;
        }

        $saleEndsAt = trim((string) ($product['sale_ends_at'] ?? ''));
        if ($saleEndsAt === '') {
            return true;
        }

        try {
            return now()->lt(\Illuminate\Support\Carbon::parse($saleEndsAt));
        } catch (\Throwable) {
            Log::warning('TTHIS Shop catalog contains an invalid sale end time.', ['product_id' => $product['product_id'] ?? null]);

            return false;
        }
    }

    private function validVersion(?string $version): bool
    {
        return is_string($version) && preg_match('/\A[a-f0-9]{64}\z/', $version) === 1;
    }

    private function imageUrl(int $productId, string $version): ?string
    {
        $mappingKey = $this->mappingKey($productId, $version);
        $stored = Cache::get($mappingKey);
        if (is_string($stored) && Storage::disk($this->disk())->exists($stored)) {
            return $this->publicUrl($stored);
        }

        $requestId = (string) Str::uuid();
        try {
            $image = $this->client->productImage($productId, $requestId);
            if (! hash_equals($version, hash('sha256', $image['content']))) {
                throw new RuntimeException('TTHIS Shop product image hash mismatch.');
            }
        } catch (\Throwable $exception) {
            Log::warning('TTHIS Shop product image fetch failed.', [
                'request_id' => $requestId,
                'error_category' => 'upstream_image',
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }

        try {
            $path = 'tthisshop/catalog/'.$productId.'/'.$version.'.'.$this->extension($image['content_type']);
            if (! Storage::disk($this->disk())->put($path, $image['content'], ['visibility' => 'public'])) {
                throw new RuntimeException('Unable to store TTHIS Shop product image.');
            }
            Cache::put($mappingKey, $path, now()->addDay());

            $previous = Cache::pull($this->currentKey($productId));
            if (is_string($previous) && $previous !== $path) {
                Storage::disk($this->disk())->delete($previous);
            }
            Cache::forever($this->currentKey($productId), $path);

            return $this->publicUrl($path);
        } catch (\Throwable $exception) {
            Log::warning('TTHIS Shop product image storage failed.', [
                'request_id' => $requestId,
                'product_id' => $productId,
                'disk' => $this->disk(),
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    private function forgetImage(int $productId): ?string
    {
        $previous = Cache::pull($this->currentKey($productId));
        if (is_string($previous)) {
            Storage::disk($this->disk())->delete($previous);
        }

        return null;
    }

    private function extension(string $contentType): string
    {
        return match ($contentType) {
            'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        };
    }

    private function publicUrl(string $path): string
    {
        $url = Storage::disk($this->disk())->url($path);
        $parts = parse_url($url);

        if (is_array($parts) && isset($parts['host'], $parts['path'])) {
            return $parts['path'].(isset($parts['query']) ? '?'.$parts['query'] : '');
        }

        return $url;
    }

    private function disk(): string { return (string) config('tthisshop.media.disk', 'public'); }
    private function mappingKey(int $productId, string $version): string { return 'tthisshop:bff:image:'.$productId.':'.$version; }
    private function currentKey(int $productId): string { return 'tthisshop:bff:image:current:'.$productId; }
}
