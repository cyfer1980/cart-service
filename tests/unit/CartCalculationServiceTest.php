<?php

declare(strict_types=1);

namespace tests\unit;

use app\exceptions\CartException;
use app\exceptions\ErrorCode;
use PHPUnit\Framework\TestCase;
use tests\support\CartHarness;

final class CartCalculationServiceTest extends TestCase
{
    public function testCartWithoutDiscounts(): void
    {
        $data = CartHarness::calculate([[1, 1]]);

        $this->assertConsistent($data);
        $this->assertSame([], $data['items'][0]['discounts']);
        $this->assertSame(1000, $data['items'][0]['original_total']);
        $this->assertSame(1000, $data['items'][0]['final_total']);
        $this->assertSame(0, $data['summary']['total_discount']);
        $this->assertNull($data['summary']['gift']);
        $this->assertSame(350, $data['summary']['delivery']['final_price']);
        $this->assertFalse($data['summary']['delivery']['free_delivery']);
        $this->assertSame(1350, $data['summary']['grand_total']);
        $this->assertSame([[
            'legal_entity_id' => 1,
            'legal_entity_name' => 'ООО Спорт',
            'amount' => 1000,
        ]], $data['payments']);
    }

    public function testRegisteredCustomerDiscount(): void
    {
        $data = CartHarness::calculate([[1, 1]], true);

        $this->assertConsistent($data);
        $this->assertSame([[
            'type' => 'registered_customer',
            'percent' => 5,
            'amount' => 50,
        ]], $data['items'][0]['discounts']);
        $this->assertSame(950, $data['summary']['products_total']);
        $this->assertSame(50, $data['summary']['customer_discount']);
    }

    public function testCategoryPromotionBeatsWeakerParentAndDoesNotStack(): void
    {
        $data = CartHarness::calculate([[2, 1]]);

        $this->assertConsistent($data);
        $this->assertSame([[
            'type' => 'category',
            'name' => 'Протеины',
            'percent' => 10,
            'amount' => 200,
        ]], $data['items'][0]['discounts']);
        $this->assertSame(1800, $data['items'][0]['final_total']);
    }

    public function testParentPromotionAppliesToChildCategory(): void
    {
        $data = CartHarness::calculate([[3, 1]]);

        $this->assertConsistent($data);
        $this->assertSame('Спортивное питание', $data['items'][0]['discounts'][0]['name']);
        $this->assertSame(5, $data['items'][0]['discounts'][0]['percent']);
        $this->assertSame(950, $data['items'][0]['final_total']);
    }

    public function testProductInSeveralCategoriesGetsOnlyTheLargestDiscount(): void
    {
        $data = CartHarness::calculate([[4, 1]]);

        $this->assertConsistent($data);
        $this->assertSame('Аксессуары', $data['items'][0]['discounts'][0]['name']);
        $this->assertSame(20, $data['items'][0]['discounts'][0]['percent']);
        $this->assertSame(200, $data['items'][0]['discounts'][0]['amount']);
        $this->assertSame(800, $data['items'][0]['final_total']);
    }

    public function testHiddenCategoryGivesNoDiscountButProductStaysPurchasable(): void
    {
        $data = CartHarness::calculate([[5, 1]]);

        $this->assertConsistent($data);
        $this->assertSame([], $data['items'][0]['discounts']);
        $this->assertSame(1000, $data['items'][0]['final_total']);
    }

    public function testHiddenParentDisablesChildPromotions(): void
    {
        $data = CartHarness::calculate([[6, 1]]);

        $this->assertConsistent($data);
        $this->assertSame([], $data['items'][0]['discounts']);
        $this->assertSame(1000, $data['items'][0]['final_total']);
    }

    public function testOtherCategoryStillAppliesWhenOneBranchIsHidden(): void
    {
        $data = CartHarness::calculate([[19, 1]]);

        $this->assertConsistent($data);
        $this->assertSame('Протеины', $data['items'][0]['discounts'][0]['name']);
        $this->assertSame(10, $data['items'][0]['discounts'][0]['percent']);
        $this->assertSame(900, $data['items'][0]['final_total']);
    }

    public function testEqualPercentPrefersDeeperCategory(): void
    {
        $data = CartHarness::calculate([[7, 1]]);

        $this->assertConsistent($data);
        $this->assertSame('Одежда', $data['items'][0]['discounts'][0]['name']);
        $this->assertSame(10, $data['items'][0]['discounts'][0]['percent']);
        $this->assertSame(900, $data['items'][0]['final_total']);
    }

