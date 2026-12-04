<?php

declare(strict_types=1);

namespace tests\unit;

use app\exceptions\CartException;
use app\exceptions\ErrorCode;
use app\validators\CartRequestValidator;
use PHPUnit\Framework\TestCase;

final class CartRequestValidatorTest extends TestCase
{
    private CartRequestValidator $validator;

    protected function setUp(): void
    {
        $this->validator = new CartRequestValidator();
    }

    public function testAcceptsMinimalCartAndDefaultsDelivery(): void
    {
        $input = $this->validator->validate([
            'customer' => ['registered' => false],
            'items' => [['product_id' => 1, 'quantity' => 1]],
        ]);

        $this->assertFalse($input->registered);
        $this->assertNull($input->promoCode);
        $this->assertSame('standard', $input->delivery);
        $this->assertCount(1, $input->items);
    }

    public function testNullDeliveryAndBlankPromoAreEmpty(): void
    {
        $input = $this->validator->validate([
            'customer' => ['registered' => true],
            'items' => [['product_id' => 2, 'quantity' => 100]],
            'promo_code' => '   ',
            'delivery' => null,
        ]);

        $this->assertTrue($input->registered);
        $this->assertNull($input->promoCode);
        $this->assertSame('standard', $input->delivery);
        $this->assertSame(100, $input->items[0]->quantity);
    }

    public function testTrimsPromoCode(): void
    {
        $input = $this->validator->validate([
            'customer' => ['registered' => false],
            'items' => [['product_id' => 1, 'quantity' => 1]],
            'promo_code' => '  sport10  ',
        ]);

        $this->assertSame('sport10', $input->promoCode);
    }

    public function testEmptyCart(): void
    {
        $this->assertError(ErrorCode::EMPTY_CART, 400, function (): void {
            $this->validator->validate([
                'customer' => ['registered' => false],
                'items' => [],
            ]);
        });
    }

    public function testMissingItemsIsEmptyCart(): void
    {
        $this->assertError(ErrorCode::EMPTY_CART, 400, function (): void {
            $this->validator->validate(['customer' => ['registered' => true]]);
        });
    }

    public function testDuplicateProduct(): void
    {
        $error = $this->assertError(ErrorCode::DUPLICATE_PRODUCT, 400, function (): void {
            $this->validator->validate([
                'customer' => ['registered' => false],
                'items' => [
                    ['product_id' => 3, 'quantity' => 1],
                    ['product_id' => 3, 'quantity' => 2],
                ],
            ]);
        });
        $this->assertSame(3, $error->details['product_id']);
    }

    public function testQuantityOutOfRange(): void
    {
        foreach ([0, -1, 101] as $quantity) {
            $error = $this->assertError(ErrorCode::INVALID_QUANTITY, 400, function () use ($quantity): void {
                $this->validator->validate([
                    'customer' => ['registered' => false],
                    'items' => [['product_id' => 1, 'quantity' => $quantity]],
                ]);
            });
            $this->assertSame(1, $error->details['product_id']);
        }
    }

    public function testFractionalQuantity(): void
    {
        $this->assertError(ErrorCode::INVALID_QUANTITY, 400, function (): void {
            $this->validator->validate([
                'customer' => ['registered' => false],
                'items' => [['product_id' => 1, 'quantity' => 1.5]],
            ]);
        });
    }

    public function testTooManyItemsBeforePerItemChecks(): void
    {
        $items = [];
        for ($id = 1; $id <= 51; $id++) {
            $items[] = ['product_id' => $id, 'quantity' => 0];
        }

        $error = $this->assertError(ErrorCode::TOO_MANY_ITEMS, 400, function () use ($items): void {
            $this->validator->validate([
                'customer' => ['registered' => false],
                'items' => $items,
            ]);
        });
        $this->assertSame(51, $error->details['count']);
    }

    public function testUnknownDelivery(): void
    {
        $this->assertError(ErrorCode::INVALID_DELIVERY, 400, function (): void {
            $this->validator->validate([
                'customer' => ['registered' => false],
                'items' => [['product_id' => 1, 'quantity' => 1]],
                'delivery' => 'STANDARD',
            ]);
        });
    }

    public function testBrokenShape(): void
    {
        $this->assertError(ErrorCode::INVALID_JSON, 400, function (): void {
            $this->validator->validate(['items' => [['product_id' => 1, 'quantity' => 1]]]);
        });
    }

    private function assertError(string $code, int $status, callable $action): CartException
    {
        try {
            $action();
        } catch (CartException $exception) {
            $this->assertSame($code, $exception->errorCode);
            $this->assertSame($status, $exception->statusCode);

            return $exception;
        }

        $this->fail('Ожидалось исключение ' . $code);
    }
}
