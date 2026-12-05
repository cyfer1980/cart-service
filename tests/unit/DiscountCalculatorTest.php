<?php

declare(strict_types=1);

namespace tests\unit;

use app\dto\AppliedDiscount;
use app\dto\Catalog;
use app\dto\Category;
use app\dto\CategoryPromotion;
use app\dto\Product;
use app\services\DiscountCalculator;
use PHPUnit\Framework\TestCase;
use tests\support\CartHarness;
use tests\support\CatalogFactory;

final class DiscountCalculatorTest extends TestCase
{
    public function testGuestWithoutPromotionPaysFullPrice(): void
    {
        $result = $this->apply($this->catalog(), $this->product(), false);

        $this->assertSame(1000, $result['amount']);
        $this->assertSame([], $result['discounts']);
    }

    public function testRegisteredDiscountAppliesWithoutCategoryPromotion(): void
    {
        $result = $this->apply(
            $this->catalog(registeredDiscountPercent: 5),
            $this->product(categories: []),
            true,
        );

        $this->assertSame(950, $result['amount']);
        $this->assertCount(1, $result['discounts']);
        $this->assertSame(AppliedDiscount::TYPE_REGISTERED, $result['discounts'][0]->type);
        $this->assertSame(5, $result['discounts'][0]->percent);
        $this->assertSame(50, $result['discounts'][0]->amount);
    }

    public function testGuestIgnoresRegisteredPercent(): void
    {
        $result = $this->apply(
            $this->catalog(registeredDiscountPercent: 5),
            $this->product(categories: []),
            false,
        );

        $this->assertSame(1000, $result['amount']);
        $this->assertSame([], $result['discounts']);
    }

    public function testZeroRegisteredPercentAddsNothing(): void
    {
        $result = $this->apply(
            $this->catalog(registeredDiscountPercent: 0),
            $this->product(categories: []),
            true,
        );

        $this->assertSame(1000, $result['amount']);
        $this->assertSame([], $result['discounts']);
    }

