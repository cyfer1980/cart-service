<?php

declare(strict_types=1);

namespace tests\unit;

use PHPUnit\Framework\TestCase;
use tests\support\CartHarness;

final class DemoCatalogTest extends TestCase
{
    private const CATALOG = __DIR__ . '/../../data/catalog.json';

    public function testWheyStackMatchesIllustratedAmounts(): void
    {
        $data = $this->demo([[1, 2]], true, 'SPORT10');

        $this->assertSame([
            ['type' => 'category', 'name' => 'Протеины', 'percent' => 10, 'amount' => 698],
            ['type' => 'registered_customer', 'percent' => 5, 'amount' => 314],
            ['type' => 'promo_code', 'code' => 'SPORT10', 'percent' => 10, 'amount' => 597],
        ], $data['items'][0]['discounts']);
        $this->assertSame(5371, $data['items'][0]['final_total']);
        $this->assertSame(5371, $data['summary']['products_total']);
        $this->assertSame(['id' => 1, 'name' => 'Шейкер', 'price' => 0], $data['summary']['gift']);
        $this->assertTrue($data['summary']['delivery']['free_delivery']);
        $this->assertSame(0, $data['summary']['delivery']['final_price']);
        $this->assertSame(5371, $data['summary']['grand_total']);
        $this->assertSame('ООО Спорт', $data['payments'][0]['legal_entity_name']);
        $this->assertSame(5371, $data['payments'][0]['amount']);
    }

    public function testExpiredAndInactiveCategoryRulesOnLiveCatalog(): void
    {
        $creatine = $this->demo([[2, 1]]);
        $this->assertSame('Спортивное питание', $creatine['items'][0]['discounts'][0]['name']);
        $this->assertSame(5, $creatine['items'][0]['discounts'][0]['percent']);
        $this->assertSame(1511, $creatine['items'][0]['final_total']);

        $bar = $this->demo([[5, 1]]);
        $this->assertSame('Спортивное питание', $bar['items'][0]['discounts'][0]['name']);
        $this->assertSame(181, $bar['items'][0]['final_total']);

        $shirt = $this->demo([[4, 1]]);
        $this->assertSame('Одежда', $shirt['items'][0]['discounts'][0]['name']);
        $this->assertSame(15, $shirt['items'][0]['discounts'][0]['percent']);
        $this->assertSame(1692, $shirt['items'][0]['final_total']);
    }

    public function testAccessoriesPromotionDependsOnMoscowDate(): void
    {
        $december = $this->demo([[3, 1]], clock: '2026-12-04 12:00:00');
        $this->assertSame('Мерч', $december['items'][0]['discounts'][0]['name']);
        $this->assertSame(15, $december['items'][0]['discounts'][0]['percent']);
        $this->assertSame(417, $december['items'][0]['final_total']);

        $june = $this->demo([[3, 1]], clock: '2026-06-15 12:00:00');
        $this->assertSame('Аксессуары', $june['items'][0]['discounts'][0]['name']);
        $this->assertSame(30, $june['items'][0]['discounts'][0]['percent']);
        $this->assertSame(343, $june['items'][0]['final_total']);
    }

    public function testBagUsesDeeperEqualPercentOutsideAccessoriesWindow(): void
    {
        $december = $this->demo([[6, 1]], clock: '2026-12-04 12:00:00');
        $this->assertSame('Одежда', $december['items'][0]['discounts'][0]['name']);
        $this->assertSame(2117, $december['items'][0]['final_total']);

        $june = $this->demo([[6, 1]], clock: '2026-06-15 12:00:00');
        $this->assertSame('Аксессуары', $june['items'][0]['discounts'][0]['name']);
        $this->assertSame(30, $june['items'][0]['discounts'][0]['percent']);
        $this->assertSame(1743, $june['items'][0]['final_total']);
    }

    public function testPromoThresholdUsesDiscountedMerchandise(): void
    {
        $data = CartHarness::service(CartHarness::clock('2026-12-04 12:00:00'), self::CATALOG);
        try {
            $data->calculate(CartHarness::input([[1, 1], [2, 1]], promoCode: 'BIG15'));
            $this->fail('Промокод не должен пройти.');
        } catch (\app\exceptions\CartException $exception) {
            $this->assertSame('PROMO_MIN_AMOUNT', $exception->errorCode);
            $this->assertSame(4652, $exception->details['current_amount']);
        }
    }

    public function testTwoLegalEntitiesOnLiveCatalog(): void
    {
        $data = $this->demo([[1, 1], [3, 1]]);

        $this->assertSame(3141, $data['items'][0]['final_total']);
        $this->assertSame(417, $data['items'][1]['final_total']);
        $this->assertSame(3558, $data['summary']['products_total']);
        $this->assertSame(350, $data['summary']['delivery']['final_price']);
        $this->assertSame(3908, $data['summary']['grand_total']);
        $this->assertSame([
            ['legal_entity_id' => 1, 'legal_entity_name' => 'ООО Спорт', 'amount' => 3141],
            ['legal_entity_id' => 2, 'legal_entity_name' => 'ООО Мерч', 'amount' => 417],
        ], $data['payments']);
    }

    /**
     * @param list<array{0: int, 1: int}> $items
     * @return array<string, mixed>
     */
    private function demo(
        array $items,
        bool $registered = false,
        ?string $promo = null,
        string $delivery = 'standard',
        string $clock = '2026-12-04 12:00:00',
    ): array {
        return CartHarness::calculate(
            $items,
            $registered,
            $promo,
            $delivery,
            CartHarness::clock($clock),
            self::CATALOG,
        );
    }
}
