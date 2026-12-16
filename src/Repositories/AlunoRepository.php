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

    /** @return list<array<string,mixed>> alunos (só tipo aluno), com busca opcional por nome/login/código */
    public function listarAlunos(?string $busca = null): array
    {
        $sql = "SELECT a.*, (SELECT COUNT(*) FROM treino t WHERE t.codAluno = a.codAluno) AS totalTreinos
                  FROM aluno a WHERE a.tipoUsuario = 'aluno'";
        $args = [];
        if ($busca !== null && $busca !== '') {
            $sql .= ' AND (a.nome LIKE ? OR a.email LIKE ? OR a.codAluno = ?)';
            $args = ['%' . $busca . '%', '%' . $busca . '%', \FitVale\Services\PagamentoService::idDoCodigo($busca) ?? 0];
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY a.nome');
        $stmt->execute($args);
        return $stmt->fetchAll();
    }

    /** @return list<int> ids de todos os alunos e instrutores (destinatários de avisos) */
    public function idsUsuarios(): array
    {
        $stmt = $this->db->query("SELECT codAluno FROM aluno WHERE tipoUsuario <> 'admin'");
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    public function atualizarPerfil(int $id, string $nome, ?string $telefone, ?string $endereco, ?string $dataNasc): void
    {
        $stmt = $this->db->prepare('UPDATE aluno SET nome = ?, telefone = ?, endereco = ?, dataNasc = ? WHERE codAluno = ?');
        $stmt->execute([$nome, $telefone, $endereco, $dataNasc, $id]);
    }

    public function atualizarSenha(int $id, string $hash): void
    {
        $stmt = $this->db->prepare('UPDATE aluno SET senha = ? WHERE codAluno = ?');
        $stmt->execute([$hash, $id]);
    }

    public function atualizarImagem(int $id, string $imagem): void
    {
        $stmt = $this->db->prepare('UPDATE aluno SET imagem = ? WHERE codAluno = ?');
        $stmt->execute([$imagem, $id]);
    }

    public function registrarPagamento(int $id, string $data): void
    {
        $stmt = $this->db->prepare("UPDATE aluno SET pagamentoData = ?, statusPagamento = 'pago' WHERE codAluno = ?");
        $stmt->execute([$data, $id]);
    }
}
