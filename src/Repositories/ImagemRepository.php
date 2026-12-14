<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

final class ImagemRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    public function criar(string $mime, int $tamanho, string $dados): int
    {
        $stmt = $this->db->prepare('INSERT INTO imagem_upload (mime, tamanho, dados) VALUES (?, ?, ?)');
        $stmt->bindValue(1, $mime);
        $stmt->bindValue(2, $tamanho, PDO::PARAM_INT);
        $stmt->bindValue(3, $dados, PDO::PARAM_LOB);
        $stmt->execute();
        return (int) $this->db->lastInsertId();
    }

    /** @return array{mime:string,dados:string}|null */
    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT mime, dados FROM imagem_upload WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        if (is_resource($row['dados'])) {
            $row['dados'] = stream_get_contents($row['dados']);
        }
        return $row;
    }
}
