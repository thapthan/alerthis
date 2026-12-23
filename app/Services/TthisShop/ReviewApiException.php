<?php

namespace App\Services\TthisShop;

use RuntimeException;

class ReviewApiException extends RuntimeException
{
    public function __construct(public readonly string $upstreamCode, int $status)
    {
        parent::__construct('TTHIS Shop review request failed.', $status);
    }
}
