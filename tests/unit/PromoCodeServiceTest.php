<?php

declare(strict_types=1);

namespace tests\unit;

use app\dto\Catalog;
use app\dto\PromoCode;
use app\exceptions\CartException;
use app\exceptions\ErrorCode;
use app\services\ClockInterface;
use app\services\PromoCodeService;
use PHPUnit\Framework\TestCase;
use tests\support\CartHarness;
use tests\support\CatalogFactory;

final class PromoCodeServiceTest extends TestCase
{
    public function testUnknownCodeReturnsNull(): void
    {
        $promo = $this->service()->findApplicable($this->catalog(), 'NOPE', 5000);

        $this->assertNull($promo);
    }

    public function testLookupIsCaseInsensitiveAndTrimsSpaces(): void
    {
        $promo = $this->service()->findApplicable($this->catalog(), '  sport10 ', 1000);

        $this->assertNotNull($promo);
        $this->assertSame('SPORT10', $promo->code);
        $this->assertSame(10, $promo->percent);
    }

    public function testNotFoundNoticeKeepsTrimmedOriginalCode(): void
    {
        $notice = $this->service()->notFound('  Nope  ');

        $this->assertSame('Nope', $notice->code);
        $this->assertSame(ErrorCode::PROMO_NOT_FOUND, $notice->status);
        $this->assertSame('Промокод не найден', $notice->message);
    }

    public function testInactiveCodeFailsBeforeDateAndAmount(): void
    {
        $error = $this->expectCart(function (): void {
            $this->service()->findApplicable(
                $this->catalog($this->promo(active: false, startsAt: '2020-01-01', endsAt: '2020-01-02', minAmount: 10_000)),
                'SPORT10',
                1,
            );
        });

        $this->assertSame(ErrorCode::PROMO_INACTIVE, $error->errorCode);
        $this->assertSame(422, $error->statusCode);
        $this->assertSame('Промокод неактивен', $error->getMessage());
        $this->assertSame(['code' => 'SPORT10'], $error->details);
    }

    public function testCodeBeforeStart(): void
    {
        $error = $this->expectCart(function (): void {
            $this->service()->findApplicable(
                $this->catalog($this->promo(startsAt: '2026-07-01', endsAt: '2026-07-31')),
                'SPORT10',
                5000,
            );
        });

        $this->assertSame(ErrorCode::PROMO_EXPIRED, $error->errorCode);
        $this->assertSame('Промокод ещё не действует', $error->getMessage());
        $this->assertSame('2026-07-01', $error->details['starts_at']);
        $this->assertSame('2026-07-31', $error->details['ends_at']);
    }

    public function testCodeAfterEnd(): void
    {
        $error = $this->expectCart(function (): void {
            $this->service()->findApplicable(
                $this->catalog($this->promo(startsAt: '2026-01-01', endsAt: '2026-06-01', minAmount: 100_000)),
                'SPORT10',
                1,
            );
        });

        $this->assertSame(ErrorCode::PROMO_EXPIRED, $error->errorCode);
        $this->assertSame('Срок действия промокода истёк', $error->getMessage());
    }

    public function testInclusiveMoscowBounds(): void
    {
        $catalog = $this->catalog($this->promo(startsAt: '2026-06-15', endsAt: '2026-06-15'));

        $this->assertNotNull($this->service(CartHarness::clock('2026-06-15 00:00:00'))->findApplicable($catalog, 'SPORT10', 0));
        $this->assertNotNull($this->service(CartHarness::clock('2026-06-15 23:59:59'))->findApplicable($catalog, 'SPORT10', 0));

        $before = $this->expectCart(function () use ($catalog): void {
            $this->service(CartHarness::clock('2026-06-14 23:59:59'))->findApplicable($catalog, 'SPORT10', 0);
        });
        $after = $this->expectCart(function () use ($catalog): void {
            $this->service(CartHarness::clock('2026-06-16 00:00:00'))->findApplicable($catalog, 'SPORT10', 0);
        });

        $this->assertSame('Промокод ещё не действует', $before->getMessage());
        $this->assertSame('Срок действия промокода истёк', $after->getMessage());
    }

    public function testUtcMomentIsJudgedByMoscowDay(): void
    {
        $catalog = $this->catalog($this->promo(startsAt: '2026-06-15', endsAt: '2026-06-15'));

        $this->assertNotNull(
            $this->service(CartHarness::clockUtc('2026-06-14 21:00:00'))->findApplicable($catalog, 'SPORT10', 0),
        );

        $expired = $this->expectCart(function () use ($catalog): void {
            $this->service(CartHarness::clockUtc('2026-06-15 21:00:00'))->findApplicable($catalog, 'SPORT10', 0);
        });
        $this->assertSame('Срок действия промокода истёк', $expired->getMessage());
    }

    public function testMinimumAmountUsesEligibleSum(): void
    {
        $catalog = $this->catalog($this->promo(minAmount: 1000));

        $below = $this->expectCart(function () use ($catalog): void {
            $this->service()->findApplicable($catalog, 'SPORT10', 999);
        });
        $this->assertSame(ErrorCode::PROMO_MIN_AMOUNT, $below->errorCode);
        $this->assertSame(422, $below->statusCode);
        $this->assertSame(1000, $below->details['min_amount']);
        $this->assertSame(999, $below->details['current_amount']);
        $this->assertSame('SPORT10', $below->details['code']);

        $exact = $this->service()->findApplicable($catalog, 'SPORT10', 1000);
        $this->assertNotNull($exact);
        $this->assertSame('SPORT10', $exact->code);
    }

    public function testMissingMinimumDoesNotRestrictAmount(): void
    {
        $promo = $this->service()->findApplicable($this->catalog($this->promo()), 'SPORT10', 0);

        $this->assertNotNull($promo);
    }

    private function service(?ClockInterface $clock = null): PromoCodeService
    {
        return new PromoCodeService($clock ?? CartHarness::clock('2026-06-15 12:00:00'));
    }

    private function catalog(?PromoCode $promo = null): Catalog
    {
        return CatalogFactory::make(promoCodes: [$promo ?? $this->promo()]);
    }

    private function promo(
        string $startsAt = '2026-01-01',
        string $endsAt = '2026-12-31',
        ?int $minAmount = null,
        bool $active = true,
    ): PromoCode {
        return new PromoCode('SPORT10', 10, $startsAt, $endsAt, $minAmount, $active);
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