    public function testEqualPercentAndDepthPrefersSmallerPromotionId(): void
    {
        $data = CartHarness::calculate([[8, 1]]);

        $this->assertConsistent($data);
        $this->assertSame('Группа А', $data['items'][0]['discounts'][0]['name']);
        $this->assertSame(15, $data['items'][0]['discounts'][0]['percent']);
        $this->assertSame(850, $data['items'][0]['final_total']);
    }

    public function testInactivePromotionFallsBackToParent(): void
    {
        $data = CartHarness::calculate([[11, 1]]);

        $this->assertConsistent($data);
        $this->assertSame('Спортивное питание', $data['items'][0]['discounts'][0]['name']);
        $this->assertSame(5, $data['items'][0]['discounts'][0]['percent']);
        $this->assertSame(950, $data['items'][0]['final_total']);
    }

    public function testPromotionOutsideItsPeriodIsIgnored(): void
    {
        $expired = CartHarness::calculate([[9, 1]]);
        $future = CartHarness::calculate([[10, 1]]);

        $this->assertSame([], $expired['items'][0]['discounts']);
        $this->assertSame(1000, $expired['items'][0]['final_total']);
        $this->assertSame([], $future['items'][0]['discounts']);
        $this->assertSame(1000, $future['items'][0]['final_total']);
    }

    public function testCategoryPromotionDateBoundariesUseMoscowCalendarDays(): void
    {
        $onStart = CartHarness::calculate([[16, 1]], clock: CartHarness::clock('2026-06-15 00:00:00'));
        $onEnd = CartHarness::calculate([[16, 1]], clock: CartHarness::clock('2026-06-15 23:59:59'));
        $before = CartHarness::calculate([[16, 1]], clock: CartHarness::clock('2026-06-14 23:59:59'));
        $after = CartHarness::calculate([[16, 1]], clock: CartHarness::clock('2026-06-16 00:00:00'));

        $this->assertSame(900, $onStart['items'][0]['final_total']);
        $this->assertSame(900, $onEnd['items'][0]['final_total']);
        $this->assertSame(1000, $before['items'][0]['final_total']);
        $this->assertSame(1000, $after['items'][0]['final_total']);
    }

    public function testMoscowTimezoneNotUtc(): void
    {
        $stillActiveInMoscow = CartHarness::calculate(
            [[16, 1]],
            clock: CartHarness::clockUtc('2026-06-14 21:00:00'),
        );
        $alreadyExpiredInMoscow = CartHarness::calculate(
            [[16, 1]],
            clock: CartHarness::clockUtc('2026-06-15 21:00:00'),
        );

        $this->assertSame(900, $stillActiveInMoscow['items'][0]['final_total']);
        $this->assertSame(1000, $alreadyExpiredInMoscow['items'][0]['final_total']);
    }

    public function testPromoCodeIsCaseInsensitiveAndCanonicalInResponse(): void
    {
        $data = CartHarness::calculate([[1, 1]], promoCode: 'sport10');

        $this->assertConsistent($data);
        $this->assertSame([[
            'type' => 'promo_code',
            'code' => 'SPORT10',
            'percent' => 10,
            'amount' => 100,
        ]], $data['items'][0]['discounts']);
        $this->assertSame(900, $data['summary']['products_total']);
    }

    public function testPromoMinimumIsCheckedAfterPreviousDiscounts(): void
    {
        $error = $this->expectCart(function (): void {
            CartHarness::cart([[23, 1]], promoCode: 'NEW5');
        });

        $this->assertSame(ErrorCode::PROMO_MIN_AMOUNT, $error->errorCode);
        $this->assertSame(500, $error->details['current_amount']);
        $this->assertSame(1000, $error->details['min_amount']);

        $passed = CartHarness::calculate([[1, 1]], promoCode: 'NEW5');
        $this->assertSame(950, $passed['summary']['products_total']);
        $this->assertSame(50, $passed['summary']['promo_discount']);
    }

    public function testPromoMinimumBoundary(): void
    {
        $below = $this->expectCart(function (): void {
            CartHarness::cart([[24, 1]], promoCode: 'BIG15');
        });
        $this->assertSame(ErrorCode::PROMO_MIN_AMOUNT, $below->errorCode);
        $this->assertSame(4999, $below->details['current_amount']);

        $exact = CartHarness::calculate([[1, 5]], promoCode: 'BIG15');
        $this->assertConsistent($exact);
        $this->assertSame(4250, $exact['summary']['products_total']);
        $this->assertSame(750, $exact['summary']['promo_discount']);
    }

