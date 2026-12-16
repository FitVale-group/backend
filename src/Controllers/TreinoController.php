<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\AlunoRepository;
use FitVale\Repositories\ExercicioRepository;
use FitVale\Repositories\FichaRepository;
use FitVale\Repositories\ImagemRepository;
use FitVale\Repositories\TreinoRepository;
use FitVale\Services\ImagemService;
use FitVale\Services\TreinoPresenter;

final class TreinoController
{
    private const MAX_EXERCICIOS = 30;

    private TreinoRepository $treinos;

    public function __construct()
    {
        $this->treinos = new TreinoRepository();
    }

    /** GET /api/treinos — treinos do usuário logado */
    public function index(Request $request, array $params): Response
    {
        $user = $request->user;
        return Response::ok(array_map(
            static fn (array $t): array => TreinoPresenter::treino($t, $user),
            $this->treinos->listarPorAluno($user['id'])
        ));
    }

    /** GET /api/treinos/{id} — dono do treino ou qualquer instrutor */
    public function show(Request $request, array $params): Response
    {
        return Response::ok(TreinoPresenter::treino($this->carregar((int) $params['id'], $request), $request->user));
    }

    /**
     * POST /api/treinos  (multipart/form-data ou JSON)
     *   nomeTreino, grupoMuscular (opcional), observacoes, exercicios [{codExercicio, series, repeticoes, carga, descansoSeg}], foto (opcional)
     *   alunoId — só vale para instrutor; o aluno sempre cria o treino para si mesmo.
     */
    public function store(Request $request, array $params): Response
    {
        $user = $request->user;
        $v = new Validator();

        $nome = $v->string($request->input('nomeTreino'), 'nomeTreino', 'Nome do treino', 255);
        $observacoes = $v->string($request->input('observacoes'), 'observacoes', 'Observações', 1000, false);
        $exercicios = $this->lerExercicios($request, $v);

        if ($user['tipo'] === 'instrutor') {
            $alunoId = $v->int($request->input('alunoId'), 'alunoId', 'Aluno', 1, PHP_INT_MAX);
            $instrutorId = $user['id'];
        } else {
            $alunoId = $user['id'];
            $instrutorId = null;
        }
        $v->throwIfFailed();

        if ($user['tipo'] === 'instrutor') {
            $dono = (new AlunoRepository())->buscarPorId($alunoId);
            if ($dono === null || $dono['tipoUsuario'] !== 'aluno') {
                throw new HttpException(422, 'Aluno não encontrado.', ['alunoId' => 'Aluno não encontrado.']);
            }
        }

        $grupo = $this->grupoInformado($request, $exercicios);
        $imagemId = $this->salvarFoto($request);

        $id = $this->treinos->criar(
            [
                'nome' => $nome, 'grupo' => $grupo, 'observacoes' => $observacoes ?: null, 'alunoId' => $alunoId,
                'instrutorId' => $instrutorId, 'editorId' => $user['id'], 'imagemId' => $imagemId,
            ],
            $exercicios
        );

        // Treino emitido por instrutor encerra os pedidos de ficha pendentes desse aluno.
        if ($instrutorId !== null) {
            (new FichaRepository())->marcarAtendidas($alunoId, $instrutorId);
        }

        return Response::ok(['id' => $id], 201);
    }

    /**
     * POST|PUT /api/treinos/{id}
     * Instrutor: edita tudo. Aluno: edita tudo do que ele mesmo montou; no treino de um instrutor só muda nome/observações.
     */
    public function update(Request $request, array $params): Response
    {
        $user = $request->user;
        $treino = $this->carregar((int) $params['id'], $request);
        $permissoes = TreinoPresenter::treino($treino, $user)['permissoes'];

        $v = new Validator();
        $nome = $v->string($request->input('nomeTreino'), 'nomeTreino', 'Nome do treino', 255);
        $observacoes = $v->string($request->input('observacoes'), 'observacoes', 'Observações', 1000, false);

        $exercicios = null;
        if ($permissoes['editarExercicios'] && $request->input('exercicios') !== null) {
            $exercicios = $this->lerExercicios($request, $v);
        }
        $v->throwIfFailed();

        $grupo = $treino['grupoMuscular'];
        if ($exercicios !== null) {
            $grupo = $this->grupoInformado($request, $exercicios);
        } elseif ($request->input('grupoMuscular') !== null && $permissoes['editarExercicios']) {
            $grupo = trim((string) $request->input('grupoMuscular')) ?: $grupo;
        }

        $extra = [];
        if ($permissoes['editarExercicios']) {
            if ($request->file('foto') !== null) {
                $extra['imagemId'] = $this->salvarFoto($request);
            } elseif (filter_var($request->input('removerFoto', false), FILTER_VALIDATE_BOOLEAN)) {
                $extra['imagemId'] = null;
            }
        }

        $this->treinos->atualizar(
            (int) $treino['id'],
            ['nome' => $nome, 'grupo' => $grupo, 'observacoes' => $observacoes ?: null, 'editorId' => $user['id']],
            $exercicios,
            $extra
        );

        return Response::ok(TreinoPresenter::treino($this->treinos->buscar((int) $treino['id']), $user));
    }

