<?php

declare(strict_types=1);

namespace app\dto;

final readonly class Catalog
{
    /**
     * @param array<int, LegalEntity> $legalEntities
     * @param array<int, Category> $categories
     * @param array<int, Product> $products
     * @param array<int, list<CategoryPromotion>> $promotionsByCategory
     * @param array<string, PromoCode> $promoCodes
     * @param list<GiftOffer> $gifts
     * @param array<string, DeliveryMethod> $deliveryMethods
     */
    public function __construct(
        private array $legalEntities,
        private array $categories,
        private array $products,
        private array $promotionsByCategory,
        private array $promoCodes,
        private array $gifts,
        private array $deliveryMethods,
        public int $registeredDiscountPercent,
    ) {
    }

    public function product(int $id): ?Product
    {
        return $this->products[$id] ?? null;
    }

    public function category(int $id): ?Category
    {
        return $this->categories[$id] ?? null;
    }

    public function legalEntity(int $id): ?LegalEntity
    {
        return $this->legalEntities[$id] ?? null;
    }

    /**
     * @return list<CategoryPromotion>
     */
    public function promotionsFor(int $categoryId): array
    {
        return $this->promotionsByCategory[$categoryId] ?? [];
    }

    public function promoCode(string $normalizedCode): ?PromoCode
    {
        return $this->promoCodes[$normalizedCode] ?? null;
    }

    public function deliveryMethod(string $code): ?DeliveryMethod
    {
        return $this->deliveryMethods[$code] ?? null;
    }

    /**
     * @return list<GiftOffer>
     */
    public function gifts(): array
    {
        return $this->gifts;
    }
}
