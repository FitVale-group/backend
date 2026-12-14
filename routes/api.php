<?php

declare(strict_types=1);

use FitVale\Controllers\AuthController;
use FitVale\Controllers\ChatController;
use FitVale\Controllers\ExercicioController;
use FitVale\Controllers\FeedbackController;
use FitVale\Controllers\FichaTecnicaController;
use FitVale\Controllers\HealthController;
use FitVale\Controllers\ImagemController;
use FitVale\Controllers\PagamentoController;
use FitVale\Controllers\TreinoController;
use FitVale\Controllers\UsuarioController;
use FitVale\Core\Router;

/** Todas as rotas da API em um só lugar. Terceiro argumento = quem pode acessar. */
return static function (Router $r): void {
    // Públicas
    $r->get('/', [HealthController::class, 'index'], 'public');
    $r->get('/api/health', [HealthController::class, 'health'], 'public');
    $r->post('/api/auth/login', [AuthController::class, 'login'], 'public');
    $r->get('/api/imagens/{id}', [ImagemController::class, 'show'], 'public');

    // Qualquer usuário logado
    $r->get('/api/me', [UsuarioController::class, 'me']);
    $r->get('/api/instrutores', [UsuarioController::class, 'instrutores']);
    $r->get('/api/exercicios', [ExercicioController::class, 'index']);
    $r->get('/api/treinos', [TreinoController::class, 'index']);
    $r->post('/api/treinos', [TreinoController::class, 'store']); // aluno: para si; instrutor: para um aluno
    $r->get('/api/chat/conversas', [ChatController::class, 'index']);
    $r->post('/api/chat/conversas', [ChatController::class, 'store']);

    // Só aluno
    $r->get('/api/pagamentos/status', [PagamentoController::class, 'status'], 'aluno');
    $r->post('/api/feedback', [FeedbackController::class, 'store'], 'aluno');
    $r->get('/api/fichas-tecnicas/minha', [FichaTecnicaController::class, 'minha'], 'aluno');
    $r->post('/api/fichas-tecnicas', [FichaTecnicaController::class, 'store'], 'aluno');

    // Só instrutor
    $r->get('/api/fichas-tecnicas', [FichaTecnicaController::class, 'index'], 'instrutor');
    $r->get('/api/fichas-tecnicas/aluno/{alunoId}', [FichaTecnicaController::class, 'showByAluno'], 'instrutor');
};
