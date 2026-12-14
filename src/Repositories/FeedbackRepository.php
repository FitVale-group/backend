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

    public function criar(int $alunoId, string $mensagem, int $estrelas): int
    {
        $stmt = $this->db->prepare('INSERT INTO feedback (mensagem, estrelas, alunoId) VALUES (?, ?, ?)');
        $stmt->execute([$mensagem, $estrelas, $alunoId]);
        return (int) $this->db->lastInsertId();
    }
}
