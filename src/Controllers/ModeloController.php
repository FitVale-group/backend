<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Repositories\AlunoRepository;
use FitVale\Repositories\ModeloRepository;
use FitVale\Repositories\TreinoRepository;
use FitVale\Services\Url;

/** Treinos pré-montados da academia. */
final class ModeloController
{
    private ModeloRepository $modelos;

    public function __construct()
    {
        $this->modelos = new ModeloRepository();
    }

    /** GET /api/modelos */
    public function index(Request $request, array $params): Response
    {
        return Response::ok(array_map(static fn (array $m): array => self::resumo($m), $this->modelos->listar()));
    }

    /** GET /api/modelos/{id} — modelo com os dias e exercícios */
    public function show(Request $request, array $params): Response
    {
        $m = $this->modelos->buscar((int) $params['id']);
        if ($m === null) {
            throw HttpException::notFound('Treino pré-montado não encontrado.');
        }

        $dias = [];
        foreach ($m['itens'] as $i) {
            $dias[$i['dia']]['dia'] = $i['dia'];
            $dias[$i['dia']]['nome'] = $i['diaNome'];
            $dias[$i['dia']]['grupoMuscular'] = $i['diaGrupo'];
            $dias[$i['dia']]['exercicios'][] = [
                'codExercicio' => (int) $i['codExercicio'],
                'nome' => $i['nome'],
                'grupoMuscular' => $i['grupoMuscular'],
                'equipamento' => $i['equipamento'],
                'unidade' => $i['unidade'],
                'descricao' => $i['descricao'],
                'nivel' => $i['nivel'],
                'imagemUrl' => Url::exerciseImage($i['imagem'], $i['nome']),
                'series' => (int) $i['series'],
                'repeticoes' => (int) $i['repeticoes'],
                'descansoSeg' => (int) $i['descansoSeg'],
            ];
        }
        return Response::ok(['totalDias' => count($dias)] + self::resumo($m) + ['dias' => array_values($dias)]);
    }

    /**
     * POST /api/modelos/{id}/adotar — copia o modelo para a conta do aluno (um treino por dia).
     * Instrutor pode informar alunoId para aplicar o modelo em um aluno.
     */
    public function adotar(Request $request, array $params): Response
    {
        $m = $this->modelos->buscar((int) $params['id']);
        if ($m === null) {
            throw HttpException::notFound('Treino pré-montado não encontrado.');
        }

        $user = $request->user;
        if ($user['tipo'] === 'instrutor') {
            $alunoId = (int) $request->input('alunoId', 0);
            $dono = $alunoId > 0 ? (new AlunoRepository())->buscarPorId($alunoId) : null;
            if ($dono === null || $dono['tipoUsuario'] !== 'aluno') {
                throw new HttpException(422, 'Aluno não encontrado.', ['alunoId' => 'Aluno não encontrado.']);
            }
            $instrutorId = $user['id'];
        } else {
            $alunoId = $user['id'];
            $instrutorId = null;
        }

        $porDia = [];
        foreach ($m['itens'] as $i) {
            $porDia[$i['dia']]['nome'] = $i['diaNome'];
            $porDia[$i['dia']]['grupo'] = $i['diaGrupo'];
            $porDia[$i['dia']]['exercicios'][] = [
                'codExercicio' => (int) $i['codExercicio'],
                'nome' => $i['nome'],
                'series' => (int) $i['series'],
                'repeticoes' => (int) $i['repeticoes'],
                'carga' => 0.0,
                'descansoSeg' => (int) $i['descansoSeg'],
            ];
        }

        $treinos = new TreinoRepository();
        $ids = [];
        foreach ($porDia as $dia => $d) {
            $nome = count($porDia) === 1 ? $m['nome'] : $m['nome'] . ' · Treino ' . $dia . ' (' . $d['nome'] . ')';
            $ids[] = $treinos->criar(
                [
                    'nome' => mb_substr($nome, 0, 255), 'grupo' => $d['grupo'], 'observacoes' => $m['descricao'], 'alunoId' => $alunoId,
                    'instrutorId' => $instrutorId, 'editorId' => $user['id'], 'imagemId' => null,
                ],
                $d['exercicios']
            );
        }
        return Response::ok(['treinoIds' => $ids], 201);
    }

    /** @param array<string,mixed> $m */
    private static function resumo(array $m): array
    {
        return [
            'id' => (int) $m['id'],
            'nome' => $m['nome'],
            'nivel' => $m['nivel'],
            'objetivo' => $m['objetivo'],
            'descricao' => $m['descricao'],
            'diasSemana' => (int) $m['diasSemana'],
            'duracaoMin' => (int) $m['duracaoMin'],
            'kcal' => (int) $m['kcal'],
            'totalExercicios' => isset($m['totalExercicios']) ? (int) $m['totalExercicios'] : count($m['itens'] ?? []),
            'totalDias' => isset($m['totalDias']) ? (int) $m['totalDias'] : null,
        ];
    }
}