    public function testInactivePromo(): void
    {
        $error = $this->expectCart(function (): void {
            CartHarness::cart([[1, 1]], promoCode: 'dead20');
        });
        $this->assertSame(ErrorCode::PROMO_INACTIVE, $error->errorCode);
        $this->assertSame(422, $error->statusCode);
    }

    public function testUnknownPromoStillCalculates(): void
    {
        $without = CartHarness::calculate([[1, 1]]);
        $unknown = CartHarness::calculate([[1, 1]], promoCode: 'NOPE');

        $this->assertConsistent($unknown);
        $this->assertSame($without['items'], $unknown['items']);
        $this->assertSame($without['summary'], $unknown['summary']);
        $this->assertSame($without['payments'], $unknown['payments']);
        $this->assertNull($without['promo']);
        $this->assertSame([
            'code' => 'NOPE',
            'applied' => false,
            'status' => ErrorCode::PROMO_NOT_FOUND,
            'message' => 'Промокод не найден',
        ], $unknown['promo']);
        $this->assertSame(0, $unknown['summary']['promo_discount']);
    }

    public function testPromoBeforeStartAndAfterEnd(): void
    {
        $future = $this->expectCart(function (): void {
            CartHarness::cart([[1, 1]], promoCode: 'FUTURE30');
        });
        $past = $this->expectCart(function (): void {
            CartHarness::cart([[1, 1]], promoCode: 'PAST30');
        });

        $this->assertSame(ErrorCode::PROMO_EXPIRED, $future->errorCode);
        $this->assertSame('Промокод ещё не действует', $future->getMessage());
        $this->assertSame(ErrorCode::PROMO_EXPIRED, $past->errorCode);
        $this->assertSame('Срок действия промокода истёк', $past->getMessage());
    }

    public function testPromoDateBoundariesAndMoscowOffset(): void
    {
        $start = CartHarness::calculate([[1, 1]], promoCode: 'TODAY10', clock: CartHarness::clock('2026-06-15 00:00:00'));
        $end = CartHarness::calculate([[1, 1]], promoCode: 'TODAY10', clock: CartHarness::clock('2026-06-15 23:59:59'));
        $this->assertSame(900, $start['summary']['products_total']);
        $this->assertSame(900, $end['summary']['products_total']);

        $before = $this->expectCart(function (): void {
            CartHarness::cart([[1, 1]], promoCode: 'TODAY10', clock: CartHarness::clock('2026-06-14 23:59:59'));
        });
        $after = $this->expectCart(function (): void {
            CartHarness::cart([[1, 1]], promoCode: 'TODAY10', clock: CartHarness::clock('2026-06-16 00:00:00'));
        });
        $this->assertSame('Промокод ещё не действует', $before->getMessage());
        $this->assertSame('Срок действия промокода истёк', $after->getMessage());

        $moscowAlreadyNextDay = $this->expectCart(function (): void {
            CartHarness::cart([[1, 1]], promoCode: 'TODAY10', clock: CartHarness::clockUtc('2026-06-15 21:00:00'));
        });
        $this->assertSame('Срок действия промокода истёк', $moscowAlreadyNextDay->getMessage());

        $utcStillPreviousDay = CartHarness::calculate(
            [[1, 1]],
            promoCode: 'TODAY10',
            clock: CartHarness::clockUtc('2026-06-14 21:00:00'),
        );
        $this->assertSame(900, $utcStillPreviousDay['summary']['products_total']);
    }

    public function testStackedDiscountsUseRoundedPositionCost(): void
    {
        $data = CartHarness::calculate([[17, 1]], true, 'SPORT10');

        $this->assertConsistent($data);
        $this->assertSame([
            ['type' => 'category', 'name' => 'Протеины', 'percent' => 10, 'amount' => 33],
            ['type' => 'registered_customer', 'percent' => 5, 'amount' => 15],
        ], $data['items'][0]['discounts']);
        $this->assertSame(285, $data['items'][0]['final_total']);
        $this->assertSame(333, $data['summary']['original_total']);
        $this->assertSame(48, $data['summary']['total_discount']);
        $this->assertSame(0, $data['summary']['promo_discount']);
        $this->assertSame(285, $data['summary']['products_total']);
    }

