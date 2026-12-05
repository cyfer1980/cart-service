<?php

declare(strict_types=1);

namespace tests\support;

use app\dto\Catalog;
use app\dto\Category;
use app\dto\CategoryPromotion;
use app\dto\DeliveryMethod;
use app\dto\GiftOffer;
use app\dto\LegalEntity;
use app\dto\Product;
use app\dto\PromoCode;

final class CatalogFactory
{
    /**
     * @param list<LegalEntity> $legalEntities
     * @param list<Category> $categories
     * @param list<Product> $products
     * @param list<CategoryPromotion> $promotions
     * @param list<PromoCode> $promoCodes
     * @param list<GiftOffer> $gifts
     * @param list<DeliveryMethod> $deliveryMethods
     */
    public static function make(
        array $legalEntities = [],
        array $categories = [],
        array $products = [],
        array $promotions = [],
        array $promoCodes = [],
        array $gifts = [],
        array $deliveryMethods = [],
        int $registeredDiscountPercent = 0,
    ): Catalog {
        $entityMap = [];
        foreach ($legalEntities as $entity) {
            $entityMap[$entity->id] = $entity;
        }

        $categoryMap = [];
        foreach ($categories as $category) {
            $categoryMap[$category->id] = $category;
        }

        $productMap = [];
        foreach ($products as $product) {
            $productMap[$product->id] = $product;
        }

        $promotionMap = [];
        foreach ($promotions as $promotion) {
            $promotionMap[$promotion->categoryId][] = $promotion;
        }

        $promoMap = [];
        foreach ($promoCodes as $promo) {
            $promoMap[PromoCode::normalize($promo->code)] = $promo;
        }

        $deliveryMap = [];
        foreach ($deliveryMethods as $method) {
            $deliveryMap[$method->code] = $method;
        }

        return new Catalog(
            $entityMap,
            $categoryMap,
            $productMap,
            $promotionMap,
            $promoMap,
            $gifts,
            $deliveryMap,
            $registeredDiscountPercent,
        );
    }
}
