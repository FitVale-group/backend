<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\Database;
use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\AlunoRepository;
use FitVale\Repositories\ChatRepository;
use FitVale\Repositories\FeedbackRepository;
use FitVale\Repositories\PagamentoRepository;
use FitVale\Services\PagamentoService;
use FitVale\Services\Url;

/** Área da administração da academia (tipo de usuário "admin"). */
final class AdminController
{
    /** GET /api/admin/resumo */
    public function resumo(Request $request, array $params): Response
    {
        $contagem = ['pago' => 0, 'pendente' => 0, 'vencido' => 0];
        foreach ($this->alunosComStatus('') as $a) {
            $contagem[$a['statusPagamento']]++;
        }
        $pdo = Database::pdo();
        $feedbacks = (int) $pdo->query('SELECT COUNT(*) FROM feedback')->fetchColumn();
        $abertas = (int) $pdo->query("SELECT COUNT(*) FROM ficha_tecnica WHERE status = 'aberta'")->fetchColumn();
        $instrutores = (int) $pdo->query("SELECT COUNT(*) FROM aluno WHERE tipoUsuario = 'instrutor'")->fetchColumn();

        return Response::ok([
            'alunos' => array_sum($contagem),
            'instrutores' => $instrutores,
            'pagamentos' => $contagem,
            'feedbacks' => $feedbacks,
            'pedidosAbertos' => $abertas,
            'mensagensNaoLidas' => (new ChatRepository())->totalNaoLidas($request->user['id'], 'admin'),
        ]);
    }

    /** GET /api/admin/alunos?status=pago|pendente|vencido&busca= */
    public function alunos(Request $request, array $params): Response
    {
        $status = (string) $request->query('status', '');
        $lista = $this->alunosComStatus(trim((string) $request->query('busca', '')));
        if (in_array($status, ['pago', 'pendente', 'vencido'], true)) {
            $lista = array_values(array_filter($lista, static fn (array $a): bool => $a['statusPagamento'] === $status));
        }
        return Response::ok($lista);
    }

    /** Acha o aluno dono do código de pagamento de hoje (o admin nunca vê o código, só digita o que o aluno informa). */
    private function alunoDoCodigo(Request $request): array
    {
        $codigo = (string) $request->input('codigo', '');
        $id = PagamentoService::idDoCodigoDeHoje($codigo) ?? 0;
        $aluno = $id > 0 ? (new AlunoRepository())->buscarPorId($id) : null;
        if ($aluno === null || $aluno['tipoUsuario'] !== 'aluno') {
            throw HttpException::notFound('Código inválido ou de outro dia. Peça para o aluno abrir a aba Mensalidade e informar o código atual.');
        }
        return $aluno;
    }

    /** POST /api/admin/pagamentos/consultar { codigo } — mostra de quem é o código, antes de confirmar */
    public function consultarCodigo(Request $request, array $params): Response
    {
        $aluno = (new PagamentoService(new AlunoRepository()))->sincronizar($this->alunoDoCodigo($request));
        return Response::ok($this->apresentar($aluno));
    }

    /** POST /api/admin/pagamentos { codigo } — dá o "ok" na mensalidade do aluno dono do código */
    public function confirmarPagamento(Request $request, array $params): Response
    {
        $alunos = new AlunoRepository();
        $aluno = $this->alunoDoCodigo($request);
        $id = (int) $aluno['codAluno'];

        $hoje = date('Y-m-d');
        if (($aluno['pagamentoData'] ?? null) === $hoje) {
            throw new HttpException(409, 'O pagamento de hoje deste aluno já foi confirmado.');
        }

        (new PagamentoRepository())->criar($id, date('Y-m'), $hoje, $request->user['id']);
        $alunos->registrarPagamento($id, $hoje);

        return Response::ok($this->apresentar($alunos->buscarPorId($id)), 201);
    }

    /** GET /api/admin/feedbacks */
    public function feedbacks(Request $request, array $params): Response
    {
        return Response::ok(array_map(static fn (array $f): array => [
            'id' => (int) $f['codFeedback'],
            'nome' => $f['nome'] ?? 'Aluno removido',
            'mensagem' => $f['mensagem'],
            'estrelas' => (int) $f['estrelas'],
            'permiteExibir' => (bool) $f['permiteExibir'],
            'oculto' => (bool) $f['oculto'],
            'criadoEm' => $f['criadoEm'],
        ], (new FeedbackRepository())->todos()));
    }

    /** POST /api/admin/feedbacks/{id}/visibilidade { oculto } */
    public function visibilidadeFeedback(Request $request, array $params): Response
    {
        $oculto = filter_var($request->input('oculto', true), FILTER_VALIDATE_BOOLEAN);
        if (!(new FeedbackRepository())->definirOculto((int) $params['id'], $oculto)) {
            throw HttpException::notFound('Feedback não encontrado.');
        }
        return Response::ok(['oculto' => $oculto]);
    }

    /** POST /api/admin/avisos { texto } — aviso geral: cai no canal "FitVale" de todos os usuários */
    public function aviso(Request $request, array $params): Response
    {
        $v = new Validator();
        $texto = $v->string($request->input('texto'), 'texto', 'Aviso', 1000);
        $v->throwIfFailed();

        $chat = new ChatRepository();
        $pdo = Database::pdo();
        $pdo->beginTransaction();
        try {
            $ids = (new AlunoRepository())->idsUsuarios();
            foreach ($ids as $uid) {
                $canal = $chat->garantir('sistema_' . $uid, 'sistema', null, $uid);
                $chat->enviar((int) $canal['idCanalChat'], $request->user['id'], $texto);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
        return Response::ok(['destinatarios' => count($ids)], 201);
    }

    /** @return list<array<string,mixed>> */
    private function alunosComStatus(string $busca): array
    {
        $alunos = new AlunoRepository();
        $servico = new PagamentoService($alunos);
        $out = [];
        foreach ($alunos->listarAlunos($busca) as $a) {
            $out[] = $this->apresentar($servico->sincronizar($a));
        }
        return $out;
    }

    /** @param array<string,mixed> $a */
    private function apresentar(array $a): array
    {
        $data = $a['pagamentoData'] ?: null;
        return [
            'id' => (int) $a['codAluno'],
            'nome' => $a['nome'],
            'email' => $a['email'],
            'imagem' => Url::profileImage($a['imagem']),
            'statusPagamento' => PagamentoService::calcularStatus($data, (string) $a['statusPagamento']),
            'pagamentoData' => $data,
            'proximoVencimento' => PagamentoService::proximoVencimento($data),
            'diasDesdePagamento' => $data !== null ? PagamentoService::diasDesde($data) : null,
        ];
    }
}
