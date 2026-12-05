<?php

declare(strict_types=1);

namespace app\dto;

use app\services\MoscowTime;

final readonly class CalculatedCart
{
    /**
     * @param list<CalculatedLine> $items
     * @param list<CalculatedPayment> $payments
     */
    public function __construct(
        public array $items,
        public int $originalTotal,
        public int $categoryDiscount,
        public int $customerDiscount,
        public int $promoDiscount,
        public int $productsTotal,
        public ?GiftOffer $gift,
        public DeliveryQuote $delivery,
        public array $payments,
        public ?PromoNotice $promoNotice = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $totalDiscount = $this->categoryDiscount + $this->customerDiscount + $this->promoDiscount;

        return [
            'currency' => 'RUB',
            'timezone' => MoscowTime::ZONE,
            'promo' => $this->promoNotice?->toArray(),
            'items' => array_map(
                static fn (CalculatedLine $line): array => $line->toArray(),
                $this->items,
            ),
            'summary' => [
                'original_total' => $this->originalTotal,
                'category_discount' => $this->categoryDiscount,
                'customer_discount' => $this->customerDiscount,
                'promo_discount' => $this->promoDiscount,
                'total_discount' => $totalDiscount,
                'products_total' => $this->productsTotal,
                'gift' => $this->gift === null ? null : [
                    'id' => $this->gift->id,
                    'name' => $this->gift->name,
                    'price' => 0,
                ],
                'delivery' => $this->delivery->toArray(),
                'grand_total' => $this->productsTotal + $this->delivery->finalPrice,
            ],
            'payments' => array_map(
                static fn (CalculatedPayment $payment): array => $payment->toArray(),
                $this->payments,
            ),
        ];
    }
}
