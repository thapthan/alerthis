<?php

namespace App\Services\TthisShop;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProductMediaStore
{
    public function stage(int $productId, UploadedFile $image): string
    {
        $path = $image->getRealPath();
        $info = $path === false ? false : @getimagesize($path);
        $mime = $image->getMimeType();
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if ($info === false || ! isset($allowed[$mime]) || ($info['mime'] ?? null) !== $mime) {
            throw new RuntimeException('Invalid product image signature.');
        }
        if ((int) $info[0] < 1 || (int) $info[1] < 1 || (int) $info[0] > 8000 || (int) $info[1] > 8000) {
            throw new RuntimeException('Invalid product image dimensions.');
        }

        $key = 'tthisshop/products/'.$productId.'/'.Str::lower(Str::random(32)).'.'.$allowed[$mime];
        $stream = fopen($path, 'rb');
        if ($stream === false || ! Storage::disk($this->disk())->put($key, $stream, ['visibility' => 'public'])) {
            throw new RuntimeException('Unable to store product image.');
        }

        Storage::disk('local')->put($this->marker($key), json_encode([
            'key' => $key, 'product_id' => $productId, 'created_at' => time(),
        ], JSON_THROW_ON_ERROR));

        return $key;
    }

    public function commit(int $productId, string $newKey, ?string $previousKey): void
    {
        $this->assertOwnedKey($newKey, $productId);
        if (! Storage::disk($this->disk())->exists($newKey)) {
            throw new RuntimeException('New product image does not exist.');
        }
        if ($previousKey !== null && $previousKey !== '') {
            $this->assertOwnedKey($previousKey, $productId);
            if ($previousKey !== $newKey) {
                Storage::disk($this->disk())->delete($previousKey);
            }
        }
        Storage::disk('local')->delete($this->marker($newKey));
    }

    public function cleanupExpired(): int
    {
        $deleted = 0;
        $cutoff = time() - ((int) config('tthisshop.media.staging_ttl_hours', 24) * 3600);
        foreach (Storage::disk('local')->files('tthisshop-media-staging') as $marker) {
            $data = json_decode((string) Storage::disk('local')->get($marker), true);
            if (! is_array($data) || (int) ($data['created_at'] ?? 0) > $cutoff) {
                continue;
            }
            $key = (string) ($data['key'] ?? '');
            $productId = (int) ($data['product_id'] ?? 0);
            try {
                $this->assertOwnedKey($key, $productId);
                Storage::disk($this->disk())->delete($key);
            } catch (RuntimeException) {
                // Invalid marker is removed without touching public storage.
            }
            Storage::disk('local')->delete($marker);
            $deleted++;
        }
        return $deleted;
    }

    private function assertOwnedKey(string $key, int $productId): void
    {
        if (! preg_match('#\Atthisshop/products/'.preg_quote((string) $productId, '#').'/[a-z0-9]{32}\.(?:jpg|png|webp)\z#', $key)) {
            throw new RuntimeException('Invalid product image storage key.');
        }
    }

    private function marker(string $key): string { return 'tthisshop-media-staging/'.hash('sha256', $key).'.json'; }
    private function disk(): string { return (string) config('tthisshop.media.disk', 'public'); }
}
