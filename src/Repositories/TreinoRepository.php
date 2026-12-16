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

    private const SELECT = 'SELECT t.*, i.nome AS instrutorNome, e.nome AS editorNome
                              FROM treino t
                              LEFT JOIN aluno i ON i.codAluno = t.codInstrutor
                              LEFT JOIN aluno e ON e.codAluno = t.ultimoEditorId';

    /** @return list<array<string,mixed>> treinos do aluno, cada um com seus exercícios */
    public function listarPorAluno(int $alunoId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE t.codAluno = ? ORDER BY t.id');
        $stmt->execute([$alunoId]);
        return $this->comExercicios($stmt->fetchAll());
    }

    /** @return array<string,mixed>|null */
    public function buscar(int $id): ?array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE t.id = ?');
        $stmt->execute([$id]);
        $lista = $this->comExercicios($stmt->fetchAll());
        return $lista[0] ?? null;
    }

    /**
     * @param list<array<string,mixed>> $treinos
     * @return list<array<string,mixed>>
     */
    private function comExercicios(array $treinos): array
    {
        if ($treinos === []) {
            return [];
        }
        $ids = array_map(static fn (array $t): int => (int) $t['id'], $treinos);
        $marks = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT et.id, et.treinoId, et.codExercicio, et.nome, et.series, et.repeticoes, et.carga, et.descansoSeg,
                    e.grupoMuscular, e.imagem, e.unidade, e.equipamento, e.descricao, e.nivel
               FROM exercicio_treino et JOIN exercicios e ON e.codExercicio = et.codExercicio
              WHERE et.treinoId IN ($marks) ORDER BY et.ordem, et.id"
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
     * @param array{nome:string,grupo:?string,observacoes:?string,alunoId:int,instrutorId:?int,editorId:int,imagemId:?int} $treino
     * @param list<array{codExercicio:int,nome:string,series:int,repeticoes:int,carga:float,descansoSeg:int}> $exercicios
     */
    public function criar(array $treino, array $exercicios): int
    {
        $this->db->beginTransaction();
        try {
            $agora = date('Y-m-d H:i:s');
            $stmt = $this->db->prepare(
                'INSERT INTO treino (nomeTreino, grupoMuscular, observacoes, codAluno, codInstrutor, ultimoEditorId, imagemId, criadoEm, atualizadoEm)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $treino['nome'], $treino['grupo'], $treino['observacoes'], $treino['alunoId'], $treino['instrutorId'],
                $treino['editorId'], $treino['imagemId'], $agora, $agora,
            ]);
            $treinoId = (int) $this->db->lastInsertId();
            $this->gravarExercicios($treinoId, $exercicios);
            $this->db->commit();
            return $treinoId;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Atualiza o treino. Se $exercicios for null, a lista de exercícios não muda.
     *
     * @param array{nome:string,grupo:?string,observacoes:?string,editorId:int} $dados
     * @param list<array<string,mixed>>|null $exercicios
     * @param array{imagemId?:?int} $extra  imagemId presente = troca/remove a foto
     */
    public function atualizar(int $id, array $dados, ?array $exercicios, array $extra = []): void
    {
        $this->db->beginTransaction();
        try {
            $sql = 'UPDATE treino SET nomeTreino = ?, grupoMuscular = ?, observacoes = ?, ultimoEditorId = ?, atualizadoEm = ?';
            $args = [$dados['nome'], $dados['grupo'], $dados['observacoes'], $dados['editorId'], date('Y-m-d H:i:s')];
            if (array_key_exists('imagemId', $extra)) {
                $sql .= ', imagemId = ?';
                $args[] = $extra['imagemId'];
            }
            $this->db->prepare($sql . ' WHERE id = ?')->execute([...$args, $id]);

            if ($exercicios !== null) {
                $this->db->prepare('DELETE FROM exercicio_treino WHERE treinoId = ?')->execute([$id]);
                $this->gravarExercicios($id, $exercicios);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function excluir(int $id): void
    {
        $this->db->prepare('DELETE FROM treino WHERE id = ?')->execute([$id]);
    }

    /** @param list<array<string,mixed>> $exercicios */
    private function gravarExercicios(int $treinoId, array $exercicios): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO exercicio_treino (treinoId, codExercicio, nome, series, repeticoes, carga, descansoSeg, ordem)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        foreach (array_values($exercicios) as $i => $ex) {
            $stmt->execute([$treinoId, $ex['codExercicio'], $ex['nome'], $ex['series'], $ex['repeticoes'], $ex['carga'], $ex['descansoSeg'], $i + 1]);
        }
    }
}
