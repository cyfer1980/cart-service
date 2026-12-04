<?php

declare(strict_types=1);

namespace app\exceptions;

use RuntimeException;

final class CartException extends RuntimeException
{
    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly int $statusCode,
        public readonly array $details = [],
    ) {
        parent::__construct($message);
    }
}
