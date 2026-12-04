<?php

declare(strict_types=1);

namespace app\services;

use app\dto\Catalog;
use app\dto\PromoCode;
use app\exceptions\CartException;
use app\exceptions\ErrorCode;

final class PromoCodeService
{
    public function __construct(private readonly ClockInterface $clock)
    {
    }

    /**
     * @param int $eligibleAmount сумма товаров после акций и скидки покупателя, до промокода
     */
    public function requireValid(Catalog $catalog, string $code, int $eligibleAmount): PromoCode
    {
        $normalized = PromoCode::normalize($code);
        $promo = $catalog->promoCode($normalized);
        if ($promo === null) {
            throw new CartException(
                ErrorCode::PROMO_NOT_FOUND,
                'Промокод не найден',
                422,
                ['code' => trim($code)],
            );
        }

        if (!$promo->isActive) {
            throw new CartException(
                ErrorCode::PROMO_INACTIVE,
                'Промокод неактивен',
                422,
                ['code' => $promo->code],
            );
        }

        $today = MoscowTime::day($this->clock->now());
        if ($today < $promo->startsAt) {
            throw new CartException(
                ErrorCode::PROMO_EXPIRED,
                'Промокод ещё не действует',
                422,
                [
                    'code' => $promo->code,
                    'starts_at' => $promo->startsAt,
                    'ends_at' => $promo->endsAt,
                ],
            );
        }
        if ($today > $promo->endsAt) {
            throw new CartException(
                ErrorCode::PROMO_EXPIRED,
                'Срок действия промокода истёк',
                422,
                [
                    'code' => $promo->code,
                    'starts_at' => $promo->startsAt,
                    'ends_at' => $promo->endsAt,
                ],
            );
        }

        if ($promo->minAmount !== null && $eligibleAmount < $promo->minAmount) {
            throw new CartException(
                ErrorCode::PROMO_MIN_AMOUNT,
                'Не достигнута минимальная сумма заказа',
                422,
                [
                    'code' => $promo->code,
                    'min_amount' => $promo->minAmount,
                    'current_amount' => $eligibleAmount,
                ],
            );
        }

        return $promo;
    }
}
