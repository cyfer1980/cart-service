<?php

declare(strict_types=1);

namespace app\components;

use app\exceptions\ErrorCode;
use Yii;
use yii\web\ErrorHandler;
use yii\web\HttpException;
use yii\web\Response;

final class JsonErrorHandler extends ErrorHandler
{
    /**
     * @param \Throwable $exception
     */
    protected function renderException($exception)
    {
        if (Yii::$app->has('response')) {
            $response = Yii::$app->getResponse();
            $response->isSent = false;
            $response->stream = null;
            $response->data = null;
            $response->content = null;
        } else {
            $response = new Response();
        }

        $status = 500;
        $code = ErrorCode::INTERNAL_ERROR;
        $message = 'Внутренняя ошибка сервера';

        if ($exception instanceof HttpException) {
            $status = $exception->statusCode;
            if ($status === 404) {
                $code = 'NOT_FOUND';
                $message = 'Ресурс не найден';
            } elseif ($status === 405) {
                $code = 'METHOD_NOT_ALLOWED';
                $message = 'Метод не поддерживается';
            }
        }

        Yii::error($exception, __METHOD__);

        $response->format = Response::FORMAT_JSON;
        $response->statusCode = $status;
        $response->data = [
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
                'details' => new \stdClass(),
            ],
        ];
        $response->send();
    }
}
