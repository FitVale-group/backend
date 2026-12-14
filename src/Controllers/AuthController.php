<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\Auth;
use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\AlunoRepository;
use FitVale\Services\PagamentoService;
use FitVale\Services\UsuarioPresenter;

final class AuthController
{
    private AlunoRepository $alunos;

    public function __construct()
    {
        $this->alunos = new AlunoRepository();
    }

    /** POST /api/auth/login  { email, senha } */
    public function login(Request $request, array $params): Response
    {
        $v = new Validator();
        $login = $v->string($request->input('email'), 'email', 'E-mail', 100);
        $senha = $v->string($request->input('senha'), 'senha', 'Senha', 255);
        $v->throwIfFailed();

        $aluno = $this->alunos->buscarPorLogin($login);

        // Mesma mensagem para usuário inexistente e senha errada (não revela quais e-mails existem).
        if ($aluno === null || !password_verify($senha, (string) $aluno['senha'])) {
            throw HttpException::unauthorized('E-mail ou senha incorretos.');
        }

        $aluno = (new PagamentoService($this->alunos))->sincronizar($aluno);

        if ($aluno['tipoUsuario'] === 'aluno' && $aluno['statusPagamento'] === 'vencido') {
            throw HttpException::forbidden('Sua mensalidade está vencida. Procure a recepção da academia para regularizar o acesso.');
        }

        return Response::ok([
            'token' => Auth::issueToken((int) $aluno['codAluno'], (string) $aluno['tipoUsuario']),
            'usuario' => UsuarioPresenter::toArray($aluno),
        ]);
    }
}
