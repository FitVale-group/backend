<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Repositories\AlunoRepository;
use FitVale\Services\PagamentoService;

final class PagamentoController
{
    /** GET /api/pagamentos/status — situação da mensalidade do usuário logado */
    public function status(Request $request, array $params): Response
    {
        $alunos = new AlunoRepository();
        $aluno = $alunos->buscarPorId($request->user['id']);
        if ($aluno === null) {
            throw HttpException::notFound('Usuário não encontrado.');
        }

        $aluno = (new PagamentoService($alunos))->sincronizar($aluno);
        $data = $aluno['pagamentoData'] ?: null;

        return Response::ok([
            'status' => $aluno['statusPagamento'],
            'pagamentoData' => $data,
            'diasDesdePagamento' => $data !== null ? PagamentoService::diasDesde($data) : null,
        ]);
    }
}
