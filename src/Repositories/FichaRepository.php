<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

final class FichaRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    /** @param array<string,string> $dados */
    public function criar(int $alunoId, array $dados): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO ficha_tecnica
               (alunoId, altura, peso, objetivos, diasTreino, experiencia, preferencia, restricoes, habitos, nivelCondicionamento, comentarios, dataEmissao)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $alunoId,
            $dados['altura'], $dados['peso'], $dados['objetivos'], $dados['diasTreino'], $dados['experiencia'],
            $dados['preferencia'], $dados['restricoes'], $dados['habitos'], $dados['nivelCondicionamento'],
            $dados['comentarios'],
            date('Y-m-d'),
        ]);
        return (int) $this->db->lastInsertId();
    }

    /**
     * Solicitações para o instrutor: a ficha mais recente de cada aluno.
     *
     * @return list<array<string,mixed>>
     */
    public function listarSolicitacoes(): array
    {
        $stmt = $this->db->prepare(
            'SELECT f.codFicha, f.alunoId, f.dataEmissao, a.nome, a.imagem
               FROM ficha_tecnica f
               JOIN aluno a ON a.codAluno = f.alunoId
              WHERE f.codFicha = (SELECT MAX(f2.codFicha) FROM ficha_tecnica f2 WHERE f2.alunoId = f.alunoId)
              ORDER BY f.codFicha DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null ficha mais recente do aluno */
    public function ultimaDoAluno(int $alunoId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT f.*, a.nome, a.dataNasc, a.imagem
               FROM ficha_tecnica f
               JOIN aluno a ON a.codAluno = f.alunoId
              WHERE f.alunoId = ?
              ORDER BY f.codFicha DESC
              LIMIT 1'
        );
        $stmt->execute([$alunoId]);
        return $stmt->fetch() ?: null;
    }
}
