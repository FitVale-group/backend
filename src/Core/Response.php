<?php

declare(strict_types=1);

namespace FitVale\Core;

final class Response
{
    /** @param array<string,string> $headers */
    private function __construct(
        private int $status,
        private string $body,
        private string $contentType,
        private array $headers = []
    ) {
    }

    /** Resposta de sucesso no formato { success: true, data: ... } */
    public static function ok(mixed $data = null, int $status = 200): self
    {
        return self::json(['success' => true, 'data' => $data], $status);
    }

    public static function json(array $payload, int $status = 200): self
    {
        $body = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        return new self($status, $body === false ? '{}' : $body, 'application/json; charset=utf-8');
    }

    /** @param array<string,string> $headers */
    public static function raw(string $body, string $contentType, array $headers = [], int $status = 200): self
    {
        return new self($status, $body, $contentType, $headers);
    }

    public static function empty(int $status = 204): self
    {
        return new self($status, '', 'text/plain');
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            header('Content-Type: ' . $this->contentType);
            // CORS liberado: o app mobile não precisa, mas facilita testes no navegador/Expo Web.
            header('Access-Control-Allow-Origin: *');
            header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
            header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
            header('X-Content-Type-Options: nosniff');
            foreach ($this->headers as $name => $value) {
                header("$name: $value");
            }
        }
        echo $this->body;
    }
}
