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
    public function criar(int $alunoId, array $dados, ?int $preferidoId): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO ficha_tecnica
               (alunoId, altura, peso, objetivos, diasTreino, experiencia, preferencia, restricoes, habitos, nivelCondicionamento, comentarios, dataEmissao, status, preferidoId)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'aberta', ?)"
        );
        $stmt->execute([
            $alunoId,
            $dados['altura'], $dados['peso'], $dados['objetivos'], $dados['diasTreino'], $dados['experiencia'],
            $dados['preferencia'], $dados['restricoes'], $dados['habitos'], $dados['nivelCondicionamento'],
            $dados['comentarios'],
            date('Y-m-d'),
            $preferidoId,
        ]);
        return (int) $this->db->lastInsertId();
    }

    private const SELECT = 'SELECT f.*, a.nome, a.dataNasc, a.imagem,
                                   i.nome AS instrutorNome, i.imagem AS instrutorImagem,
                                   p.nome AS preferidoNome
                              FROM ficha_tecnica f
                              JOIN aluno a ON a.codAluno = f.alunoId
                              LEFT JOIN aluno i ON i.codAluno = f.instrutorId
                              LEFT JOIN aluno p ON p.codAluno = f.preferidoId';

    /**
     * Solicitações para o instrutor: a ficha mais recente de cada aluno
     * (abertas primeiro, depois em atendimento, depois atendidas).
     *
     * @return list<array<string,mixed>>
     */
    public function listarSolicitacoes(): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . ' WHERE f.codFicha = (SELECT MAX(f2.codFicha) FROM ficha_tecnica f2 WHERE f2.alunoId = f.alunoId)
              ORDER BY CASE f.status WHEN \'aberta\' THEN 0 WHEN \'em_atendimento\' THEN 1 ELSE 2 END, f.codFicha DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function buscar(int $codFicha): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE f.codFicha = ?');
        $stmt->execute([$codFicha]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string,mixed>|null ficha mais recente do aluno */
    public function ultimaDoAluno(int $alunoId): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE f.alunoId = ? ORDER BY f.codFicha DESC LIMIT 1');
        $stmt->execute([$alunoId]);
        return $stmt->fetch() ?: null;
    }

    /** O instrutor assume um pedido que ainda está aberto. Devolve false se outro já assumiu. */
    public function assumir(int $codFicha, int $instrutorId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE ficha_tecnica SET status = 'em_atendimento', instrutorId = ? WHERE codFicha = ? AND status = 'aberta'"
        );
        $stmt->execute([$instrutorId, $codFicha]);
        return $stmt->rowCount() > 0;
    }

    /** Quando um instrutor emite um treino para o aluno, os pedidos pendentes dele são encerrados. */
    public function marcarAtendidas(int $alunoId, int $instrutorId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE ficha_tecnica SET status = 'atendida', instrutorId = COALESCE(instrutorId, ?)
              WHERE alunoId = ? AND status <> 'atendida'"
        );
        $stmt->execute([$instrutorId, $alunoId]);
    }
}
