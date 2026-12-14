<?php

declare(strict_types=1);

namespace FitVale\Core;

final class Auth
{
    /** Validade do token: 30 dias (o app guarda o login no aparelho). */
    private const TTL = 60 * 60 * 24 * 30;

    public static function issueToken(int $userId, string $tipo): string
    {
        return Jwt::encode(['sub' => $userId, 'tipo' => $tipo], self::TTL);
    }

    /** Valida o token da requisição e confere o nível de acesso da rota. */
    public static function authorize(Request $request, string $access): void
    {
        if ($access === 'public') {
            return;
        }

        $token = $request->bearerToken();
        $claims = $token !== null ? Jwt::decode($token) : null;
        if ($claims === null) {
            throw HttpException::unauthorized('Sessão inválida ou expirada. Faça login novamente.');
        }

        $request->user = ['id' => (int) $claims['sub'], 'tipo' => (string) $claims['tipo']];

        if ($access !== 'any' && $request->user['tipo'] !== $access) {
            throw HttpException::forbidden(
                $access === 'instrutor' ? 'Apenas instrutores podem fazer isso.' : 'Apenas alunos podem fazer isso.'
            );
        }
    }
}
