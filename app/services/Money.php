<?php

declare(strict_types=1);

namespace app\services;

use InvalidArgumentException;

/**
 * Денежная арифметика только в целых рублях.
 *
 * Процентная скидка уменьшает стоимость позиции, после чего результат
 * округляется до рубля по правилу half-up (0,5 вверх). Сумма скидки —
 * разница между стоимостью до и после округления.
 */
final class Money
{
    public static function applyPercent(int $amount, int $percent): int
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('Сумма не может быть отрицательной.');
        }
        if ($percent < 0 || $percent > 100) {
            throw new InvalidArgumentException('Процент скидки должен быть от 0 до 100.');
        }
        if ($percent === 0 || $amount === 0) {
            return $amount;
        }
        if ($percent === 100) {
            return 0;
        }

        $numerator = $amount * (100 - $percent);

        return intdiv($numerator + 50, 100);
    }
}
