<?php

declare(strict_types=1);

namespace app\dto;

final readonly class CalculatedPayment
{
    public function __construct(
        public int $legalEntityId,
        public string $legalEntityName,
        public int $amount,
    ) {
    }

    /**
     * @return array<string, int|string>
     */
    public function toArray(): array
    {
        return [
            'legal_entity_id' => $this->legalEntityId,
            'legal_entity_name' => $this->legalEntityName,
            'amount' => $this->amount,
        ];
    }
}