    /** DELETE /api/treinos/{id} */
    public function destroy(Request $request, array $params): Response
    {
        $treino = $this->carregar((int) $params['id'], $request);
        if (!TreinoPresenter::treino($treino, $request->user)['permissoes']['excluir']) {
            throw HttpException::forbidden('Este treino foi montado por um instrutor. Peça a ele para removê-lo.');
        }
        $this->treinos->excluir((int) $treino['id']);
        return Response::ok(['removido' => true]);
    }

    /** @return array<string,mixed> treino, se o usuário puder acessá-lo */
    private function carregar(int $id, Request $request): array
    {
        $treino = $this->treinos->buscar($id);
        if ($treino === null) {
            throw HttpException::notFound('Treino não encontrado.');
        }
        if ($request->user['tipo'] !== 'instrutor' && (int) $treino['codAluno'] !== $request->user['id']) {
            throw HttpException::notFound('Treino não encontrado.');
        }
        return $treino;
    }

    /** @return list<array{codExercicio:int,nome:string,series:int,repeticoes:int,carga:float,descansoSeg:int}> */
    private function lerExercicios(Request $request, Validator $v): array
    {
        $in = $request->input('exercicios');
        if (is_string($in)) {
            $in = json_decode($in, true);
        }
        if (!is_array($in) || $in === []) {
            $v->fail('exercicios', 'Adicione pelo menos um exercício.');
            return [];
        }
        if (count($in) > self::MAX_EXERCICIOS) {
            $v->fail('exercicios', 'Máximo de ' . self::MAX_EXERCICIOS . ' exercícios por treino.');
            return [];
        }

        // O nome vem do catálogo do banco, nunca do cliente.
        $catalogo = (new ExercicioRepository())->buscarPorIds(
            array_values(array_unique(array_map(static fn ($e): int => (int) ($e['codExercicio'] ?? 0), $in)))
        );
        $out = [];
        foreach (array_values($in) as $i => $e) {
            $cod = (int) ($e['codExercicio'] ?? 0);
            if (!isset($catalogo[$cod])) {
                $v->fail("exercicios.$i", 'Exercício inválido.');
                continue;
            }
            $out[] = [
                'codExercicio' => $cod,
                'nome' => $catalogo[$cod]['nome'],
                'grupoMuscular' => $catalogo[$cod]['grupoMuscular'],
                'series' => $v->int($e['series'] ?? null, "exercicios.$i.series", 'Séries', 1, 99),
                'repeticoes' => $v->int($e['repeticoes'] ?? null, "exercicios.$i.repeticoes", 'Repetições', 1, 999),
                'carga' => $v->decimal($e['carga'] ?? 0, "exercicios.$i.carga", 'Carga', 0, 9999),
                'descansoSeg' => $v->int($e['descansoSeg'] ?? 60, "exercicios.$i.descansoSeg", 'Descanso', 0, 600),
            ];
        }
        return $out;
    }

    /** Usa o grupo informado; se vazio, monta a partir dos grupos dos exercícios (ex.: "Peito · Tríceps"). */
    private function grupoInformado(Request $request, array $exercicios): ?string
    {
        $informado = trim((string) $request->input('grupoMuscular', ''));
        if ($informado !== '') {
            return mb_substr($informado, 0, 255);
        }
        $grupos = array_values(array_unique(array_filter(array_map(static fn ($e) => $e['grupoMuscular'] ?? null, $exercicios))));
        return $grupos === [] ? null : implode(' · ', array_slice($grupos, 0, 3));
    }

    private function salvarFoto(Request $request): ?int
    {
        $foto = $request->file('foto');
        return $foto === null ? null : (new ImagemService(new ImagemRepository()))->salvar($foto);
    }
}
