<?php

namespace App\Services\TthisShop;

use Illuminate\Support\Facades\Storage;

class ProductImageResolver
{
    public function resolve(?string $key, int $productId): string
    {
        if (! is_string($key) || ! preg_match('#\Atthisshop/products/'.preg_quote((string) $productId, '#').'/[a-f0-9]{16,64}\.(?:jpe?g|png|webp)\z#i', $key)) {
            return asset('images/shop/product-placeholder.svg');
        }

        return Storage::disk((string) config('tthisshop.media.disk', 'public'))->url($key);
    }

    public function catalog(array $data): array
    {
        $data['products'] = collect($data['products'] ?? [])->map(function (array $product): array {
            $id = (int) ($product['product_id'] ?? 0);
            $product['image_url'] = $this->resolve($product['image_storage_key'] ?? null, $id);
            $product['image_fallback_url'] = asset('images/shop/product-placeholder.svg');
            unset($product['image_storage_key']);
            return $product;
        })->values()->all();

        return $data;
    }
}
