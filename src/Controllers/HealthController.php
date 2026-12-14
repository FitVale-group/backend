<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\Database;
use FitVale\Core\Request;
use FitVale\Core\Response;

final class HealthController
{
    /** @param array<string,string> $params */
    public function index(Request $request, array $params): Response
    {
        return Response::json(['name' => 'FitVale API', 'status' => 'online']);
    }

    /** Usado pelo Render (health check) e para "acordar" o servidor free. */
    public function health(Request $request, array $params): Response
    {
        Database::pdo()->query('SELECT 1');
        return Response::json(['status' => 'ok', 'database' => 'ok', 'time' => date('c')]);
    }
}
