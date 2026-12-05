<?php

declare(strict_types=1);

namespace app\dto;

final readonly class PromoNotice
{
    public function __construct(
        public string $code,
        public string $status,
        public string $message,
    ) {
    }

    /**
     * @return array{code: string, applied: false, status: string, message: string}
     */
    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'applied' => false,
            'status' => $this->status,
            'message' => $this->message,
        ];
    }
}
