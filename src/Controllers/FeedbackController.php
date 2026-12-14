<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\FeedbackRepository;

final class FeedbackController
{
    /** POST /api/feedback  { mensagem, estrelas } */
    public function store(Request $request, array $params): Response
    {
        $v = new Validator();
        $mensagem = $v->string($request->input('mensagem'), 'mensagem', 'Mensagem', 2000);
        $estrelas = $v->int($request->input('estrelas'), 'estrelas', 'Avaliação', 1, 5);
        $v->throwIfFailed();

        $id = (new FeedbackRepository())->criar($request->user['id'], $mensagem, $estrelas);
        return Response::ok(['id' => $id], 201);
    }
}
