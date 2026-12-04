<?php

declare(strict_types=1);

namespace app\dto;

final readonly class AppliedDiscount
{
    public const TYPE_CATEGORY = 'category';
    public const TYPE_REGISTERED = 'registered_customer';
    public const TYPE_PROMO = 'promo_code';

    public function __construct(
        public string $type,
        public int $percent,
        public int $amount,
        public ?string $name = null,
        public ?string $code = null,
    ) {
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        if ($this->type === self::TYPE_CATEGORY) {
            return [
                'type' => $this->type,
                'name' => (string) $this->name,
                'percent' => $this->percent,
                'amount' => $this->amount,
            ];
        }

        if ($this->type === self::TYPE_PROMO) {
            return [
                'type' => $this->type,
                'code' => (string) $this->code,
                'percent' => $this->percent,
                'amount' => $this->amount,
            ];
        }

        return [
            'type' => $this->type,
            'percent' => $this->percent,
            'amount' => $this->amount,
        ];
    }
}
