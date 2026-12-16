<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\AlunoRepository;
use FitVale\Repositories\ChatRepository;
use FitVale\Services\Url;

/**
 * Chat guardado no servidor (o app consulta a cada poucos segundos).
 *  - direto:  aluno x instrutor ou instrutor x instrutor
 *  - sistema: cada aluno/instrutor tem um canal com a administração da FitVale
 *             (reclamações, dúvidas e avisos gerais); o administrador vê todos.
 */
final class ChatController
{
    private ChatRepository $chat;
    private AlunoRepository $alunos;

    public function __construct()
    {
        $this->chat = new ChatRepository();
        $this->alunos = new AlunoRepository();
    }

    /** GET /api/chat/conversas — conversas com última mensagem e não lidas */
    public function index(Request $request, array $params): Response
    {
        $eu = $request->user;
        if ($eu['tipo'] !== 'admin') {
            $this->canalSistema($eu['id']); // todo usuário sempre tem o canal "FitVale"
        }

        $canais = $this->chat->canaisDoUsuario($eu['id'], $eu['tipo']);
        $ids = array_map(static fn (array $c): int => (int) $c['idCanalChat'], $canais);
        $ultimas = $this->chat->ultimas($ids);
        $naoLidas = $this->chat->naoLidasPorCanal($ids, $eu['id'], $eu['tipo']);

        $lista = [];
        foreach ($canais as $c) {
            $id = (int) $c['idCanalChat'];
            // Administrador só lista canais em que já houve conversa.
            if ($eu['tipo'] === 'admin' && !isset($ultimas[$id])) {
                continue;
            }
            $lista[] = $this->present($c, $eu, $ultimas[$id] ?? null, $naoLidas[$id] ?? 0);
        }

        usort($lista, static fn (array $a, array $b): int => strcmp($b['ultimaEm'] ?? '', $a['ultimaEm'] ?? ''));
        return Response::ok($lista);
    }

    /** GET /api/chat/nao-lidas — total de mensagens não lidas (selo da aba) */
    public function naoLidas(Request $request, array $params): Response
    {
        return Response::ok(['total' => $this->chat->totalNaoLidas($request->user['id'], $request->user['tipo'])]);
    }

    /**
     * POST /api/chat/conversas { usuarioId } — abre (ou reaproveita) a conversa com outro usuário.
     * usuarioId = 0 abre o canal com a FitVale (sistema).
     */
    public function store(Request $request, array $params): Response
    {
        $v = new Validator();
        $outroId = $v->int($request->input('usuarioId', 0), 'usuarioId', 'Usuário', 0, PHP_INT_MAX);
        $v->throwIfFailed();
        $eu = $request->user;

        if ($eu['tipo'] === 'admin') {
            // Administrador abre o canal de sistema de um usuário específico.
            $alvo = $this->alunos->buscarPorId($outroId);
            if ($alvo === null || $alvo['tipoUsuario'] === 'admin') {
                throw HttpException::notFound('Usuário não encontrado.');
            }
            return Response::ok($this->present($this->canalSistema($outroId), $eu, null, 0));
        }

        if ($outroId === 0) {
            return Response::ok($this->present($this->canalSistema($eu['id']), $eu, null, 0));
        }
        if ($outroId === $eu['id']) {
            throw HttpException::badRequest('Você não pode conversar consigo mesmo.');
        }

        $outro = $this->alunos->buscarPorId($outroId);
        if ($outro === null) {
            throw HttpException::notFound('Usuário não encontrado.');
        }
        if ($outro['tipoUsuario'] === 'admin') {
            return Response::ok($this->present($this->canalSistema($eu['id']), $eu, null, 0));
        }
        if ($outro['tipoUsuario'] === 'aluno' && $eu['tipo'] === 'aluno') {
            throw HttpException::badRequest('A conversa deve envolver pelo menos um instrutor.');
        }

        // idPersonal = o instrutor (se os dois forem instrutores, o de menor id)
        [$personal, $usuario] = match (true) {
            $eu['tipo'] === 'instrutor' && $outro['tipoUsuario'] === 'aluno' => [$eu['id'], $outroId],
            $eu['tipo'] === 'aluno' => [$outroId, $eu['id']],
            default => [min($eu['id'], $outroId), max($eu['id'], $outroId)],
        };
        $canal = $this->chat->garantir('chat_' . min($eu['id'], $outroId) . '_' . max($eu['id'], $outroId), 'direto', $personal, $usuario);

        return Response::ok($this->present($canal, $eu, null, 0));
    }

