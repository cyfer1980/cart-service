<?php

declare(strict_types=1);

namespace app\services;

use app\dto\AppliedDiscount;
use app\dto\Catalog;
use app\dto\Category;
use app\dto\CategoryPromotion;
use app\dto\Product;

/**
 * Скидка категории и скидка зарегистрированного покупателя по одной позиции.
 * Промокод сюда не входит: его порог считается по сумме до промокода.
 */
final class DiscountCalculator
{
    public function __construct(private readonly ClockInterface $clock)
    {
    }

    /**
     * `categoryPromotionApplied` истинен, когда для позиции выбрана действующая акция,
     * в том числе если после округления скидка получилась нулевой и в список не попала.
     *
     * @return array{amount: int, discounts: list<AppliedDiscount>, categoryPromotionApplied: bool}
     */
    public function applyBeforePromo(Catalog $catalog, Product $product, int $originalTotal, bool $registered): array
    {
        $discounts = [];
        $amount = $originalTotal;
        $categoryPromotionApplied = false;

        $promotion = $this->bestPromotion($catalog, $product);
        if ($promotion !== null) {
            $categoryPromotionApplied = true;
            $next = Money::applyPercent($amount, $promotion->percent);
            $discount = $amount - $next;
            if ($discount > 0) {
                $category = $catalog->category($promotion->categoryId);
                $discounts[] = new AppliedDiscount(
                    AppliedDiscount::TYPE_CATEGORY,
                    $promotion->percent,
                    $discount,
                    $category?->name,
                );
            }
            $amount = $next;
        }

        if ($registered && $catalog->registeredDiscountPercent > 0) {
            $next = Money::applyPercent($amount, $catalog->registeredDiscountPercent);
            $discount = $amount - $next;
            if ($discount > 0) {
                $discounts[] = new AppliedDiscount(
                    AppliedDiscount::TYPE_REGISTERED,
                    $catalog->registeredDiscountPercent,
                    $discount,
                );
            }
            $amount = $next;
        }

        return [
            'amount' => $amount,
            'discounts' => $discounts,
            'categoryPromotionApplied' => $categoryPromotionApplied,
        ];
    }

    private function bestPromotion(Catalog $catalog, Product $product): ?CategoryPromotion
    {
        $best = null;
        $bestDepth = -1;

        foreach ($product->categoryIds as $categoryId) {
            $chain = $this->activeChain($catalog, $categoryId);
            if ($chain === null) {
                continue;
            }

            $depthFromRoot = count($chain) - 1;
            foreach ($chain as $index => $category) {
                $depth = $depthFromRoot - $index;
                foreach ($catalog->promotionsFor($category->id) as $promotion) {
                    if (!$promotion->isActive || !$promotion->isWithin($this->clock->now())) {
                        continue;
                    }
                    if ($best === null || $this->isBetter($promotion, $depth, $best, $bestDepth)) {
                        $best = $promotion;
                        $bestDepth = $depth;
                    }
                }
            }
        }

        return $best;
    }

    /**
     * Цепочка от категории товара к корню. null, если категория неизвестна,
     * в цепочке есть неактивный предок или обнаружен цикл.
     *
     * @return list<Category>|null
     */
    private function activeChain(Catalog $catalog, int $categoryId): ?array
    {
        $chain = [];
        $seen = [];
        $current = $categoryId;

        while (true) {
            if (isset($seen[$current])) {
                return null;
            }
            $seen[$current] = true;
            $category = $catalog->category($current);
            if ($category === null || !$category->isActive) {
                return null;
            }
            $chain[] = $category;
            if ($category->parentId === null) {
                return $chain;
            }
            $current = $category->parentId;
        }
    }

    private function isBetter(
        CategoryPromotion $candidate,
        int $candidateDepth,
        CategoryPromotion $current,
        int $currentDepth,
    ): bool {
        if ($candidate->percent !== $current->percent) {
            return $candidate->percent > $current->percent;
        }
        if ($candidateDepth !== $currentDepth) {
            return $candidateDepth > $currentDepth;
        }

        return $candidate->id < $current->id;
    }
}
