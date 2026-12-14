<?php

declare(strict_types=1);

namespace FitVale\Core;

/** JWT HS256 mínimo (sem dependências externas). */
final class Jwt
{
    private static function secret(): string
    {
        $secret = Env::get('APP_SECRET');
        if ($secret === null || strlen($secret) < 16) {
            if (Env::get('APP_ENV', 'production') === 'local') {
                return 'segredo-apenas-para-desenvolvimento-local';
            }
            throw new \RuntimeException('APP_SECRET não configurado (mínimo 16 caracteres).');
        }
        return $secret;
    }

    private static function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function unb64(string $data): string
    {
        return (string) base64_decode(strtr($data, '-_', '+/'), true);
    }

    /** @param array<string,mixed> $claims */
    public static function encode(array $claims, int $ttlSeconds): string
    {
        $now = time();
        $header = self::b64(json_encode(['alg' => 'HS256', 'typ' => 'JWT']));
        $payload = self::b64(json_encode($claims + ['iat' => $now, 'exp' => $now + $ttlSeconds]));
        $signature = self::b64(hash_hmac('sha256', "$header.$payload", self::secret(), true));
        return "$header.$payload.$signature";
    }

    /** @return array<string,mixed>|null null se inválido ou expirado */
    public static function decode(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }
        [$header, $payload, $signature] = $parts;
        $expected = self::b64(hash_hmac('sha256', "$header.$payload", self::secret(), true));
        if (!hash_equals($expected, $signature)) {
            return null;
        }
        $claims = json_decode(self::unb64($payload), true);
        if (!is_array($claims) || ($claims['exp'] ?? 0) < time()) {
            return null;
        }
        return $claims;
    }
}
