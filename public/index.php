<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use FitVale\Core\Request;
use FitVale\Core\Router;

$router = new Router();
(require dirname(__DIR__) . '/routes/api.php')($router);
$router->dispatch(Request::current());
