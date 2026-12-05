<?php

declare(strict_types=1);

namespace tests\support;

use app\dto\CalculatedCart;
use app\dto\CartInput;
use app\dto\CartLineInput;
use app\repositories\CatalogRepository;
use app\services\CartCalculationService;
use app\services\ClockInterface;
use app\services\DeliveryCalculator;
use app\services\DiscountCalculator;
use app\services\FrozenClock;
use app\services\GiftCalculator;
use app\services\PaymentSplitter;
use app\services\PromoCodeService;
use DateTimeImmutable;
use DateTimeZone;

final class CartHarness
{
    public static function clock(string $moment): ClockInterface
    {
        return new FrozenClock(new DateTimeImmutable($moment, new DateTimeZone('Europe/Moscow')));
    }

    public static function clockUtc(string $moment): ClockInterface
    {
        return new FrozenClock(new DateTimeImmutable($moment, new DateTimeZone('UTC')));
    }

    public static function service(?ClockInterface $clock = null, ?string $catalogPath = null): CartCalculationService
    {
        $clock ??= self::clock('2026-06-15 12:00:00');
        $catalogPath ??= dirname(__DIR__) . '/fixtures/catalog.json';

        return self::assemble(new CatalogRepository($catalogPath), $clock);
    }

    private static function assemble(CatalogRepository $catalogs, ClockInterface $clock): CartCalculationService
    {
        return new CartCalculationService(
            $catalogs,
            new DiscountCalculator($clock),
            new PromoCodeService($clock),
            new GiftCalculator(),
            new DeliveryCalculator(),
            new PaymentSplitter(),
        );
    }

    /**
     * @param list<array{0: int, 1: int}> $items
     */
    public static function input(
        array $items,
        bool $registered = false,
        ?string $promoCode = null,
        string $delivery = 'standard',
    ): CartInput {
        $lines = [];
        foreach ($items as [$productId, $quantity]) {
            $lines[] = new CartLineInput($productId, $quantity);
        }

        return new CartInput($registered, $lines, $promoCode, $delivery);
    }

    /**
     * @param list<array{0: int, 1: int}> $items
     * @return array<string, mixed>
     */
    public static function calculate(
        array $items,
        bool $registered = false,
        ?string $promoCode = null,
        string $delivery = 'standard',
        ?ClockInterface $clock = null,
        ?string $catalogPath = null,
    ): array {
        $cart = self::cart($items, $registered, $promoCode, $delivery, $clock, $catalogPath);

        return $cart->toArray();
    }

    /**
     * @param list<array{0: int, 1: int}> $items
     */
    public static function cart(
        array $items,
        bool $registered = false,
        ?string $promoCode = null,
        string $delivery = 'standard',
        ?ClockInterface $clock = null,
        ?string $catalogPath = null,
    ): CalculatedCart {
        return self::service($clock, $catalogPath)->calculate(
            self::input($items, $registered, $promoCode, $delivery),
        );
    }
}
