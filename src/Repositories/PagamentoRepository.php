<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

final class PagamentoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function criar(int $alunoId, string $referencia, string $data, int $adminId): int
    {
        $stmt = $this->db->prepare('INSERT INTO pagamento (alunoId, referencia, dataPagamento, registradoPor) VALUES (?, ?, ?, ?)');
        $stmt->execute([$alunoId, $referencia, $data, $adminId]);
        return (int) $this->db->lastInsertId();
    }

    /** @return list<array<string,mixed>> */
    public function historico(int $alunoId, int $limite = 12): array
    {
        $stmt = $this->db->prepare('SELECT id, referencia, dataPagamento FROM pagamento WHERE alunoId = ? ORDER BY dataPagamento DESC, id DESC LIMIT ' . (int) $limite);
        $stmt->execute([$alunoId]);
        return $stmt->fetchAll();
    }
}
