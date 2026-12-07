<?php

declare(strict_types=1);

namespace tests\functional;

use app\controllers\CartController;
use app\repositories\CatalogRepository;
use app\services\ClockInterface;
use app\services\FrozenClock;
use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Yii;
use yii\web\Application;

final class CartApiTest extends TestCase
{
    private static Application $app;

    public static function setUpBeforeClass(): void
    {
        $_SERVER['SCRIPT_FILENAME'] = dirname(__DIR__, 2) . '/public/index.php';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SERVER['PHP_SELF'] = '/index.php';
        $_SERVER['REQUEST_URI'] = '/api/v1/cart/calculate';
        $_SERVER['SERVER_NAME'] = 'localhost';
        $_SERVER['SERVER_PORT'] = '8080';
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTPS'] = 'off';

        $config = require dirname(__DIR__, 2) . '/config/web.php';
        self::$app = new Application($config);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->freeze('2026-12-04 12:00:00');
        Yii::$container->set(CatalogRepository::class, static function ($container, $params, $config): CatalogRepository {
            unset($container, $params, $config);

            return new CatalogRepository(Yii::$app->params['catalogPath']);
        });
    }

    public function testRouteIsRegistered(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        Yii::$app->request->setPathInfo('api/v1/cart/calculate');
        $parsed = Yii::$app->urlManager->parseRequest(Yii::$app->request);

        $this->assertIsArray($parsed);
        $this->assertSame('cart/calculate', $parsed[0]);
    }

    public function testInvalidJson(): void
    {
        $response = $this->postRaw('{');

        $this->assertSame(400, $response['status']);
        $this->assertSame('INVALID_JSON', $response['body']['error']['code']);
        $this->assertSame('Некорректный JSON', $response['body']['error']['message']);
        $this->assertEquals(new \stdClass(), $response['body']['error']['details']);
    }

    public function testEmptyCart(): void
    {
        $response = $this->post([
            'customer' => ['registered' => false],
            'items' => [],
        ]);

        $this->assertSame(400, $response['status']);
        $this->assertSame('EMPTY_CART', $response['body']['error']['code']);
    }

    public function testDuplicateQuantityAndDeliveryErrors(): void
    {
        $duplicate = $this->post([
            'customer' => ['registered' => false],
            'items' => [
                ['product_id' => 1, 'quantity' => 1],
                ['product_id' => 1, 'quantity' => 1],
            ],
        ]);
        $this->assertSame(400, $duplicate['status']);
        $this->assertSame('DUPLICATE_PRODUCT', $duplicate['body']['error']['code']);

        $quantity = $this->post([
            'customer' => ['registered' => false],
            'items' => [['product_id' => 1, 'quantity' => 101]],
        ]);
        $this->assertSame(400, $quantity['status']);
        $this->assertSame('INVALID_QUANTITY', $quantity['body']['error']['code']);

        $delivery = $this->post([
            'customer' => ['registered' => false],
            'items' => [['product_id' => 1, 'quantity' => 1]],
            'delivery' => 'pickup',
        ]);
        $this->assertSame(400, $delivery['status']);
        $this->assertSame('INVALID_DELIVERY', $delivery['body']['error']['code']);
    }

    public function testTooManyItems(): void
    {
        $items = [];
        for ($id = 1; $id <= 51; $id++) {
            $items[] = ['product_id' => $id, 'quantity' => 1];
        }
        $response = $this->post([
            'customer' => ['registered' => false],
            'items' => $items,
        ]);

        $this->assertSame(400, $response['status']);
        $this->assertSame('TOO_MANY_ITEMS', $response['body']['error']['code']);
    }

    public function testMissingAndInactiveProduct(): void
    {
        $missing = $this->post([
            'customer' => ['registered' => false],
            'items' => [['product_id' => 99, 'quantity' => 1]],
        ]);
        $this->assertSame(404, $missing['status']);
        $this->assertSame('PRODUCT_NOT_FOUND', $missing['body']['error']['code']);

        $inactive = $this->post([
            'customer' => ['registered' => false],
            'items' => [['product_id' => 7, 'quantity' => 1]],
        ]);
        $this->assertSame(422, $inactive['status']);
        $this->assertSame('PRODUCT_INACTIVE', $inactive['body']['error']['code']);
    }

