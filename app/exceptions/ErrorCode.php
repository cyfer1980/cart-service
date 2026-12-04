<?php

declare(strict_types=1);

namespace app\exceptions;

final class ErrorCode
{
    public const INVALID_JSON = 'INVALID_JSON';
    public const EMPTY_CART = 'EMPTY_CART';
    public const DUPLICATE_PRODUCT = 'DUPLICATE_PRODUCT';
    public const INVALID_QUANTITY = 'INVALID_QUANTITY';
    public const TOO_MANY_ITEMS = 'TOO_MANY_ITEMS';
    public const INVALID_DELIVERY = 'INVALID_DELIVERY';
    public const PRODUCT_NOT_FOUND = 'PRODUCT_NOT_FOUND';
    public const PRODUCT_INACTIVE = 'PRODUCT_INACTIVE';
    public const PROMO_NOT_FOUND = 'PROMO_NOT_FOUND';
    public const PROMO_INACTIVE = 'PROMO_INACTIVE';
    public const PROMO_EXPIRED = 'PROMO_EXPIRED';
    public const PROMO_MIN_AMOUNT = 'PROMO_MIN_AMOUNT';
    public const INTERNAL_ERROR = 'INTERNAL_ERROR';

    private function __construct()
    {
    }
}