    public function testCategoryDiscountThenRegisteredDiscountUseRoundedRemainder(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [$this->category(1, 'Протеины', null)],
                promotions: [$this->promotion(1, 1, 10)],
                registeredDiscountPercent: 5,
            ),
            $this->product(333),
            true,
        );

        $this->assertSame(285, $result['amount']);
        $this->assertSame(AppliedDiscount::TYPE_CATEGORY, $result['discounts'][0]->type);
        $this->assertSame('Протеины', $result['discounts'][0]->name);
        $this->assertSame(33, $result['discounts'][0]->amount);
        $this->assertSame(AppliedDiscount::TYPE_REGISTERED, $result['discounts'][1]->type);
        $this->assertSame(15, $result['discounts'][1]->amount);
    }

    public function testFullCategoryDiscountLeavesNoRegisteredDiscount(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [$this->category(1, 'Ликвидация', null)],
                promotions: [$this->promotion(1, 1, 100)],
                registeredDiscountPercent: 5,
            ),
            $this->product(),
            true,
        );

        $this->assertSame(0, $result['amount']);
        $this->assertCount(1, $result['discounts']);
        $this->assertSame(1000, $result['discounts'][0]->amount);
    }

    public function testHigherPercentBeatsDeeperCategory(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [
                    $this->category(1, 'Питание', null),
                    $this->category(2, 'Протеины', 1),
                ],
                promotions: [
                    $this->promotion(1, 1, 30),
                    $this->promotion(2, 2, 10),
                ],
            ),
            $this->product(categories: [2]),
            false,
        );

        $this->assertSame('Питание', $result['discounts'][0]->name);
        $this->assertSame(30, $result['discounts'][0]->percent);
        $this->assertSame(700, $result['amount']);
    }

    public function testEqualPercentPrefersDeeperCategory(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [
                    $this->category(1, 'Питание', null),
                    $this->category(2, 'Протеины', 1),
                ],
                promotions: [
                    $this->promotion(1, 1, 10),
                    $this->promotion(2, 2, 10),
                ],
            ),
            $this->product(categories: [2]),
            false,
        );

        $this->assertSame('Протеины', $result['discounts'][0]->name);
        $this->assertSame(900, $result['amount']);
    }

    public function testEqualPercentAndDepthPreferSmallerPromotionId(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [
                    $this->category(1, 'Группа А', null),
                    $this->category(2, 'Группа Б', null),
                ],
                promotions: [
                    $this->promotion(8, 2, 15),
                    $this->promotion(3, 1, 15),
                ],
            ),
            $this->product(categories: [2, 1]),
            false,
        );

        $this->assertSame('Группа А', $result['discounts'][0]->name);
        $this->assertSame(15, $result['discounts'][0]->percent);
        $this->assertSame(850, $result['amount']);
    }

    public function testSameCategoryKeepsStrongerPromotion(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [$this->category(1, 'Протеины', null)],
                promotions: [
                    $this->promotion(2, 1, 5),
                    $this->promotion(1, 1, 20),
                ],
            ),
            $this->product(),
            false,
        );

        $this->assertSame(20, $result['discounts'][0]->percent);
        $this->assertSame(800, $result['amount']);
    }

    public function testInactivePromotionFallsBackToWeakerActiveOne(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [$this->category(1, 'Протеины', null)],
                promotions: [
                    $this->promotion(1, 1, 40, active: false),
                    $this->promotion(2, 1, 10),
                ],
            ),
            $this->product(),
            false,
        );

        $this->assertSame(10, $result['discounts'][0]->percent);
        $this->assertSame(900, $result['amount']);
    }

    public function testPromotionOutsideItsPeriodIsIgnored(): void
    {
        $expired = $this->apply(
            $this->catalog(
                categories: [$this->category(1, 'Протеины', null)],
                promotions: [$this->promotion(1, 1, 10, '2026-01-01', '2026-06-01')],
            ),
            $this->product(),
            false,
        );
        $future = $this->apply(
            $this->catalog(
                categories: [$this->category(1, 'Протеины', null)],
                promotions: [$this->promotion(1, 1, 10, '2026-07-01', '2026-07-31')],
            ),
            $this->product(),
            false,
        );

        $this->assertSame([], $expired['discounts']);
        $this->assertSame([], $future['discounts']);
    }

    public function testPromotionUsesMoscowCalendarDay(): void
    {
        $catalog = $this->catalog(
            categories: [$this->category(1, 'Акция дня', null)],
            promotions: [$this->promotion(1, 1, 10, '2026-06-15', '2026-06-15')],
        );

        $inside = (new DiscountCalculator(CartHarness::clockUtc('2026-06-14 21:00:00')))
            ->applyBeforePromo($catalog, $this->product(), 1000, false);
        $outside = (new DiscountCalculator(CartHarness::clockUtc('2026-06-15 21:00:00')))
            ->applyBeforePromo($catalog, $this->product(), 1000, false);

        $this->assertSame(900, $inside['amount']);
        $this->assertSame(1000, $outside['amount']);
    }

    public function testParentPromotionAppliesWhenChildHasNone(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [
                    $this->category(1, 'Питание', null),
                    $this->category(2, 'Креатин', 1),
                ],
                promotions: [$this->promotion(1, 1, 5)],
            ),
            $this->product(categories: [2]),
            false,
        );

        $this->assertSame('Питание', $result['discounts'][0]->name);
        $this->assertSame(950, $result['amount']);
    }

    public function testInactiveCategoryGivesNoDiscount(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [$this->category(1, 'Скрытая', null, false)],
                promotions: [$this->promotion(1, 1, 50)],
            ),
            $this->product(),
            false,
        );

        $this->assertSame([], $result['discounts']);
        $this->assertSame(1000, $result['amount']);
    }

    public function testInactiveParentDisablesChildPromotion(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [
                    $this->category(1, 'Скрытая', null, false),
                    $this->category(2, 'Дочерняя', 1),
                ],
                promotions: [$this->promotion(1, 2, 40)],
            ),
            $this->product(categories: [2]),
            false,
        );

        $this->assertSame([], $result['discounts']);
    }

    public function testUnknownCategoryIsIgnored(): void
    {
        $result = $this->apply($this->catalog(), $this->product(categories: [99]), false);

        $this->assertSame(1000, $result['amount']);
        $this->assertSame([], $result['discounts']);
    }

    public function testBrokenParentChainGivesNoDiscount(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [$this->category(2, 'Сирота', 50)],
                promotions: [$this->promotion(1, 2, 25)],
            ),
            $this->product(categories: [2]),
            false,
        );

        $this->assertSame([], $result['discounts']);
    }

    public function testCategoryCycleGivesNoDiscount(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [
                    $this->category(1, 'А', 2),
                    $this->category(2, 'Б', 1),
                ],
                promotions: [
                    $this->promotion(1, 1, 30),
                    $this->promotion(2, 2, 30),
                ],
            ),
            $this->product(),
            false,
        );

        $this->assertSame([], $result['discounts']);
        $this->assertSame(1000, $result['amount']);
    }

    public function testHealthyBranchSurvivesBrokenOne(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [
                    $this->category(1, 'Скрытая', null, false),
                    $this->category(2, 'Протеины', null),
                ],
                promotions: [
                    $this->promotion(1, 1, 50),
                    $this->promotion(2, 2, 10),
                ],
            ),
            $this->product(categories: [1, 2]),
            false,
        );

        $this->assertSame('Протеины', $result['discounts'][0]->name);
        $this->assertSame(900, $result['amount']);
    }

    public function testRoundingToZeroOmitsDiscountRow(): void
    {
        $result = $this->apply(
            $this->catalog(
                categories: [$this->category(1, 'Мелочь', null)],
                promotions: [$this->promotion(1, 1, 10)],
                registeredDiscountPercent: 5,
            ),
            $this->product(1),
            true,
        );

        $this->assertSame(1, $result['amount']);
        $this->assertSame([], $result['discounts']);
    }

    /**
     * @param list<Category> $categories
     * @param list<CategoryPromotion> $promotions
     */
    private function catalog(
        array $categories = [],
        array $promotions = [],
        int $registeredDiscountPercent = 0,
    ): Catalog {
        return CatalogFactory::make(
            categories: $categories,
            promotions: $promotions,
            registeredDiscountPercent: $registeredDiscountPercent,
        );
    }

    /**
     * @param list<int> $categories
     */
    private function product(int $price = 1000, array $categories = [1]): Product
    {
        return new Product(1, 'Товар', $price, $categories, 1, true);
    }

    private function category(int $id, string $name, ?int $parentId, bool $active = true): Category
    {
        return new Category($id, $name, $parentId, $active);
    }

    private function promotion(
        int $id,
        int $categoryId,
        int $percent,
        string $startsAt = '2026-01-01',
        string $endsAt = '2026-12-31',
        bool $active = true,
    ): CategoryPromotion {
        return new CategoryPromotion($id, $categoryId, $percent, $startsAt, $endsAt, $active);
    }

    /**
     * @return array{amount: int, discounts: list<AppliedDiscount>}
     */
    private function apply(Catalog $catalog, Product $product, bool $registered): array
    {
        return (new DiscountCalculator(CartHarness::clock('2026-06-15 12:00:00')))
            ->applyBeforePromo($catalog, $product, $product->price, $registered);
    }
}
