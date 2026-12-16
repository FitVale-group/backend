<?php

declare(strict_types=1);

namespace FitVale\Services;

/** Converte uma linha da tabela `aluno` no formato público da API (nunca expõe a senha). */
final class UsuarioPresenter
{
    /** @param array<string,mixed> $row */
    public static function toArray(array $row): array
    {
        return [
            'id' => (int) $row['codAluno'],
            'nome' => $row['nome'],
            'email' => $row['email'],
            'tipo' => $row['tipoUsuario'],
            'dataNasc' => $row['dataNasc'] ?? null,
            'imagem' => Url::profileImage($row['imagem'] ?? null),
            'telefone' => $row['telefone'] ?? null,
            'endereco' => $row['endereco'] ?? null,
            'statusPagamento' => $row['tipoUsuario'] === 'aluno' ? ($row['statusPagamento'] ?? null) : null,
            'codigo' => $row['tipoUsuario'] === 'aluno' ? PagamentoService::codigo((int) $row['codAluno']) : null,
        ];
    }
}
