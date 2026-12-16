<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Repositories\AlunoRepository;
use FitVale\Repositories\PagamentoRepository;
use FitVale\Services\PagamentoService;

final class PagamentoController
{
    /** GET /api/pagamentos/status — mensalidade, código e histórico do aluno logado */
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
            // Só o aluno vê o código (muda todo dia). Ele informa na recepção ao pagar.
            'codigo' => PagamentoService::codigoDoDia((int) $aluno['codAluno']),
            'codigoData' => date('Y-m-d'),
            'pagamentoData' => $data,
            'proximoVencimento' => PagamentoService::proximoVencimento($data),
            'diasDesdePagamento' => $data !== null ? PagamentoService::diasDesde($data) : null,
            'historico' => array_map(static fn (array $p): array => [
                'id' => (int) $p['id'],
                'referencia' => $p['referencia'],
                'dataPagamento' => $p['dataPagamento'],
            ], (new PagamentoRepository())->historico((int) $aluno['codAluno'])),
        ]);
    }
}
