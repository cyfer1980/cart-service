<?php

declare(strict_types=1);

namespace app\controllers;

use app\exceptions\CartException;
use app\exceptions\ErrorCode;
use app\services\CartCalculationService;
use app\validators\CartRequestValidator;
use Yii;
use yii\web\Controller;
use yii\web\Response;

final class CartController extends Controller
{
    public $enableCsrfValidation = false;

    public function beforeAction($action)
    {
        $headers = Yii::$app->response->headers;
        $headers->set('Access-Control-Allow-Origin', '*');
        $headers->set('Access-Control-Allow-Methods', 'POST, OPTIONS');
        $headers->set('Access-Control-Allow-Headers', 'Content-Type, Accept');

        return parent::beforeAction($action);
    }

    /**
     * @return array<string, mixed>|string
     */
    public function actionOptions()
    {
        Yii::$app->response->format = Response::FORMAT_RAW;
        Yii::$app->response->statusCode = 204;

        return '';
    }

    /**
     * @return array<string, mixed>
     */
    public function actionCalculate(): array
    {
        Yii::$app->response->format = Response::FORMAT_JSON;

        try {
            $payload = $this->decodeBody();
            $input = (new CartRequestValidator())->validate($payload);
            $cart = Yii::$container->get(CartCalculationService::class)->calculate($input);
            Yii::$app->response->statusCode = 200;

            return [
                'success' => true,
                'data' => $cart->toArray(),
            ];
        } catch (CartException $exception) {
            return $this->failure($exception);
        } catch (\Throwable $exception) {
            Yii::error($exception, __METHOD__);

            return $this->failure(new CartException(
                ErrorCode::INTERNAL_ERROR,
                'Внутренняя ошибка сервера',
                500,
            ));
        }
    }

    private function decodeBody(): mixed
    {
        $raw = Yii::$app->request->getRawBody();
        if (!is_string($raw) || trim($raw) === '') {
            throw new CartException(ErrorCode::INVALID_JSON, 'Некорректный JSON', 400);
        }

        try {
            return json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new CartException(ErrorCode::INVALID_JSON, 'Некорректный JSON', 400);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function failure(CartException $exception): array
    {
        Yii::$app->response->statusCode = $exception->statusCode;

        return [
            'success' => false,
            'error' => [
                'code' => $exception->errorCode,
                'message' => $exception->getMessage(),
                'details' => $exception->details === [] ? new \stdClass() : $exception->details,
            ],
        ];
    }
}
