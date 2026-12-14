<?php

declare(strict_types=1);

/**
 * Inicialização da aplicação: autoload, variáveis de ambiente, fuso horário
 * e tratamento global de erros.
 */

spl_autoload_register(static function (string $class): void {
    $prefix = 'FitVale\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use FitVale\Core\Env;
use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;

// .env só existe em desenvolvimento local; no Render as variáveis vêm do painel.
Env::load(dirname(__DIR__) . '/.env');

date_default_timezone_set(Env::get('APP_TIMEZONE', 'America/Sao_Paulo'));

$debug = Env::bool('APP_DEBUG', false);
ini_set('display_errors', '0');
error_reporting(E_ALL);

set_exception_handler(static function (Throwable $e) use ($debug): void {
    if ($e instanceof HttpException) {
        Response::json(
            ['success' => false, 'message' => $e->getMessage()] + ($e->errors() ? ['errors' => $e->errors()] : []),
            $e->status()
        )->send();
        return;
    }

    // Erros inesperados vão para o log (aparece na aba "Logs" do Render).
    error_log(sprintf('[FitVale] %s: %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));

    Response::json(
        ['success' => false, 'message' => $debug ? $e->getMessage() : 'Erro interno do servidor.'],
        500
    )->send();
});

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

Request::capture();
