<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

final class ExercicioRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    /** @return list<array<string,mixed>> */
    public function listar(): array
    {
        $stmt = $this->db->prepare('SELECT codExercicio, nome, grupoMuscular, equipamento, unidade, imagem, descricao, nivel FROM exercicios ORDER BY grupoMuscular, nome');
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null exercício completo (com passo a passo, dicas e vídeo) */
    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM exercicios WHERE codExercicio = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * @param list<int> $ids
     * @return array<int,array<string,mixed>> exercícios indexados por codExercicio
     */
    public function buscarPorIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare("SELECT codExercicio, nome, grupoMuscular FROM exercicios WHERE codExercicio IN ($marks)");
        $stmt->execute(array_values($ids));
        $result = [];
        foreach ($stmt->fetchAll() as $row) {
            $result[(int) $row['codExercicio']] = $row;
        }
        return $result;
    }
}