    public function testPromoCodeSkipsItemsWithCategoryPromotion(): void
    {
        $data = CartHarness::calculate([[2, 1], [1, 1], [9, 1]], true, 'SPORT10');

        $this->assertConsistent($data);
        $this->assertNull($data['promo']);
        $this->assertSame([
            ['type' => 'category', 'name' => 'Протеины', 'percent' => 10, 'amount' => 200],
            ['type' => 'registered_customer', 'percent' => 5, 'amount' => 90],
        ], $data['items'][0]['discounts']);
        $this->assertSame(1710, $data['items'][0]['final_total']);
        $this->assertSame([
            ['type' => 'registered_customer', 'percent' => 5, 'amount' => 50],
            ['type' => 'promo_code', 'code' => 'SPORT10', 'percent' => 10, 'amount' => 95],
        ], $data['items'][1]['discounts']);
        $this->assertSame(855, $data['items'][1]['final_total']);
        $this->assertSame([
            ['type' => 'registered_customer', 'percent' => 5, 'amount' => 50],
            ['type' => 'promo_code', 'code' => 'SPORT10', 'percent' => 10, 'amount' => 95],
        ], $data['items'][2]['discounts']);
        $this->assertSame(855, $data['items'][2]['final_total']);
        $this->assertSame(200, $data['summary']['category_discount']);
        $this->assertSame(190, $data['summary']['customer_discount']);
        $this->assertSame(190, $data['summary']['promo_discount']);
        $this->assertSame(3420, $data['summary']['products_total']);

        $roundedAway = CartHarness::calculate([[25, 1]], promoCode: 'SPORT10');
        $this->assertSame([], $roundedAway['items'][0]['discounts']);
        $this->assertSame(10, $roundedAway['items'][0]['final_total']);
        $this->assertSame(0, $roundedAway['summary']['promo_discount']);
        $this->assertNull($roundedAway['promo']);
    }

    public function testHalfUpOnPositionCostOmitsZeroDiscount(): void
    {
        $fifteen = CartHarness::calculate([[12, 1]]);
        $this->assertSame(9, $fifteen['items'][0]['final_total']);
        $this->assertSame(1, $fifteen['items'][0]['discounts'][0]['amount']);

        $oneRuble = CartHarness::calculate([[13, 1]]);
        $this->assertSame(1, $oneRuble['items'][0]['final_total']);
        $this->assertSame([], $oneRuble['items'][0]['discounts']);

        $half = CartHarness::calculate([[18, 1]]);
        $this->assertSame(8, $half['items'][0]['final_total']);
        $this->assertSame(7, $half['items'][0]['discounts'][0]['amount']);

        $registeredHalf = CartHarness::calculate([[22, 1]], true);
        $this->assertSame(10, $registeredHalf['items'][0]['final_total']);
        $this->assertSame([], $registeredHalf['items'][0]['discounts']);

        $bothHalves = CartHarness::calculate([[25, 1]], true);
        $this->assertSame(10, $bothHalves['items'][0]['final_total']);
        $this->assertSame([], $bothHalves['items'][0]['discounts']);
    }

    public function testPercentAppliesToLineTotalNotToRoundedUnitPrice(): void
    {
        $data = CartHarness::calculate([[12, 3]]);

        $this->assertSame(30, $data['items'][0]['original_total']);
        $this->assertSame(26, $data['items'][0]['final_total']);
        $this->assertSame(4, $data['items'][0]['discounts'][0]['amount']);
    }

    public function testGiftThresholdsAndSingleHighestGift(): void
    {
        $this->assertNull(CartHarness::calculate([[1, 2]])['summary']['gift']);

        $shaker = CartHarness::calculate([[1, 3]]);
        $this->assertSame(['id' => 1, 'name' => 'Шейкер', 'price' => 0], $shaker['summary']['gift']);
        $this->assertSame(3350, $shaker['summary']['grand_total']);

        $stillShaker = CartHarness::calculate([[1, 6]]);
        $this->assertSame(1, $stillShaker['summary']['gift']['id']);

        $bottle = CartHarness::calculate([[1, 7]]);
        $this->assertSame(['id' => 2, 'name' => 'Спортивная бутылка', 'price' => 0], $bottle['summary']['gift']);

        $almostBag = CartHarness::calculate([[1, 11]]);
        $this->assertSame(2, $almostBag['summary']['gift']['id']);

        $bag = CartHarness::calculate([[1, 12]]);
        $this->assertSame(['id' => 3, 'name' => 'Спортивная сумка', 'price' => 0], $bag['summary']['gift']);
        $this->assertSame(12000, $bag['summary']['products_total']);
        $this->assertSame(12000, array_sum(array_column($bag['payments'], 'amount')));
    }

