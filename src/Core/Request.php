<?php

declare(strict_types=1);

namespace FitVale\Core;

final class Request
{
    private static ?self $current = null;

    /** @var array<string,mixed>|null */
    private ?array $json = null;

    /** @var array{id:int,tipo:string}|null */
    public ?array $user = null;

    /** @param array<string,mixed> $server */
    private function __construct(
        private array $server,
        private array $query,
        private array $post,
        private array $files,
        private string $rawBody
    ) {
    }

    public static function capture(): self
    {
        return self::$current = new self(
            $_SERVER,
            $_GET,
            $_POST,
            $_FILES,
            (string) file_get_contents('php://input')
        );
    }

    public static function current(): self
    {
        return self::$current ?? self::capture();
    }

    public function method(): string
    {
        return strtoupper($this->server['REQUEST_METHOD'] ?? 'GET');
    }

    public function path(): string
    {
        $path = parse_url($this->server['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $path = '/' . trim($path, '/');
        return $path === '' ? '/' : $path;
    }

    public function header(string $name): ?string
    {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
        $value = $this->server[$key] ?? null;
        if ($value === null && strtolower($name) === 'authorization') {
            $value = $this->server['REDIRECT_HTTP_AUTHORIZATION'] ?? null;
        }
        return $value;
    }

    public function bearerToken(): ?string
    {
        $header = $this->header('Authorization');
        if ($header !== null && preg_match('/^Bearer\s+(.+)$/i', trim($header), $m)) {
            return $m[1];
        }
        return null;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** @return array<string,mixed> corpo JSON decodificado (ou array vazio) */
    private function json(): array
    {
        if ($this->json === null) {
            $this->json = [];
            if ($this->rawBody !== '') {
                $decoded = json_decode($this->rawBody, true);
                if (is_array($decoded)) {
                    $this->json = $decoded;
                } elseif (str_contains(strtolower($this->server['CONTENT_TYPE'] ?? ''), 'application/json')) {
                    throw HttpException::badRequest('JSON inválido no corpo da requisição.');
                }
            }
        }
        return $this->json;
    }

    /** Lê um campo do corpo (JSON, form-urlencoded ou multipart). */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->json()[$key] ?? $this->post[$key] ?? $default;
    }

    /** @return array<string,mixed> */
    public function all(): array
    {
        return $this->json() + $this->post;
    }

    /** @return array<string,mixed>|null */
    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $file;
    }

    /** URL base do servidor (APP_URL, se definida; senão deduzida da requisição). */
    public function baseUrl(): string
    {
        $configured = Env::get('APP_URL');
        if ($configured !== null) {
            return rtrim($configured, '/');
        }
        $proto = $this->header('X-Forwarded-Proto');
        if ($proto === null) {
            $https = $this->server['HTTPS'] ?? '';
            $proto = ($https !== '' && $https !== 'off') ? 'https' : 'http';
        }
        $proto = trim(explode(',', $proto)[0]);
        $host = $this->header('X-Forwarded-Host') ?? $this->server['HTTP_HOST'] ?? 'localhost';
        return $proto . '://' . trim(explode(',', $host)[0]);
    }
}
