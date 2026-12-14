<?php

declare(strict_types=1);

namespace FitVale\Core;

/** Validação simples de campos; acumula erros e lança 422 em `throwIfFailed()`. */
final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];

    public function string(mixed $value, string $field, string $label, int $max = 255, bool $required = true): string
    {
        $text = is_scalar($value) ? trim((string) $value) : '';
        if ($text === '') {
            if ($required) {
                $this->errors[$field] = "$label é obrigatório.";
            }
            return '';
        }
        if (mb_strlen($text) > $max) {
            $this->errors[$field] = "$label deve ter no máximo $max caracteres.";
        }
        return $text;
    }

    public function int(mixed $value, string $field, string $label, int $min, int $max): int
    {
        if (is_string($value)) {
            $value = trim($value);
        }
        if (!is_numeric($value) || (string) (int) $value !== (string) $value && (float) $value != (int) $value) {
            $this->errors[$field] = "$label deve ser um número inteiro.";
            return 0;
        }
        $number = (int) $value;
        if ($number < $min || $number > $max) {
            $this->errors[$field] = "$label deve estar entre $min e $max.";
        }
        return $number;
    }

    public function decimal(mixed $value, string $field, string $label, float $min, float $max): float
    {
        $value = is_string($value) ? str_replace(',', '.', trim($value)) : $value;
        if (!is_numeric($value)) {
            $this->errors[$field] = "$label deve ser um número.";
            return 0.0;
        }
        $number = (float) $value;
        if ($number < $min || $number > $max) {
            $this->errors[$field] = "$label deve estar entre $min e $max.";
        }
        return round($number, 2);
    }

    public function fail(string $field, string $message): void
    {
        $this->errors[$field] = $message;
    }

    public function failed(): bool
    {
        return $this->errors !== [];
    }

    public function throwIfFailed(): void
    {
        if ($this->errors !== []) {
            throw new HttpException(422, 'Dados inválidos: ' . reset($this->errors), $this->errors);
        }
    }
}
