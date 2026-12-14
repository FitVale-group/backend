<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

final class AlunoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    /** @return array<string,mixed>|null */
    public function buscarPorLogin(string $login): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM aluno WHERE email = ? LIMIT 1');
        $stmt->execute([$login]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM aluno WHERE codAluno = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return list<array<string,mixed>> */
    public function listarInstrutores(): array
    {
        $stmt = $this->db->prepare("SELECT * FROM aluno WHERE tipoUsuario = 'instrutor' ORDER BY nome");
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function atualizarStatusPagamento(int $id, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE aluno SET statusPagamento = ? WHERE codAluno = ?');
        $stmt->execute([$status, $id]);
    }
}
