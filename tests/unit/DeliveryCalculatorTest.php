<?php

declare(strict_types=1);

namespace tests\unit;

use app\dto\DeliveryMethod;
use app\exceptions\CartException;
use app\exceptions\ErrorCode;
use app\services\DeliveryCalculator;
use PHPUnit\Framework\TestCase;
use tests\support\CatalogFactory;

final class DeliveryCalculatorTest extends TestCase
{
    private DeliveryCalculator $delivery;

    protected function setUp(): void
    {
        $this->delivery = new DeliveryCalculator();
    }

    public function testUnknownType(): void
    {
        try {
            $this->delivery->calculate($this->catalog(), 'drone', 10_000);
            $this->fail('Ожидался отказ в доставке.');
        } catch (CartException $exception) {
            $this->assertSame(ErrorCode::INVALID_DELIVERY, $exception->errorCode);
            $this->assertSame(400, $exception->statusCode);
            $this->assertSame('Неизвестный тип доставки', $exception->getMessage());
            $this->assertSame(['delivery' => 'drone'], $exception->details);
        }
    }

    public function testStandardIsPaidBelowFreeThreshold(): void
    {
        $quote = $this->delivery->calculate($this->catalog(), 'standard', 4999);

        $this->assertSame('standard', $quote->type);
        $this->assertSame(350, $quote->originalPrice);
        $this->assertSame(350, $quote->finalPrice);
        $this->assertFalse($quote->freeDelivery);
    }

    public function testStandardBecomesFreeAtThresholdAndAbove(): void
    {
        $exact = $this->delivery->calculate($this->catalog(), 'standard', 5000);
        $above = $this->delivery->calculate($this->catalog(), 'standard', 5001);

        $this->assertSame(0, $exact->finalPrice);
        $this->assertTrue($exact->freeDelivery);
        $this->assertSame(350, $exact->originalPrice);
        $this->assertSame(0, $above->finalPrice);
        $this->assertTrue($above->freeDelivery);
    }

    public function testStandardWithoutFreeThresholdStaysPaid(): void
    {
        $quote = $this->delivery->calculate(
            CatalogFactory::make(deliveryMethods: [new DeliveryMethod('standard', 350, null)]),
            'standard',
            100_000,
        );

        $this->assertSame(350, $quote->finalPrice);
        $this->assertFalse($quote->freeDelivery);
    }

    public function testExpressStaysPaidAboveStandardThreshold(): void
    {
        $quote = $this->delivery->calculate($this->catalog(), 'express', 50_000);

        $this->assertSame('express', $quote->type);
        $this->assertSame(700, $quote->originalPrice);
        $this->assertSame(700, $quote->finalPrice);
        $this->assertFalse($quote->freeDelivery);
    }

    public function testOnlyStandardTypeCanBeFree(): void
    {
        $quote = $this->delivery->calculate(
            CatalogFactory::make(deliveryMethods: [new DeliveryMethod('pickup', 200, 100)]),
            'pickup',
            500,
        );

        $this->assertSame(200, $quote->finalPrice);
        $this->assertFalse($quote->freeDelivery);
    }

    private function catalog(): \app\dto\Catalog
    {
        return CatalogFactory::make(deliveryMethods: [
            new DeliveryMethod('standard', 350, 5000),
            new DeliveryMethod('express', 700, null),
        ]);
    }
}
