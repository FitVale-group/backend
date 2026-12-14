<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\FichaRepository;
use FitVale\Services\Url;

final class FichaTecnicaController
{
    private FichaRepository $fichas;

    public function __construct()
    {
        $this->fichas = new FichaRepository();
    }

    /** GET /api/fichas-tecnicas — solicitações (instrutor) */
    public function index(Request $request, array $params): Response
    {
        return Response::ok(array_map(static fn (array $f): array => [
            'fichaId' => (int) $f['codFicha'],
            'alunoId' => (int) $f['alunoId'],
            'nome' => $f['nome'],
            'imagem' => Url::profileImage($f['imagem']),
            'dataEmissao' => $f['dataEmissao'],
        ], $this->fichas->listarSolicitacoes()));
    }

    /** GET /api/fichas-tecnicas/aluno/{alunoId} — ficha de um aluno (instrutor) */
    public function showByAluno(Request $request, array $params): Response
    {
        $ficha = $this->fichas->ultimaDoAluno((int) $params['alunoId']);
        if ($ficha === null) {
            throw HttpException::notFound('Este aluno ainda não preencheu a ficha técnica.');
        }
        return Response::ok(self::present($ficha));
    }

    /** GET /api/fichas-tecnicas/minha — última ficha do aluno logado (ou null) */
    public function minha(Request $request, array $params): Response
    {
        $ficha = $this->fichas->ultimaDoAluno($request->user['id']);
        return Response::ok($ficha !== null ? self::present($ficha) : null);
    }

    /** POST /api/fichas-tecnicas — aluno envia a ficha */
    public function store(Request $request, array $params): Response
    {
        $v = new Validator();
        $dados = [
            'altura' => $v->string($request->input('altura'), 'altura', 'Altura', 10),
            'peso' => $v->string($request->input('peso'), 'peso', 'Peso', 10),
            'objetivos' => $v->string($request->input('objetivos'), 'objetivos', 'Objetivo', 100),
            'diasTreino' => $v->string($request->input('diasTreino'), 'diasTreino', 'Dias de treino', 250),
            'experiencia' => $v->string($request->input('experiencia'), 'experiencia', 'Experiência', 250),
            'preferencia' => $v->string($request->input('preferencia'), 'preferencia', 'Preferência', 250, false),
            'restricoes' => $v->string($request->input('restricoes'), 'restricoes', 'Restrições', 250, false),
            'habitos' => $v->string($request->input('habitos'), 'habitos', 'Hábitos', 250, false),
            'nivelCondicionamento' => $v->string($request->input('nivelCondicionamento'), 'nivelCondicionamento', 'Nível de condicionamento', 250, false),
            'comentarios' => $v->string($request->input('comentarios'), 'comentarios', 'Comentários', 250, false),
        ];
        $v->throwIfFailed();

        $id = $this->fichas->criar($request->user['id'], $dados);
        return Response::ok(['id' => $id], 201);
    }

    /** @param array<string,mixed> $f */
    private static function present(array $f): array
    {
        return [
            'fichaId' => (int) $f['codFicha'],
            'alunoId' => (int) $f['alunoId'],
            'nome' => $f['nome'],
            'dataNasc' => $f['dataNasc'],
            'imagem' => Url::profileImage($f['imagem']),
            'altura' => $f['altura'],
            'peso' => $f['peso'],
            'objetivos' => $f['objetivos'],
            'diasTreino' => $f['diasTreino'],
            'experiencia' => $f['experiencia'],
            'preferencia' => $f['preferencia'],
            'restricoes' => $f['restricoes'],
            'habitos' => $f['habitos'],
            'nivelCondicionamento' => $f['nivelCondicionamento'],
            'comentarios' => $f['comentarios'],
            'dataEmissao' => $f['dataEmissao'],
        ];
    }
}
