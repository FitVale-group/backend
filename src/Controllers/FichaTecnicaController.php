<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\AlunoRepository;
use FitVale\Repositories\ChatRepository;
use FitVale\Repositories\FichaRepository;
use FitVale\Services\Url;

/**
 * Pedido de treino: o aluno responde a ficha técnica (status "aberta"), um instrutor assume
 * ("em_atendimento", abrindo o chat com o aluno) e, ao emitir o treino, o pedido fica "atendida".
 */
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
            'objetivos' => $f['objetivos'],
            'status' => $f['status'],
            'instrutorId' => $f['instrutorId'] !== null ? (int) $f['instrutorId'] : null,
            'instrutorNome' => $f['instrutorNome'],
            'preferidoId' => $f['preferidoId'] !== null ? (int) $f['preferidoId'] : null,
            'preferidoNome' => $f['preferidoNome'],
        ], $this->fichas->listarSolicitacoes()));
    }

    /** GET /api/fichas-tecnicas/aluno/{alunoId} — ficha mais recente de um aluno (instrutor) */
    public function showByAluno(Request $request, array $params): Response
    {
        $ficha = $this->fichas->ultimaDoAluno((int) $params['alunoId']);
        if ($ficha === null) {
            throw HttpException::notFound('Este aluno ainda não preencheu a ficha técnica.');
        }
        return Response::ok(self::present($ficha));
    }

    /** GET /api/fichas-tecnicas/minha — último pedido do aluno logado (ou null) */
    public function minha(Request $request, array $params): Response
    {
        $ficha = $this->fichas->ultimaDoAluno($request->user['id']);
        return Response::ok($ficha !== null ? self::present($ficha) : null);
    }

    /** POST /api/fichas-tecnicas — aluno envia a ficha (opcional: preferidoId = instrutor de preferência) */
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

        $preferidoId = null;
        $pref = $request->input('preferidoId');
        if ($pref !== null && $pref !== '' && (int) $pref > 0) {
            $instrutor = (new AlunoRepository())->buscarPorId((int) $pref);
            if ($instrutor === null || $instrutor['tipoUsuario'] !== 'instrutor') {
                $v->fail('preferidoId', 'Instrutor não encontrado.');
            } else {
                $preferidoId = (int) $pref;
            }
        }
        $v->throwIfFailed();

        $id = $this->fichas->criar($request->user['id'], $dados, $preferidoId);
        return Response::ok(['id' => $id], 201);
    }

    /** POST /api/fichas-tecnicas/{id}/assumir — instrutor assume o pedido e abre o chat com o aluno */
    public function assumir(Request $request, array $params): Response
    {
        $ficha = $this->fichas->buscar((int) $params['id']);
        if ($ficha === null) {
            throw HttpException::notFound('Pedido não encontrado.');
        }
        $instrutorId = $request->user['id'];

        if ($ficha['status'] === 'aberta') {
            if (!$this->fichas->assumir((int) $ficha['codFicha'], $instrutorId)) {
                throw new HttpException(409, 'Outro instrutor acabou de assumir este pedido.');
            }
            $chat = new ChatRepository();
            $alunoId = (int) $ficha['alunoId'];
            $canal = $chat->garantir('chat_' . min($instrutorId, $alunoId) . '_' . max($instrutorId, $alunoId), 'direto', $instrutorId, $alunoId);
            $eu = (new AlunoRepository())->buscarPorId($instrutorId);
            $chat->enviar(
                (int) $canal['idCanalChat'],
                $instrutorId,
                'Olá! Sou ' . $eu['nome'] . ' e vou montar o seu treino. Se tiver qualquer dúvida, é só falar por aqui.'
            );
        } elseif ((int) $ficha['instrutorId'] !== $instrutorId) {
            throw new HttpException(409, 'Este pedido já está com outro instrutor. Você ainda pode editar os treinos do aluno.');
        }

        return Response::ok(self::present($this->fichas->buscar((int) $ficha['codFicha'])));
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
            'status' => $f['status'],
            'instrutor' => $f['instrutorId'] !== null ? [
                'id' => (int) $f['instrutorId'],
                'nome' => $f['instrutorNome'],
                'imagem' => Url::profileImage($f['instrutorImagem']),
            ] : null,
            'preferidoId' => $f['preferidoId'] !== null ? (int) $f['preferidoId'] : null,
            'preferidoNome' => $f['preferidoNome'],
        ];
    }
}
