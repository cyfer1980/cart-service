<?php

declare(strict_types=1);

$root = dirname(__DIR__);

return [
    'id' => 'cart-service',
    'basePath' => $root . '/app',
    'runtimePath' => $root . '/runtime',
    'vendorPath' => $root . '/vendor',
    'controllerNamespace' => 'app\controllers',
    'language' => 'ru-RU',
    'params' => [
        'catalogPath' => $root . '/data/catalog.json',
    ],
    'container' => [
        'definitions' => [
            app\services\ClockInterface::class => app\services\SystemClock::class,
            app\repositories\CatalogRepository::class => static function ($container, $params, $config): app\repositories\CatalogRepository {
                unset($container, $params, $config);

                return new app\repositories\CatalogRepository(Yii::$app->params['catalogPath']);
            },
        ],
    ],
    'components' => [
        'request' => [
            'cookieValidationKey' => 'cart-service-demo-key',
            'enableCsrfValidation' => false,
            'parsers' => [
                'application/json' => yii\web\JsonParser::class,
            ],
        ],
        'response' => [
            'format' => yii\web\Response::FORMAT_JSON,
            'charset' => 'UTF-8',
        ],
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'enableStrictParsing' => true,
            'rules' => [
                'POST api/v1/cart/calculate' => 'cart/calculate',
                'OPTIONS api/v1/cart/calculate' => 'cart/options',
            ],
        ],
        'errorHandler' => [
            'class' => app\components\JsonErrorHandler::class,
        ],
        'log' => [
            'flushInterval' => 1,
            'targets' => [
                [
                    'class' => yii\log\FileTarget::class,
                    'levels' => ['error', 'warning'],
                    'logFile' => $root . '/runtime/app.log',
                    'exportInterval' => 1,
                ],
            ],
        ],
    ],
];
