<?php

declare(strict_types=1);

namespace FitVale\Services;

use FitVale\Core\Request;

/** Monta URLs absolutas (o app nunca precisa saber o endereço do servidor para imagens). */
final class Url
{
    public const DEFAULT_PROFILE = 'img/perfilPadrao.png';

    public static function absolute(string $path): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        return Request::current()->baseUrl() . '/' . ltrim($path, '/');
    }

    public static function profileImage(?string $path): string
    {
        // Foto enviada pelo app fica no banco e é gravada como "upload:ID"
        if ($path !== null && str_starts_with($path, 'upload:')) {
            return (string) self::uploadedImage((int) substr($path, 7));
        }
        return self::absolute($path !== null && $path !== '' ? $path : self::DEFAULT_PROFILE);
    }

    /** Foto do exercício (ou null: o app mostra o ícone do grupo muscular). */
    public static function exerciseImage(?string $path): ?string
    {
        return $path !== null && $path !== '' ? self::absolute($path) : null;
    }

    public static function uploadedImage(?int $id): ?string
    {
        return $id ? self::absolute('api/imagens/' . $id) : null;
    }
}