    /** GET /api/chat/conversas/{id}/mensagens?depois=ID — histórico (ou só as novas) e marca como lidas */
    public function mensagens(Request $request, array $params): Response
    {
        $canal = $this->canalAcessivel((int) $params['id'], $request);
        $eu = $request->user;
        $msgs = $this->chat->mensagens((int) $canal['idCanalChat'], (int) $request->query('depois', 0));
        $this->chat->marcarLidas((int) $canal['idCanalChat'], $eu['id'], $eu['tipo']);

        return Response::ok(array_map(fn (array $m): array => self::mensagem($m, $eu['id']), $msgs));
    }

    /** POST /api/chat/conversas/{id}/mensagens { texto } */
    public function enviar(Request $request, array $params): Response
    {
        $canal = $this->canalAcessivel((int) $params['id'], $request);
        $v = new Validator();
        $texto = $v->string($request->input('texto'), 'texto', 'Mensagem', 1000);
        $v->throwIfFailed();

        $m = $this->chat->enviar((int) $canal['idCanalChat'], $request->user['id'], $texto);
        return Response::ok(self::mensagem($m, $request->user['id']), 201);
    }

    /** @return array<string,mixed> */
    private function canalSistema(int $usuarioId): array
    {
        return $this->chat->garantir('sistema_' . $usuarioId, 'sistema', null, $usuarioId);
    }

    /** @return array<string,mixed> canal, se o usuário participa dele */
    private function canalAcessivel(int $id, Request $request): array
    {
        $canal = $this->chat->buscarPorId($id);
        $eu = $request->user;
        $permitido = $canal !== null && (
            $canal['tipo'] === 'sistema'
                ? ($eu['tipo'] === 'admin' || (int) $canal['idUsuario'] === $eu['id'])
                : ((int) $canal['idPersonal'] === $eu['id'] || (int) $canal['idUsuario'] === $eu['id'])
        );
        if (!$permitido) {
            throw HttpException::notFound('Conversa não encontrada.');
        }
        return $canal;
    }

    /**
     * @param array<string,mixed> $canal
     * @param array{id:int,tipo:string} $eu
     * @param array<string,mixed>|null $ultima
     */
    private function present(array $canal, array $eu, ?array $ultima, int $naoLidas): array
    {
        if ($canal['tipo'] === 'sistema' && $eu['tipo'] !== 'admin') {
            $contato = [
                'id' => 0,
                'nome' => 'FitVale',
                'imagem' => Url::absolute('img/fitvale.png'),
                'tipo' => 'sistema',
                'descricao' => 'Avisos e atendimento da academia',
            ];
        } else {
            $outroId = $canal['tipo'] === 'sistema'
                ? (int) $canal['idUsuario']
                : ((int) $canal['idPersonal'] === $eu['id'] ? (int) $canal['idUsuario'] : (int) $canal['idPersonal']);
            $outro = $this->alunos->buscarPorId($outroId);
            $contato = [
                'id' => $outroId,
                'nome' => $outro['nome'] ?? 'Usuário removido',
                'imagem' => Url::profileImage($outro['imagem'] ?? null),
                'tipo' => $outro['tipoUsuario'] ?? 'aluno',
                'descricao' => null,
            ];
        }

        return [
            'id' => (int) $canal['idCanalChat'],
            'tipo' => $canal['tipo'],
            'contato' => $contato,
            'ultimaMensagem' => $ultima['texto'] ?? null,
            'ultimaEm' => $ultima['criadoEm'] ?? null,
            'naoLidas' => $naoLidas,
        ];
    }

    /** @param array<string,mixed> $m */
    private static function mensagem(array $m, int $meuId): array
    {
        return [
            'id' => (int) $m['id'],
            'remetenteId' => (int) $m['remetenteId'],
            'minha' => (int) $m['remetenteId'] === $meuId,
            'texto' => $m['texto'],
            'criadoEm' => $m['criadoEm'],
        ];
    }
}
