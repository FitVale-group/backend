<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Repositories\ExercicioRepository;
use FitVale\Services\Url;

final class ExercicioController
{
    /** GET /api/exercicios — catálogo resumido (para escolher exercícios) */
    public function index(Request $request, array $params): Response
    {
        $lista = array_map(static fn (array $e): array => [
            'id' => (int) $e['codExercicio'],
            'nome' => $e['nome'],
            'grupoMuscular' => $e['grupoMuscular'],
            'equipamento' => $e['equipamento'],
            'unidade' => $e['unidade'],
            'descricao' => $e['descricao'],
            'nivel' => $e['nivel'],
            'imagemUrl' => Url::exerciseImage($e['imagem'], $e['nome']),
        ], (new ExercicioRepository())->listar());

        return Response::ok($lista);
    }

    /** GET /api/exercicios/{id} — tela de detalhes: passo a passo, dicas para iniciantes e para quem já treina, vídeo */
    public function show(Request $request, array $params): Response
    {
        $e = (new ExercicioRepository())->buscar((int) $params['id']);
        if ($e === null) {
            throw HttpException::notFound('Exercício não encontrado.');
        }
        $passos = array_values(array_filter(array_map('trim', explode('|', (string) ($e['passos'] ?? '')))));
        return Response::ok([
            'id' => (int) $e['codExercicio'],
            'nome' => $e['nome'],
            'grupoMuscular' => $e['grupoMuscular'],
            'equipamento' => $e['equipamento'],
            'unidade' => $e['unidade'],
            'nivel' => $e['nivel'],
            'descricao' => $e['descricao'],
            'passos' => $passos,
            'dica' => $e['dica'],
            'erros' => $e['erros'],
            'avancado' => $e['avancado'],
            'imagemUrl' => Url::exerciseImage($e['imagem'], $e['nome']),
            'videoUrl' => Url::exerciseVideo($e['videoUrl'] ?? null, $e['nome']),
            'videoProprio' => !empty($e['videoUrl']),
        ]);
    }
}
