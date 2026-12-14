<?php

declare(strict_types=1);

namespace FitVale\Core;

use RuntimeException;

/** Erro "esperado" da API: vira uma resposta JSON com o status HTTP informado. */
final class HttpException extends RuntimeException
{
    /** @param array<string,string> $errors erros por campo (validação) */
    public function __construct(private int $status, string $message, private array $errors = [])
    {
        parent::__construct($message);
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<string,string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public static function badRequest(string $m = 'Requisição inválida.'): self { return new self(400, $m); }
    public static function unauthorized(string $m = 'Não autenticado.'): self { return new self(401, $m); }
    public static function forbidden(string $m = 'Você não tem permissão para isso.'): self { return new self(403, $m); }
    public static function notFound(string $m = 'Recurso não encontrado.'): self { return new self(404, $m); }
}
