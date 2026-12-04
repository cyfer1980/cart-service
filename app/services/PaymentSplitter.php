<?php

declare(strict_types=1);

namespace app\services;

use InvalidArgumentException;

/**
 * Распределение целой суммы методом наибольших остатков (Гамильтон).
 *
 * При равном остатке рубль получает участник с меньшим идентификатором.
 * Веса не положительные в распределении не участвуют.
 *
 * @phpstan-type WeightMap array<int, int>
 */
final class PaymentSplitter
{
    /**
     * @param array<int, int> $weights
     * @return array<int, int> идентификатор => сумма, включая нули, ключи по возрастанию
     */
    public function split(int $amount, array $weights): array
    {
        if ($amount < 0) {
            throw new InvalidArgumentException('Сумма распределения не может быть отрицательной.');
        }

        $positive = [];
        foreach ($weights as $id => $weight) {
            if (!is_int($id)) {
                throw new InvalidArgumentException('Идентификатор участника должен быть целым.');
            }
            if ($weight < 0) {
                throw new InvalidArgumentException('Вес не может быть отрицательным.');
            }
            if ($weight > 0) {
                $positive[$id] = $weight;
            }
        }

        if ($positive === []) {
            return [];
        }

        $totalWeight = array_sum($positive);
        $bases = [];
        $remainders = [];
        $allocated = 0;

        foreach ($positive as $id => $weight) {
            $numerator = $amount * $weight;
            $base = intdiv($numerator, $totalWeight);
            $bases[$id] = $base;
            $remainders[$id] = $numerator % $totalWeight;
            $allocated += $base;
        }

        $leftover = $amount - $allocated;
        $order = array_keys($positive);
        usort(
            $order,
            static function (int $left, int $right) use ($remainders): int {
                if ($remainders[$left] === $remainders[$right]) {
                    return $left <=> $right;
                }

                return $remainders[$right] <=> $remainders[$left];
            },
        );

        if ($leftover > count($order)) {
            throw new InvalidArgumentException('Не удалось распределить остаток.');
        }

        for ($index = 0; $index < $leftover; $index++) {
            $bases[$order[$index]]++;
        }

        ksort($bases);

        return $bases;
    }
}