    public function testPromoErrors(): void
    {
        $unknown = $this->post($this->payload(promo: 'NOPE'));
        $plain = $this->post($this->payload());
        $this->assertSame(200, $unknown['status']);
        $this->assertTrue($unknown['body']['success']);
        $this->assertSame($plain['body']['data']['summary'], $unknown['body']['data']['summary']);
        $this->assertSame($plain['body']['data']['items'], $unknown['body']['data']['items']);
        $this->assertSame($plain['body']['data']['payments'], $unknown['body']['data']['payments']);
        $this->assertSame([
            'code' => 'NOPE',
            'applied' => false,
            'status' => 'PROMO_NOT_FOUND',
            'message' => 'Промокод не найден',
        ], $unknown['body']['data']['promo']);
        $this->assertNull($plain['body']['data']['promo']);

        $inactive = $this->post($this->payload(promo: 'DEAD20'));
        $this->assertSame('PROMO_INACTIVE', $inactive['body']['error']['code']);

        $future = $this->post($this->payload(promo: 'FUTURE30'));
        $this->assertSame('PROMO_EXPIRED', $future['body']['error']['code']);
        $this->assertSame('Промокод ещё не действует', $future['body']['error']['message']);

        $past = $this->post($this->payload(promo: 'PAST30'));
        $this->assertSame('Срок действия промокода истёк', $past['body']['error']['message']);

        $minimum = $this->post($this->payload(promo: 'BIG15'));
        $this->assertSame('PROMO_MIN_AMOUNT', $minimum['body']['error']['code']);
        $this->assertArrayHasKey('current_amount', $minimum['body']['error']['details']);
    }

    public function testSuccessfulCalculationThroughHttp(): void
    {
        $response = $this->post([
            'customer' => ['registered' => true],
            'items' => [
                ['product_id' => 1, 'quantity' => 2],
            ],
            'promo_code' => 'sPoRt10',
            'delivery' => 'standard',
        ]);

        $this->assertSame(200, $response['status']);
        $this->assertTrue($response['body']['success']);
        $data = $response['body']['data'];
        $this->assertSame(5968, $data['summary']['products_total']);
        $this->assertSame(5968, $data['summary']['grand_total']);
        $this->assertSame(0, $data['summary']['promo_discount']);
        $this->assertNull($data['promo']);
        $this->assertSame(0, $data['summary']['delivery']['final_price']);
        $this->assertSame('Шейкер', $data['summary']['gift']['name']);
        $this->assertSame(
            ['category', 'registered_customer'],
            array_column($data['items'][0]['discounts'], 'type'),
        );
        $this->assertSame(5968, $data['payments'][0]['amount']);
        $this->assertSame(
            $data['summary']['products_total'],
            array_sum(array_column($data['payments'], 'amount')),
        );
    }

    public function testOptionsPreflight(): void
    {
        Yii::$app->response->statusCode = 200;
        $controller = new CartController('cart', Yii::$app);
        $result = $controller->runAction('options');

        $this->assertSame('', $result);
        $this->assertSame(204, Yii::$app->response->statusCode);
    }

    private function freeze(string $moment): void
    {
        Yii::$container->set(
            ClockInterface::class,
            new FrozenClock(new DateTimeImmutable($moment, new DateTimeZone('Europe/Moscow'))),
        );
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{status: int, body: array<string, mixed>}
     */
    private function post(array $payload): array
    {
        return $this->postRaw(json_encode($payload, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return array{status: int, body: array<string, mixed>}
     */
    private function postRaw(string $raw): array
    {
        Yii::$app->request->setRawBody($raw);
        Yii::$app->response->statusCode = 200;
        Yii::$app->response->data = null;
        $controller = new CartController('cart', Yii::$app);
        $body = $controller->runAction('calculate');
        $this->assertIsArray($body);

        return [
            'status' => Yii::$app->response->statusCode,
            'body' => $body,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(?string $promo = null): array
    {
        return [
            'customer' => ['registered' => false],
            'items' => [['product_id' => 3, 'quantity' => 1]],
            'promo_code' => $promo,
        ];
    }
}
