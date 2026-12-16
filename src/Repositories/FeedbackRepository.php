<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

final class FeedbackRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function criar(int $alunoId, string $mensagem, int $estrelas, bool $permiteExibir): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO feedback (mensagem, estrelas, alunoId, permiteExibir, criadoEm) VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$mensagem, $estrelas, $alunoId, $permiteExibir ? 1 : 0, date('Y-m-d H:i:s')]);
        return (int) $this->db->lastInsertId();
    }

    /** Comentários que o aluno autorizou e a administração não escondeu. @return list<array<string,mixed>> */
    public function publicos(int $limite = 10): array
    {
        $stmt = $this->db->prepare(
            'SELECT codFeedback, mensagem, estrelas, criadoEm FROM feedback
              WHERE permiteExibir = 1 AND oculto = 0 AND mensagem IS NOT NULL AND mensagem <> \'\'
              ORDER BY criadoEm DESC, codFeedback DESC LIMIT ' . (int) $limite
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return list<array<string,mixed>> */
    public function todos(): array
    {
        $stmt = $this->db->prepare(
            'SELECT f.*, a.nome FROM feedback f LEFT JOIN aluno a ON a.codAluno = f.alunoId ORDER BY f.criadoEm DESC, f.codFeedback DESC'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function definirOculto(int $id, bool $oculto): bool
    {
        $stmt = $this->db->prepare('UPDATE feedback SET oculto = ? WHERE codFeedback = ?');
        $stmt->execute([$oculto ? 1 : 0, $id]);
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM feedback WHERE codFeedback = ?');
        $stmt->execute([$id]);
        return (int) $stmt->fetchColumn() > 0;
    }
}
