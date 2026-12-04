<?php

declare(strict_types=1);

use yii\web\Application;

defined('YII_DEBUG') or define('YII_DEBUG', false);
defined('YII_ENV') or define('YII_ENV', 'prod');

require __DIR__ . '/../vendor/autoload.php';
require __DIR__ . '/../vendor/yiisoft/yii2/Yii.php';

ini_set('display_errors', '0');
date_default_timezone_set('Europe/Moscow');

$config = require __DIR__ . '/../config/web.php';

(new Application($config))->run();
