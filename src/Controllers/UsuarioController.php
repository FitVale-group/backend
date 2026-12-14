<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Repositories\AlunoRepository;
use FitVale\Services\UsuarioPresenter;

final class UsuarioController
{
    private AlunoRepository $alunos;

    public function __construct()
    {
        $this->alunos = new AlunoRepository();
    }

    /** GET /api/me */
    public function me(Request $request, array $params): Response
    {
        $aluno = $this->alunos->buscarPorId($request->user['id']);
        if ($aluno === null) {
            throw HttpException::unauthorized('Usuário não existe mais. Faça login novamente.');
        }
        return Response::ok(UsuarioPresenter::toArray($aluno));
    }

    /** GET /api/instrutores */
    public function instrutores(Request $request, array $params): Response
    {
        return Response::ok(array_map(UsuarioPresenter::toArray(...), $this->alunos->listarInstrutores()));
    }
}
