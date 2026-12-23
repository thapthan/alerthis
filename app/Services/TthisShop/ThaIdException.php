<?php

namespace App\Services\TthisShop;

use RuntimeException;

class ThaIdException extends RuntimeException
{
    public function __construct(public readonly string $reason, int $status = 0, ?\Throwable $previous = null)
    {
        parent::__construct('ThaID authentication failed.', $status, $previous);
    }
}
