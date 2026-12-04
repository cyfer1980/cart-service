<?php

declare(strict_types=1);

namespace app\services;

use app\dto\Catalog;
use app\dto\GiftOffer;

final class GiftCalculator
{
    public function choose(Catalog $catalog, int $productsTotal): ?GiftOffer
    {
        $best = null;
        foreach ($catalog->gifts() as $gift) {
            if ($productsTotal < $gift->threshold) {
                continue;
            }
            if (
                $best === null
                || $gift->threshold > $best->threshold
                || ($gift->threshold === $best->threshold && $gift->id < $best->id)
            ) {
                $best = $gift;
            }
        }

        return $best;
    }
}
