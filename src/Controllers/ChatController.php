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
 * As mensagens trafegam pelo PubNub; o servidor só guarda QUEM conversa com QUEM
 * (um canal por par instrutor/aluno), para as duas pontas acharem o mesmo canal.
 */
final class ChatController
{
    private ChatRepository $canais;

    public function __construct()
    {
        $this->canais = new ChatRepository();
    }

    /** GET /api/chat/conversas */
    public function index(Request $request, array $params): Response
    {
        return Response::ok(array_map(
            static fn (array $c): array => self::present($c['idCanalChat'], $c['nomeCanal'], $c),
            $this->canais->listarDoUsuario($request->user['id'])
        ));
    }

    /** POST /api/chat/conversas  { usuarioId } — abre (ou reaproveita) a conversa com outro usuário */
    public function store(Request $request, array $params): Response
    {
        $v = new Validator();
        $outroId = $v->int($request->input('usuarioId'), 'usuarioId', 'Usuário', 1, PHP_INT_MAX);
        $v->throwIfFailed();

        $eu = $request->user;
        if ($outroId === $eu['id']) {
            throw HttpException::badRequest('Você não pode conversar consigo mesmo.');
        }

        $outro = (new AlunoRepository())->buscarPorId($outroId);
        if ($outro === null) {
            throw HttpException::notFound('Usuário não encontrado.');
        }
        if ($outro['tipoUsuario'] === $eu['tipo']) {
            throw HttpException::badRequest('A conversa deve ser entre um aluno e um instrutor.');
        }

        [$instrutorId, $alunoId] = $eu['tipo'] === 'instrutor' ? [$eu['id'], $outroId] : [$outroId, $eu['id']];
        $nomeCanal = 'chat_' . min($eu['id'], $outroId) . '_' . max($eu['id'], $outroId);

        $canal = $this->canais->buscarPorNome($nomeCanal);
        if ($canal === null) {
            try {
                $this->canais->criar($nomeCanal, $instrutorId, $alunoId);
            } catch (\PDOException $e) {
                // Duas pessoas abriram a conversa ao mesmo tempo: o canal já existe, seguimos.
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
            }
            $canal = $this->canais->buscarPorNome($nomeCanal);
        }

        return Response::ok(self::present($canal['idCanalChat'], $nomeCanal, [
            'codAluno' => $outro['codAluno'],
            'nome' => $outro['nome'],
            'imagem' => $outro['imagem'],
            'tipoUsuario' => $outro['tipoUsuario'],
        ]));
    }

    /** @param array<string,mixed> $contato */
    private static function present(mixed $id, string $nomeCanal, array $contato): array
    {
        return [
            'id' => (int) $id,
            'canal' => $nomeCanal,
            'contato' => [
                'id' => (int) $contato['codAluno'],
                'nome' => $contato['nome'],
                'imagem' => Url::profileImage($contato['imagem']),
                'tipo' => $contato['tipoUsuario'],
            ],
        ];
    }
}
