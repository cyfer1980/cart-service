<?php

declare(strict_types=1);

namespace tests\unit;

use app\dto\GiftOffer;
use app\services\GiftCalculator;
use PHPUnit\Framework\TestCase;
use tests\support\CatalogFactory;

final class GiftCalculatorTest extends TestCase
{
    private GiftCalculator $gifts;

    protected function setUp(): void
    {
        $this->gifts = new GiftCalculator();
    }

    public function testNothingBelowEveryThreshold(): void
    {
        $gift = $this->gifts->choose($this->catalog(), 2999);

        $this->assertNull($gift);
    }

    public function testExactThresholdQualifies(): void
    {
        $gift = $this->gifts->choose($this->catalog(), 3000);

        $this->assertNotNull($gift);
        $this->assertSame(1, $gift->id);
        $this->assertSame('Шейкер', $gift->name);
    }

    public function testHighestReachedThresholdWinsRegardlessOfOrder(): void
    {
        $catalog = $this->catalog([
            new GiftOffer(3, 'Сумка', 12000),
            new GiftOffer(1, 'Шейкер', 3000),
            new GiftOffer(2, 'Бутылка', 7000),
        ]);

        $this->assertSame(1, $this->gifts->choose($catalog, 6999)?->id);
        $this->assertSame(2, $this->gifts->choose($catalog, 7000)?->id);
        $this->assertSame(2, $this->gifts->choose($catalog, 11999)?->id);
        $this->assertSame(3, $this->gifts->choose($catalog, 12000)?->id);
    }

    public function testEqualThresholdPrefersSmallerId(): void
    {
        $higherIdFirst = $this->catalog([
            new GiftOffer(5, 'Поздний', 1000),
            new GiftOffer(2, 'Ранний', 1000),
        ]);
        $lowerIdFirst = $this->catalog([
            new GiftOffer(2, 'Ранний', 1000),
            new GiftOffer(5, 'Поздний', 1000),
        ]);

        $this->assertSame(2, $this->gifts->choose($higherIdFirst, 1000)?->id);
        $this->assertSame(2, $this->gifts->choose($lowerIdFirst, 1500)?->id);
    }

    public function testLowerIdDoesNotBeatHigherThreshold(): void
    {
        $catalog = $this->catalog([
            new GiftOffer(1, 'Дешёвый', 1000),
            new GiftOffer(9, 'Дорогой', 2000),
        ]);

        $this->assertSame(9, $this->gifts->choose($catalog, 2000)?->id);
    }

    public function testEmptyGiftList(): void
    {
        $gift = $this->gifts->choose(CatalogFactory::make(), 100_000);

        $this->assertNull($gift);
    }

    /**
     * @param list<GiftOffer>|null $gifts
     */
    private function catalog(?array $gifts = null): \app\dto\Catalog
    {
        return CatalogFactory::make(gifts: $gifts ?? [
            new GiftOffer(1, 'Шейкер', 3000),
            new GiftOffer(2, 'Бутылка', 7000),
        ]);
    }
}
