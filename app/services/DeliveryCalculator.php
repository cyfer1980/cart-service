<?php

declare(strict_types=1);

namespace app\services;

use app\dto\Catalog;
use app\dto\DeliveryQuote;
use app\exceptions\CartException;
use app\exceptions\ErrorCode;

final class DeliveryCalculator
{
    public function calculate(Catalog $catalog, string $type, int $productsTotal): DeliveryQuote
    {
        $method = $catalog->deliveryMethod($type);
        if ($method === null) {
            throw new CartException(
                ErrorCode::INVALID_DELIVERY,
                'Неизвестный тип доставки',
                400,
                ['delivery' => $type],
            );
        }

        $free = false;
        if ($type === 'standard' && $method->freeFrom !== null && $productsTotal >= $method->freeFrom) {
            $free = true;
        }

        return new DeliveryQuote(
            $method->code,
            $method->price,
            $free ? 0 : $method->price,
            $free,
        );
    }
}
