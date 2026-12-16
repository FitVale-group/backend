<?php

declare(strict_types=1);

namespace FitVale\Services;

/** Formato público de treinos e exercícios. */
final class TreinoPresenter
{
    /** @param array<string,mixed> $e linha de exercício (com dados do catálogo) */
    public static function exercicio(array $e): array
    {
        return [
            'id' => (int) $e['id'],
            'codExercicio' => (int) $e['codExercicio'],
            'nome' => $e['nome'],
            'grupoMuscular' => $e['grupoMuscular'] ?? null,
            'equipamento' => $e['equipamento'] ?? null,
            'unidade' => $e['unidade'] ?? 'reps',
            'descricao' => $e['descricao'] ?? null,
            'nivel' => $e['nivel'] ?? 'iniciante',
            'imagemUrl' => Url::exerciseImage($e['imagem'] ?? null, $e['nome']),
            'series' => (int) $e['series'],
            'repeticoes' => (int) $e['repeticoes'],
            'carga' => (float) $e['carga'],
            'descansoSeg' => (int) $e['descansoSeg'],
        ];
    }

    /**
     * @param array<string,mixed> $t treino com 'exercicios'
     * @param array{id:int,tipo:string} $viewer quem está vendo (define as permissões)
     */
    public static function treino(array $t, array $viewer): array
    {
        $criadoPorInstrutor = $t['codInstrutor'] !== null;
        $ehInstrutor = $viewer['tipo'] === 'instrutor';

        return [
            'id' => (int) $t['id'],
            'nome' => $t['nomeTreino'],
            'grupoMuscular' => $t['grupoMuscular'],
            'observacoes' => $t['observacoes'] ?? null,
            'alunoId' => (int) $t['codAluno'],
            'instrutorId' => $criadoPorInstrutor ? (int) $t['codInstrutor'] : null,
            'instrutorNome' => $t['instrutorNome'] ?? null,
            'editadoPor' => $t['editorNome'] ?? null,
            'origem' => $criadoPorInstrutor ? 'instrutor' : 'aluno',
            'imagemUrl' => Url::uploadedImage($t['imagemId'] !== null ? (int) $t['imagemId'] : null),
            'criadoEm' => $t['criadoEm'] ?? null,
            'atualizadoEm' => $t['atualizadoEm'] ?? null,
            'totalExercicios' => count($t['exercicios']),
            // O aluno edita livremente o que ele mesmo montou; o que veio de um instrutor ele só renomeia.
            'permissoes' => [
                'editarExercicios' => $ehInstrutor || !$criadoPorInstrutor,
                'excluir' => $ehInstrutor || !$criadoPorInstrutor,
                'renomear' => true,
            ],
            'exercicios' => array_map(self::exercicio(...), $t['exercicios']),
        ];
    }
}