    public function testStandardDeliveryBecomesFreeFromThreshold(): void
    {
        $paid = CartHarness::calculate([[1, 4]]);
        $this->assertSame(4000, $paid['summary']['products_total']);
        $this->assertSame(350, $paid['summary']['delivery']['original_price']);
        $this->assertSame(350, $paid['summary']['delivery']['final_price']);
        $this->assertFalse($paid['summary']['delivery']['free_delivery']);
        $this->assertSame(4350, $paid['summary']['grand_total']);

        $free = CartHarness::calculate([[1, 5]]);
        $this->assertSame(5000, $free['summary']['products_total']);
        $this->assertSame(0, $free['summary']['delivery']['final_price']);
        $this->assertTrue($free['summary']['delivery']['free_delivery']);
        $this->assertSame(5000, $free['summary']['grand_total']);
        $this->assertSame(5000, $free['payments'][0]['amount']);
    }

    public function testExpressStaysPaidAboveFreeDeliveryThreshold(): void
    {
        $data = CartHarness::calculate([[1, 12]], delivery: 'express');

        $this->assertSame('express', $data['summary']['delivery']['type']);
        $this->assertSame(700, $data['summary']['delivery']['original_price']);
        $this->assertSame(700, $data['summary']['delivery']['final_price']);
        $this->assertFalse($data['summary']['delivery']['free_delivery']);
        $this->assertSame(12700, $data['summary']['grand_total']);
        $this->assertSame(12000, array_sum(array_column($data['payments'], 'amount')));
    }

    public function testPaymentsFollowDiscountedLinesOfEachLegalEntity(): void
    {
        $data = CartHarness::calculate([[2, 1], [4, 1]]);

        $this->assertConsistent($data);
        $this->assertSame(1800, $data['items'][0]['final_total']);
        $this->assertSame(800, $data['items'][1]['final_total']);
        $this->assertSame([
            ['legal_entity_id' => 1, 'legal_entity_name' => 'ООО Спорт', 'amount' => 1800],
            ['legal_entity_id' => 2, 'legal_entity_name' => 'ООО Мерч', 'amount' => 800],
        ], $data['payments']);
        $this->assertSame(2600, $data['summary']['products_total']);
    }

    public function testOneRubleLinesStayWithTheirLegalEntities(): void
    {
        $data = CartHarness::calculate([[20, 1], [21, 1]]);

        $this->assertConsistent($data);
        $this->assertSame([
            ['legal_entity_id' => 1, 'legal_entity_name' => 'ООО Спорт', 'amount' => 1],
            ['legal_entity_id' => 2, 'legal_entity_name' => 'ООО Мерч', 'amount' => 1],
        ], $data['payments']);
    }

    public function testUnknownAndInactiveProducts(): void
    {
        $missing = $this->expectCart(function (): void {
            CartHarness::cart([[99, 1]]);
        });
        $inactive = $this->expectCart(function (): void {
            CartHarness::cart([[14, 1]]);
        });

        $this->assertSame(ErrorCode::PRODUCT_NOT_FOUND, $missing->errorCode);
        $this->assertSame(404, $missing->statusCode);
        $this->assertSame(ErrorCode::PRODUCT_INACTIVE, $inactive->errorCode);
        $this->assertSame(422, $inactive->statusCode);
        $this->assertSame(14, $inactive->details['product_id']);
    }

    public function testPromoThatRoundsToZeroLeavesNoDiscountRow(): void
    {
        $data = $this->calculateCatalog(
            [
                $this->productRow(1, 'Мелочь', 1, 1),
            ],
            [[1, 1]],
            [
                [
                    'code' => 'TINY',
                    'percent' => 10,
                    'starts_at' => '2026-01-01',
                    'ends_at' => '2026-12-31',
                    'min_amount' => null,
                    'is_active' => true,
                ],
            ],
            'tiny',
        );

        $this->assertSame([], $data['items'][0]['discounts']);
        $this->assertSame(1, $data['items'][0]['final_total']);
        $this->assertSame(0, $data['summary']['promo_discount']);
        $this->assertNull($data['promo']);
        $this->assertSame(1, $data['payments'][0]['amount']);
    }

