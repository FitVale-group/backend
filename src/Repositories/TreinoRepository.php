<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

final class TreinoRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    /**
     * Treinos do aluno, cada um com sua lista de exercícios.
     *
     * @return list<array<string,mixed>>
     */
    public function listarPorAluno(int $alunoId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, nomeTreino, grupoMuscular, codInstrutor, imagemId FROM treino WHERE codAluno = ? ORDER BY id'
        );
        $stmt->execute([$alunoId]);
        $treinos = $stmt->fetchAll();
        if ($treinos === []) {
            return [];
        }

        $ids = array_map(static fn (array $t): int => (int) $t['id'], $treinos);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT id, treinoId, codExercicio, nome, series, repeticoes, carga
               FROM exercicio_treino WHERE treinoId IN ($marks) ORDER BY id"
        );
        $stmt->execute($ids);

        $porTreino = [];
        foreach ($stmt->fetchAll() as $ex) {
            $porTreino[(int) $ex['treinoId']][] = $ex;
        }
        foreach ($treinos as &$treino) {
            $treino['exercicios'] = $porTreino[(int) $treino['id']] ?? [];
        }
        return $treinos;
    }

    /**
     * Grava o treino e seus exercícios numa única transação.
     *
     * @param array{nome:string,grupo:string,alunoId:int,instrutorId:?int,imagemId:?int} $treino
     * @param list<array{codExercicio:int,nome:string,series:int,repeticoes:int,carga:float}> $exercicios
     */
    public function criar(array $treino, array $exercicios): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO treino (nomeTreino, grupoMuscular, codAluno, codInstrutor, imagemId) VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([$treino['nome'], $treino['grupo'], $treino['alunoId'], $treino['instrutorId'], $treino['imagemId']]);
            $treinoId = (int) $this->db->lastInsertId();

            $stmt = $this->db->prepare(
                'INSERT INTO exercicio_treino (treinoId, codExercicio, nome, series, repeticoes, carga) VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($exercicios as $ex) {
                $stmt->execute([$treinoId, $ex['codExercicio'], $ex['nome'], $ex['series'], $ex['repeticoes'], $ex['carga']]);
            }

            $this->db->commit();
            return $treinoId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
