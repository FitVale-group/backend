<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Repositories\ExercicioRepository;
use FitVale\Services\Url;

final class ExercicioController
{
    /** GET /api/exercicios */
    public function index(Request $request, array $params): Response
    {
        $lista = array_map(static fn (array $e): array => [
            'id' => (int) $e['codExercicio'],
            'nome' => $e['nome'],
            'grupoMuscular' => $e['grupoMuscular'],
            'equipamento' => $e['equipamento'],
            'unidade' => $e['unidade'],
            'descricao' => $e['descricao'],
            'imagemUrl' => Url::exerciseImage($e['imagem']),
        ], (new ExercicioRepository())->listar());

        return Response::ok($lista);
    }
}
