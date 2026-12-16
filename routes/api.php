<?php

declare(strict_types=1);

use FitVale\Controllers\AdminController;
use FitVale\Controllers\AlunoController;
use FitVale\Controllers\AuthController;
use FitVale\Controllers\ChatController;
use FitVale\Controllers\ExercicioController;
use FitVale\Controllers\FeedbackController;
use FitVale\Controllers\FichaTecnicaController;
use FitVale\Controllers\HealthController;
use FitVale\Controllers\ImagemController;
use FitVale\Controllers\ModeloController;
use FitVale\Controllers\PagamentoController;
use FitVale\Controllers\TreinoController;
use FitVale\Controllers\UsuarioController;
use FitVale\Core\Router;

/**
 * Todas as rotas da API em um só lugar.
 * Terceiro argumento = quem pode acessar: public | any (logado) | aluno | instrutor | admin | "instrutor,admin"...
 */
return static function (Router $r): void {
    // ---- Públicas
    $r->get('/', [HealthController::class, 'index'], 'public');
    $r->get('/api/health', [HealthController::class, 'health'], 'public');
    $r->post('/api/auth/login', [AuthController::class, 'login'], 'public');
    $r->get('/api/imagens/{id}', [ImagemController::class, 'show'], 'public');

    // ---- Qualquer usuário logado
    $r->get('/api/me', [UsuarioController::class, 'me']);
    $r->post('/api/me', [UsuarioController::class, 'atualizar']);
    $r->put('/api/me', [UsuarioController::class, 'atualizar']);
    $r->post('/api/me/senha', [UsuarioController::class, 'trocarSenha']);
    $r->post('/api/me/foto', [UsuarioController::class, 'foto']);
    $r->get('/api/instrutores', [UsuarioController::class, 'instrutores']);
    $r->get('/api/exercicios', [ExercicioController::class, 'index']);
    $r->get('/api/exercicios/{id}', [ExercicioController::class, 'show']);
    $r->get('/api/modelos', [ModeloController::class, 'index']);
    $r->get('/api/modelos/{id}', [ModeloController::class, 'show']);
    $r->get('/api/feedbacks/publicos', [FeedbackController::class, 'publicos']);

    // ---- Chat
    $r->get('/api/chat/conversas', [ChatController::class, 'index']);
    $r->post('/api/chat/conversas', [ChatController::class, 'store']);
    $r->get('/api/chat/conversas/{id}/mensagens', [ChatController::class, 'mensagens']);
    $r->post('/api/chat/conversas/{id}/mensagens', [ChatController::class, 'enviar']);
    $r->get('/api/chat/nao-lidas', [ChatController::class, 'naoLidas']);

    // ---- Treinos (aluno e instrutor)
    $r->get('/api/treinos', [TreinoController::class, 'index'], 'aluno,instrutor');
    $r->get('/api/treinos/{id}', [TreinoController::class, 'show'], 'aluno,instrutor');
    $r->post('/api/treinos', [TreinoController::class, 'store'], 'aluno,instrutor');
    $r->post('/api/treinos/{id}', [TreinoController::class, 'update'], 'aluno,instrutor');
    $r->put('/api/treinos/{id}', [TreinoController::class, 'update'], 'aluno,instrutor');
    $r->delete('/api/treinos/{id}', [TreinoController::class, 'destroy'], 'aluno,instrutor');
    $r->post('/api/modelos/{id}/adotar', [ModeloController::class, 'adotar'], 'aluno,instrutor');

    // ---- Só aluno
    $r->get('/api/pagamentos/status', [PagamentoController::class, 'status'], 'aluno');
    $r->post('/api/feedback', [FeedbackController::class, 'store'], 'aluno');
    $r->get('/api/fichas-tecnicas/minha', [FichaTecnicaController::class, 'minha'], 'aluno');
    $r->post('/api/fichas-tecnicas', [FichaTecnicaController::class, 'store'], 'aluno');

    // ---- Só instrutor
    $r->get('/api/fichas-tecnicas', [FichaTecnicaController::class, 'index'], 'instrutor');
    $r->get('/api/fichas-tecnicas/aluno/{alunoId}', [FichaTecnicaController::class, 'showByAluno'], 'instrutor');
    $r->post('/api/fichas-tecnicas/{id}/assumir', [FichaTecnicaController::class, 'assumir'], 'instrutor');
    $r->get('/api/alunos', [AlunoController::class, 'index'], 'instrutor');
    $r->get('/api/alunos/{id}/treinos', [AlunoController::class, 'treinos'], 'instrutor');

    // ---- Só administração
    $r->get('/api/admin/resumo', [AdminController::class, 'resumo'], 'admin');
    $r->get('/api/admin/alunos', [AdminController::class, 'alunos'], 'admin');
    $r->post('/api/admin/pagamentos/consultar', [AdminController::class, 'consultarCodigo'], 'admin');
    $r->post('/api/admin/pagamentos', [AdminController::class, 'confirmarPagamento'], 'admin');
    $r->get('/api/admin/feedbacks', [AdminController::class, 'feedbacks'], 'admin');
    $r->post('/api/admin/feedbacks/{id}/visibilidade', [AdminController::class, 'visibilidadeFeedback'], 'admin');
    $r->post('/api/admin/avisos', [AdminController::class, 'aviso'], 'admin');
};
