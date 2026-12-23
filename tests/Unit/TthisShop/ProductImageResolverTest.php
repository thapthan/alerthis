<?php

namespace Tests\Unit\TthisShop;

use App\Services\TthisShop\ProductImageResolver;
use Tests\TestCase;

class ProductImageResolverTest extends TestCase
{
    public function test_only_owned_storage_keys_are_resolved(): void
    {
        $resolver = app(ProductImageResolver::class);
        $valid = $resolver->resolve('tthisshop/products/15/8f3c9a7e8f3c9a7e.webp', 15);
        $invalid = $resolver->resolve('tthisshop/products/16/../../secret.webp', 15);

        $this->assertStringContainsString('/storage/tthisshop/products/15/8f3c9a7e8f3c9a7e.webp', $valid);
        $this->assertStringContainsString('/images/shop/product-placeholder.svg', $invalid);
    }
}
