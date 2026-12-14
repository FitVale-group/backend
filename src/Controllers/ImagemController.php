<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Repositories\ImagemRepository;

final class ImagemController
{
    /** GET /api/imagens/{id} — público (o <Image> do React Native não envia o token) */
    public function show(Request $request, array $params): Response
    {
        $imagem = (new ImagemRepository())->buscar((int) $params['id']);
        if ($imagem === null) {
            throw HttpException::notFound('Imagem não encontrada.');
        }
        return Response::raw($imagem['dados'], $imagem['mime'], [
            // O id nunca muda de conteúdo, então o app pode guardar em cache por muito tempo.
            'Cache-Control' => 'public, max-age=31536000, immutable',
        ]);
    }
}
