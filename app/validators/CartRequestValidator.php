<?php

declare(strict_types=1);

namespace app\validators;

use app\dto\CartInput;
use app\dto\CartLineInput;
use app\exceptions\CartException;
use app\exceptions\ErrorCode;

final class CartRequestValidator
{
    private const MAX_ITEMS = 50;
    private const MIN_QUANTITY = 1;
    private const MAX_QUANTITY = 100;

    public function validate(mixed $data): CartInput
    {
        if (!is_array($data) || array_is_list($data)) {
            throw new CartException(
                ErrorCode::INVALID_JSON,
                'Некорректная структура запроса',
                400,
            );
        }

        if (!isset($data['customer']) || !is_array($data['customer']) || array_is_list($data['customer'])) {
            throw new CartException(
                ErrorCode::INVALID_JSON,
                'Некорректная структура запроса',
                400,
            );
        }
        if (!array_key_exists('registered', $data['customer']) || !is_bool($data['customer']['registered'])) {
            throw new CartException(
                ErrorCode::INVALID_JSON,
                'Некорректная структура запроса',
                400,
            );
        }

        if (!array_key_exists('items', $data) || $data['items'] === null || $data['items'] === []) {
            throw new CartException(ErrorCode::EMPTY_CART, 'Корзина пустая', 400);
        }
        if (!is_array($data['items']) || !array_is_list($data['items'])) {
            throw new CartException(
                ErrorCode::INVALID_JSON,
                'Некорректная структура запроса',
                400,
            );
        }
        if (count($data['items']) > self::MAX_ITEMS) {
            throw new CartException(
                ErrorCode::TOO_MANY_ITEMS,
                'Слишком много позиций в корзине',
                400,
                ['max' => self::MAX_ITEMS, 'count' => count($data['items'])],
            );
        }

        /** @var list<CartLineInput> $items */
        $items = [];
        $seen = [];
        foreach ($data['items'] as $item) {
            if (!is_array($item) || array_is_list($item)) {
                throw new CartException(
                    ErrorCode::INVALID_JSON,
                    'Некорректная структура запроса',
                    400,
                );
            }
            if (!array_key_exists('product_id', $item) || !is_int($item['product_id'])) {
                throw new CartException(
                    ErrorCode::INVALID_JSON,
                    'Некорректная структура запроса',
                    400,
                );
            }
            $productId = $item['product_id'];
            if (!array_key_exists('quantity', $item)) {
                throw new CartException(
                    ErrorCode::INVALID_JSON,
                    'Некорректная структура запроса',
                    400,
                );
            }
            if (!is_int($item['quantity']) || $item['quantity'] < self::MIN_QUANTITY || $item['quantity'] > self::MAX_QUANTITY) {
                throw new CartException(
                    ErrorCode::INVALID_QUANTITY,
                    'Количество товара должно быть от 1 до 100',
                    400,
                    ['product_id' => $productId],
                );
            }
            if (isset($seen[$productId])) {
                throw new CartException(
                    ErrorCode::DUPLICATE_PRODUCT,
                    'Товар повторяется в корзине',
                    400,
                    ['product_id' => $productId],
                );
            }
            $seen[$productId] = true;
            $items[] = new CartLineInput($productId, $item['quantity']);
        }

        $delivery = 'standard';
        if (array_key_exists('delivery', $data) && $data['delivery'] !== null) {
            if (!is_string($data['delivery']) || !in_array($data['delivery'], ['standard', 'express'], true)) {
                throw new CartException(
                    ErrorCode::INVALID_DELIVERY,
                    'Неизвестный тип доставки',
                    400,
                );
            }
            $delivery = $data['delivery'];
        }

        $promoCode = null;
        if (array_key_exists('promo_code', $data) && $data['promo_code'] !== null) {
            if (!is_string($data['promo_code'])) {
                throw new CartException(
                    ErrorCode::INVALID_JSON,
                    'Некорректная структура запроса',
                    400,
                );
            }
            $trimmed = trim($data['promo_code']);
            if ($trimmed !== '') {
                $promoCode = $trimmed;
            }
        }

        return new CartInput($data['customer']['registered'], $items, $promoCode, $delivery);
    }
}
