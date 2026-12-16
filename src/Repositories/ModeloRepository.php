<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

/** Treinos pré-montados da academia (tabelas treino_modelo e treino_modelo_item). */
final class ModeloRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    /** @return list<array<string,mixed>> */
    public function listar(): array
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, (SELECT COUNT(*) FROM treino_modelo_item i WHERE i.modeloId = m.id) AS totalExercicios,
                    (SELECT COUNT(DISTINCT i.dia) FROM treino_modelo_item i WHERE i.modeloId = m.id) AS totalDias
               FROM treino_modelo m ORDER BY m.ordem, m.id'
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null modelo com a lista de itens (já com dados do exercício) */
    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM treino_modelo WHERE id = ?');
        $stmt->execute([$id]);
        $modelo = $stmt->fetch();
        if (!$modelo) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT i.dia, i.diaNome, i.grupoMuscular AS diaGrupo, i.codExercicio, i.series, i.repeticoes, i.descansoSeg, i.ordem,
                    e.nome, e.grupoMuscular, e.imagem, e.unidade, e.equipamento, e.descricao, e.nivel
               FROM treino_modelo_item i JOIN exercicios e ON e.codExercicio = i.codExercicio
              WHERE i.modeloId = ? ORDER BY i.ordem'
        );
        $stmt->execute([$id]);
        $modelo['itens'] = $stmt->fetchAll();
        return $modelo;
    }
}
