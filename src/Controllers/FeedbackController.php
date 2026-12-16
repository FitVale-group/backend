<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\FeedbackRepository;

final class FeedbackController
{
    private const NOMES = ['Ciclano', 'Beltrana', 'Fulano', 'Sicrana', 'Beltrano', 'Ciclana', 'Fulana', 'Sicrano'];

    /** POST /api/feedback  { mensagem, estrelas, permiteExibir } */
    public function store(Request $request, array $params): Response
    {
        $v = new Validator();
        $mensagem = $v->string($request->input('mensagem'), 'mensagem', 'Mensagem', 2000);
        $estrelas = $v->int($request->input('estrelas'), 'estrelas', 'Avaliação', 1, 5);
        $permite = filter_var($request->input('permiteExibir', false), FILTER_VALIDATE_BOOLEAN);
        $v->throwIfFailed();

        $id = (new FeedbackRepository())->criar($request->user['id'], $mensagem, $estrelas, $permite);
        return Response::ok(['id' => $id], 201);
    }

    /**
     * GET /api/feedbacks/publicos — comentários autorizados para a tela inicial.
     * Os nomes são fictícios de propósito: nunca se mostra o nome real do aluno.
     */
    public function publicos(Request $request, array $params): Response
    {
        return Response::ok(array_map(static fn (array $f): array => [
            'id' => (int) $f['codFeedback'],
            'nome' => self::NOMES[((int) $f['codFeedback']) % count(self::NOMES)],
            'mensagem' => $f['mensagem'],
            'estrelas' => (int) $f['estrelas'],
            'criadoEm' => $f['criadoEm'],
        ], (new FeedbackRepository())->publicos(10)));
    }
}
