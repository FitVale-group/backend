<?php

declare(strict_types=1);

namespace FitVale\Controllers;

use FitVale\Core\HttpException;
use FitVale\Core\Request;
use FitVale\Core\Response;
use FitVale\Core\Validator;
use FitVale\Repositories\AlunoRepository;
use FitVale\Repositories\ImagemRepository;
use FitVale\Services\ImagemService;
use FitVale\Services\UsuarioPresenter;

final class UsuarioController
{
    private AlunoRepository $alunos;

    public function __construct()
    {
        $this->alunos = new AlunoRepository();
    }

    /** GET /api/me */
    public function me(Request $request, array $params): Response
    {
        return Response::ok(UsuarioPresenter::toArray($this->usuario($request)));
    }

    /** POST|PUT /api/me  { nome, telefone, endereco, dataNasc } */
    public function atualizar(Request $request, array $params): Response
    {
        $atual = $this->usuario($request);
        $v = new Validator();
        $nome = $v->string($request->input('nome'), 'nome', 'Nome', 100);
        $telefone = $v->string($request->input('telefone'), 'telefone', 'Telefone', 20, false);
        $endereco = $v->string($request->input('endereco'), 'endereco', 'Endereço', 100, false);
        $nasc = trim((string) $request->input('dataNasc', ''));
        if ($nasc !== '' && (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $nasc) || !checkdate((int) substr($nasc, 5, 2), (int) substr($nasc, 8, 2), (int) substr($nasc, 0, 4)))) {
            $v->fail('dataNasc', 'Data de nascimento inválida.');
        }
        $v->throwIfFailed();

        $this->alunos->atualizarPerfil((int) $atual['codAluno'], $nome, $telefone ?: null, $endereco ?: null, $nasc ?: null);
        return Response::ok(UsuarioPresenter::toArray($this->usuario($request)));
    }

    /** POST /api/me/senha  { senhaAtual, novaSenha } */
    public function trocarSenha(Request $request, array $params): Response
    {
        $atual = $this->usuario($request);
        $v = new Validator();
        $senhaAtual = $v->string($request->input('senhaAtual'), 'senhaAtual', 'Senha atual', 255);
        $nova = $v->string($request->input('novaSenha'), 'novaSenha', 'Nova senha', 255);
        if ($nova !== '' && mb_strlen($nova) < 4) {
            $v->fail('novaSenha', 'A nova senha deve ter pelo menos 4 caracteres.');
        }
        $v->throwIfFailed();

        if (!password_verify($senhaAtual, (string) $atual['senha'])) {
            throw new HttpException(422, 'A senha atual está incorreta.', ['senhaAtual' => 'A senha atual está incorreta.']);
        }
        $this->alunos->atualizarSenha((int) $atual['codAluno'], password_hash($nova, PASSWORD_BCRYPT));
        return Response::ok(['alterada' => true]);
    }

    /** POST /api/me/foto  (multipart, campo "foto") */
    public function foto(Request $request, array $params): Response
    {
        $atual = $this->usuario($request);
        $arquivo = $request->file('foto');
        if ($arquivo === null) {
            throw new HttpException(422, 'Envie uma imagem.', ['foto' => 'Envie uma imagem.']);
        }
        $id = (new ImagemService(new ImagemRepository()))->salvar($arquivo);
        $this->alunos->atualizarImagem((int) $atual['codAluno'], 'upload:' . $id);
        return Response::ok(UsuarioPresenter::toArray($this->usuario($request)));
    }

    /** GET /api/instrutores */
    public function instrutores(Request $request, array $params): Response
    {
        return Response::ok(array_map(UsuarioPresenter::toArray(...), $this->alunos->listarInstrutores()));
    }

    /** @return array<string,mixed> */
    private function usuario(Request $request): array
    {
        $aluno = $this->alunos->buscarPorId($request->user['id']);
        if ($aluno === null) {
            throw HttpException::unauthorized('Usuário não existe mais. Faça login novamente.');
        }
        return $aluno;
    }
}
