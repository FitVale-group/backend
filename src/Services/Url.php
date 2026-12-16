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

    /** Pasta das fotos de exercícios (veja public/img/exercicios/LEIA-ME.txt). */
    public const EXERCISE_DIR = 'img/exercicios';

    /** "Supino Reto com Barra" -> "supino-reto-com-barra" (nome do arquivo da foto). */
    public static function slug(string $nome): string
    {
        $s = function_exists('iconv') ? (string) @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome) : $nome;
        if ($s === '' || str_contains($s, '?')) {
            $s = strtr($nome, ['á' => 'a', 'à' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'õ' => 'o', 'ô' => 'o', 'ú' => 'u', 'ç' => 'c',
                'Á' => 'A', 'À' => 'A', 'Ã' => 'A', 'Â' => 'A', 'É' => 'E', 'Ê' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Õ' => 'O', 'Ô' => 'O', 'Ú' => 'U', 'Ç' => 'C']);
        }
        $s = strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $s) ?? '');
        return trim($s, '-');
    }

    /**
     * Foto do exercício, ou null (o app mostra o ícone do grupo muscular).
     * 1) caminho gravado no banco; 2) arquivo public/img/exercicios/{nome-do-exercicio}.png|jpg|jpeg|webp|gif
     */
    public static function exerciseImage(?string $path, ?string $nome = null): ?string
    {
        if ($path !== null && $path !== '') {
            return self::absolute($path);
        }
        if ($nome === null || $nome === '') {
            return null;
        }
        $slug = self::slug($nome);
        $dir = dirname(__DIR__, 2) . '/public/' . self::EXERCISE_DIR;
        foreach (['png', 'jpg', 'jpeg', 'webp', 'gif'] as $ext) {
            if (is_file("$dir/$slug.$ext")) {
                return self::absolute(self::EXERCISE_DIR . "/$slug.$ext");
            }
        }
        return null;
    }

    /** Link do vídeo do exercício; sem link próprio, uma busca no YouTube. */
    public static function exerciseVideo(?string $url, string $nome): string
    {
        if ($url !== null && $url !== '') {
            return $url;
        }
        return 'https://www.youtube.com/results?search_query=' . rawurlencode('como fazer ' . $nome . ' execução correta');
    }

    public static function uploadedImage(?int $id): ?string
    {
        return $id ? self::absolute('api/imagens/' . $id) : null;
    }
}