    public function testZeroPriceLineDoesNotCreatePayment(): void
    {
        $data = $this->calculateCatalog(
            [
                $this->productRow(1, 'Нулевой', 0, 1),
                $this->productRow(2, 'Платный', 500, 2),
            ],
            [[1, 1], [2, 1]],
        );

        $this->assertSame([
            ['legal_entity_id' => 2, 'legal_entity_name' => 'ООО Мерч', 'amount' => 500],
        ], $data['payments']);
        $this->assertSame(500, $data['summary']['products_total']);
    }

    public function testSameInputIsDeterministic(): void
    {
        $first = CartHarness::calculate([[17, 2], [4, 3]], true, 'sport10', 'express');
        $second = CartHarness::calculate([[17, 2], [4, 3]], true, 'sport10', 'express');

        $this->assertSame($first, $second);
        $this->assertConsistent($first);
    }

    /**
     * @param array<string, mixed> $data
     */
    private function assertConsistent(array $data): void
    {
        $this->assertSame('RUB', $data['currency']);
        $this->assertSame('Europe/Moscow', $data['timezone']);

        $original = 0;
        $category = 0;
        $customer = 0;
        $promo = 0;
        $final = 0;
        foreach ($data['items'] as $item) {
            $lineDiscount = 0;
            foreach ($item['discounts'] as $discount) {
                $lineDiscount += $discount['amount'];
                if ($discount['type'] === 'category') {
                    $category += $discount['amount'];
                } elseif ($discount['type'] === 'registered_customer') {
                    $customer += $discount['amount'];
                } elseif ($discount['type'] === 'promo_code') {
                    $promo += $discount['amount'];
                }
            }
            $this->assertSame($item['unit_price'] * $item['quantity'], $item['original_total']);
            $this->assertSame($item['original_total'] - $lineDiscount, $item['final_total']);
            $original += $item['original_total'];
            $final += $item['final_total'];
        }

        $summary = $data['summary'];
        $this->assertSame($original, $summary['original_total']);
        $this->assertSame($category, $summary['category_discount']);
        $this->assertSame($customer, $summary['customer_discount']);
        $this->assertSame($promo, $summary['promo_discount']);
        $this->assertSame($category + $customer + $promo, $summary['total_discount']);
        $this->assertSame($final, $summary['products_total']);
        $this->assertSame($summary['products_total'] + $summary['delivery']['final_price'], $summary['grand_total']);
        $this->assertSame($summary['products_total'], array_sum(array_column($data['payments'], 'amount')));
        if ($summary['gift'] !== null) {
            $this->assertSame(0, $summary['gift']['price']);
        }
    }

    /**
     * @param list<array<string, mixed>> $products
     * @param list<array{0: int, 1: int}> $items
     * @param list<array<string, mixed>> $promoCodes
     * @return array<string, mixed>
     */
    private function calculateCatalog(array $products, array $items, array $promoCodes = [], ?string $promoCode = null): array
    {
        $path = tempnam(sys_get_temp_dir(), 'catalog');
        if ($path === false) {
            $this->fail('Не удалось создать временный каталог.');
        }

        $encoded = json_encode([
            'legal_entities' => [
                ['id' => 1, 'name' => 'ООО Спорт'],
                ['id' => 2, 'name' => 'ООО Мерч'],
            ],
            'categories' => [],
            'products' => $products,
            'category_promotions' => [],
            'promo_codes' => $promoCodes,
            'gifts' => [],
            'delivery' => [
                'standard' => ['price' => 350, 'free_from' => 5000],
                'express' => ['price' => 700, 'free_from' => null],
            ],
            'registered_customer_discount_percent' => 0,
        ], JSON_THROW_ON_ERROR);
        file_put_contents($path, $encoded);

        try {
            return CartHarness::calculate($items, promoCode: $promoCode, catalogPath: $path);
        } finally {
            unlink($path);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function productRow(int $id, string $name, int $price, int $legalEntityId): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'price' => $price,
            'category_ids' => [],
            'legal_entity_id' => $legalEntityId,
            'is_active' => true,
        ];
    }

    private function expectCart(callable $action): CartException
    {
        try {
            $action();
        } catch (CartException $exception) {
            return $exception;
        }

        $this->fail('Ожидалось бизнес-исключение.');
    }
}
