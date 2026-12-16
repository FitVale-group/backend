<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Repositories\AlunoRepository;
use FitVale\Repositories\TreinoRepository;
use FitVale\Services\TreinoPresenter;
use FitVale\Services\UsuarioPresenter;

/** Consulta de alunos pelos instrutores. */
final class AlunoController
{
    /** GET /api/alunos?busca= */
    public function index(Request $request, array $params): Response
    {
        $busca = trim((string) $request->query('busca', ''));
        return Response::ok(array_map(static fn (array $a): array => UsuarioPresenter::toArray($a) + [
            'totalTreinos' => (int) $a['totalTreinos'],
        ], (new AlunoRepository())->listarAlunos($busca)));
    }

    /** GET /api/alunos/{id}/treinos */
    public function treinos(Request $request, array $params): Response
    {
        $aluno = (new AlunoRepository())->buscarPorId((int) $params['id']);
        if ($aluno === null || $aluno['tipoUsuario'] !== 'aluno') {
            throw HttpException::notFound('Aluno não encontrado.');
        }
        $user = $request->user;
        return Response::ok([
            'aluno' => UsuarioPresenter::toArray($aluno),
            'treinos' => array_map(
                static fn (array $t): array => TreinoPresenter::treino($t, $user),
                (new TreinoRepository())->listarPorAluno((int) $aluno['codAluno'])
            ),
        ]);
    }
}
