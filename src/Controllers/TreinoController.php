<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\AlunoRepository;
use FitVale\Repositories\ExercicioRepository;
use FitVale\Repositories\ImagemRepository;
use FitVale\Repositories\TreinoRepository;
use FitVale\Services\ImagemService;
use FitVale\Services\Url;

final class TreinoController
{
    private const MAX_EXERCICIOS = 30;

    /** GET /api/treinos — treinos do usuário logado */
    public function index(Request $request, array $params): Response
    {
        $treinos = (new TreinoRepository())->listarPorAluno($request->user['id']);

        return Response::ok(array_map(static fn (array $t): array => [
            'id' => (int) $t['id'],
            'nome' => $t['nomeTreino'],
            'grupoMuscular' => $t['grupoMuscular'],
            'instrutorId' => $t['codInstrutor'] !== null ? (int) $t['codInstrutor'] : null,
            'imagemUrl' => Url::uploadedImage($t['imagemId'] !== null ? (int) $t['imagemId'] : null),
            'totalExercicios' => count($t['exercicios']),
            'exercicios' => array_map(static fn (array $e): array => [
                'id' => (int) $e['id'],
                'codExercicio' => (int) $e['codExercicio'],
                'nome' => $e['nome'],
                'series' => (int) $e['series'],
                'repeticoes' => (int) $e['repeticoes'],
                'carga' => (float) $e['carga'],
            ], $t['exercicios']),
        ], $treinos));
    }

    /**
     * POST /api/treinos  (multipart/form-data ou JSON)
     *   nomeTreino, grupoMuscular, exercicios [{codExercicio, series, repeticoes, carga}], foto (opcional)
     *   alunoId — só vale para instrutor; o aluno sempre cria o treino para si mesmo.
     */
    public function store(Request $request, array $params): Response
    {
        $user = $request->user;
        $v = new Validator();

        $nome = $v->string($request->input('nomeTreino'), 'nomeTreino', 'Nome do treino', 255);
        $grupo = $v->string($request->input('grupoMuscular'), 'grupoMuscular', 'Grupo muscular', 255);

        $exerciciosIn = $request->input('exercicios');
        if (is_string($exerciciosIn)) {
            $exerciciosIn = json_decode($exerciciosIn, true);
        }
        if (!is_array($exerciciosIn) || $exerciciosIn === []) {
            $v->fail('exercicios', 'Adicione pelo menos um exercício.');
            $exerciciosIn = [];
        } elseif (count($exerciciosIn) > self::MAX_EXERCICIOS) {
            $v->fail('exercicios', 'Máximo de ' . self::MAX_EXERCICIOS . ' exercícios por treino.');
            $exerciciosIn = [];
        }

        // Quem é o dono do treino?
        $alunos = new AlunoRepository();
        if ($user['tipo'] === 'instrutor') {
            $alunoId = $v->int($request->input('alunoId'), 'alunoId', 'Aluno', 1, PHP_INT_MAX);
            $instrutorId = $user['id'];
        } else {
            $alunoId = $user['id'];
            $instrutorId = null;
        }
        $v->throwIfFailed();

        if ($user['tipo'] === 'instrutor') {
            $dono = $alunos->buscarPorId($alunoId);
            if ($dono === null || $dono['tipoUsuario'] !== 'aluno') {
                throw new HttpException(422, 'Aluno não encontrado.', ['alunoId' => 'Aluno não encontrado.']);
            }
        }

        // Exercícios: o nome vem do catálogo do banco, nunca do cliente.
        $catalogo = (new ExercicioRepository())->buscarPorIds(
            array_values(array_unique(array_map(static fn ($e): int => (int) ($e['codExercicio'] ?? 0), $exerciciosIn)))
        );
        $exercicios = [];
        foreach (array_values($exerciciosIn) as $i => $e) {
            $cod = (int) ($e['codExercicio'] ?? 0);
            if (!isset($catalogo[$cod])) {
                $v->fail("exercicios.$i", 'Exercício inválido.');
                continue;
            }
            $exercicios[] = [
                'codExercicio' => $cod,
                'nome' => $catalogo[$cod]['nome'],
                'series' => $v->int($e['series'] ?? null, "exercicios.$i.series", 'Séries', 1, 99),
                'repeticoes' => $v->int($e['repeticoes'] ?? null, "exercicios.$i.repeticoes", 'Repetições', 1, 999),
                'carga' => $v->decimal($e['carga'] ?? 0, "exercicios.$i.carga", 'Carga', 0, 9999),
            ];
        }
        $v->throwIfFailed();

        $imagemId = null;
        $foto = $request->file('foto');
        if ($foto !== null) {
            $imagemId = (new ImagemService(new ImagemRepository()))->salvar($foto);
        }

        $id = (new TreinoRepository())->criar(
            ['nome' => $nome, 'grupo' => $grupo, 'alunoId' => $alunoId, 'instrutorId' => $instrutorId, 'imagemId' => $imagemId],
            $exercicios
        );

        return Response::ok(['id' => $id], 201);
    }
}
