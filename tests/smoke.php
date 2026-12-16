<?php

declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo'); // mesmo fuso do servidor

/**
 * Teste de fumaça da API (roda contra um servidor já no ar com o banco de exemplo).
 *   php tests/smoke.php http://localhost:8080
 */
$base = rtrim($argv[1] ?? 'http://localhost:8080', '/');
$falhas = 0;
$total = 0;

function http(string $method, string $url, ?string $token = null, mixed $body = null, ?string $multipartFile = null): array
{
    $headers = ['Accept: application/json'];
    if ($token) {
        $headers[] = "Authorization: Bearer $token";
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HEADER => true, CURLOPT_TIMEOUT => 30]);
    if ($body !== null) {
        if ($multipartFile !== null) {
            $body['foto'] = new CURLFile($multipartFile, 'image/png', 'foto.png');
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        } else {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $raw = (string) curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $hsize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $content = substr($raw, $hsize);
    return ['status' => $status, 'json' => json_decode($content, true), 'raw' => $content, 'headers' => substr($raw, 0, $hsize)];
}

function check(string $nome, bool $ok, string $detalhe = ''): void
{
    global $falhas, $total;
    $total++;
    if (!$ok) {
        $falhas++;
    }
    echo ($ok ? "  ok   " : "  FALHA ") . $nome . ($ok ? '' : "  -> $detalhe") . "\n";
}

function login(string $base, string $user, string $senha = '1234'): array
{
    return http('POST', "$base/api/auth/login", null, ['email' => $user, 'senha' => $senha]);
}

echo "== Básico\n";
$r = http('GET', "$base/api/health");
check('health responde 200 e banco ok', $r['status'] === 200 && ($r['json']['database'] ?? '') === 'ok', $r['raw']);
$r = http('GET', "$base/api/nao-existe");
check('rota inexistente = 404 em JSON', $r['status'] === 404 && ($r['json']['success'] ?? null) === false);
check('sem token = 401', http('GET', "$base/api/me")['status'] === 401);

echo "== Login\n";
check('senha errada = 401', login($base, 'vg', 'errada')['status'] === 401);
$r = login($base, 'vg');
check('login aluno ok', $r['status'] === 200 && !empty($r['json']['data']['token']), $r['raw']);
check('resposta não vaza senha', !str_contains($r['raw'], '$2y$'));
check('usuário não carrega o código de pagamento', !array_key_exists('codigo', $r['json']['data']['usuario']), $r['raw']);
$aluno = $r['json']['data']['token'];
$r = login($base, 'kr');
check('login instrutor ok', $r['json']['data']['usuario']['tipo'] === 'instrutor');
$instrutor = $r['json']['data']['token'];
$instrutor2 = login($base, 'ml')['json']['data']['token'];
$r = login($base, 'admin');
check('login admin ok', $r['status'] === 200 && $r['json']['data']['usuario']['tipo'] === 'admin', $r['raw']);
$admin = $r['json']['data']['token'];
$r = login($base, 'af');
check('40 dias sem pagar = pendente (entra)', $r['status'] === 200 && $r['json']['data']['usuario']['statusPagamento'] === 'pendente');
$aluno2 = $r['json']['data']['token'];
check('token adulterado = 401', http('GET', "$base/api/me", $aluno . 'x')['status'] === 401);

echo "== Perfil\n";
$r = http('GET', "$base/api/me", $aluno);
check('/me traz imagem absoluta', str_starts_with($r['json']['data']['imagem'] ?? '', 'http'));
$r = http('POST', "$base/api/me", $aluno, ['nome' => 'Vitor G. Soares', 'telefone' => '1199999', 'endereco' => 'Rua A', 'dataNasc' => '2006-08-09']);
check('atualiza dados do perfil', $r['status'] === 200 && $r['json']['data']['nome'] === 'Vitor G. Soares' && $r['json']['data']['telefone'] === '1199999', $r['raw']);
check('data inválida = 422', http('POST', "$base/api/me", $aluno, ['nome' => 'X', 'dataNasc' => '2006-13-45'])['status'] === 422);
check('senha atual errada = 422', http('POST', "$base/api/me/senha", $aluno, ['senhaAtual' => 'zzzz', 'novaSenha' => '5678'])['status'] === 422);
check('troca de senha', http('POST', "$base/api/me/senha", $aluno, ['senhaAtual' => '1234', 'novaSenha' => '5678'])['status'] === 200);
check('login com a senha nova', login($base, 'vg', '5678')['status'] === 200);
http('POST', "$base/api/me/senha", $aluno, ['senhaAtual' => '5678', 'novaSenha' => '1234']);
$png = sys_get_temp_dir() . '/fitvale-foto.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
$r = http('POST', "$base/api/me/foto", $aluno2, [], $png);
check('troca a foto do perfil', $r['status'] === 200 && str_contains($r['json']['data']['imagem'] ?? '', '/api/imagens/'), $r['raw']);
check('instrutores (2)', count(http('GET', "$base/api/instrutores", $aluno)['json']['data'] ?? []) === 2);
$r = http('GET', "$base/api/exercicios", $aluno);
check('exercícios com unidade e descrição', ($r['json']['data'][0]['unidade'] ?? '') !== '' && array_key_exists('descricao', $r['json']['data'][0]), $r['raw']);

echo "== Detalhe do exercício\n";
$r = http('GET', "$base/api/exercicios/1", $aluno);
check('detalhe: passos, dica, avançado e nível', $r['status'] === 200 && count($r['json']['data']['passos']) === 3 && $r['json']['data']['dica'] === 'Comece leve.' && $r['json']['data']['nivel'] === 'intermediario' && !empty($r['json']['data']['avancado']), $r['raw']);
check('detalhe: sem vídeo próprio abre busca no YouTube', str_contains($r['json']['data']['videoUrl'], 'youtube.com/results') && $r['json']['data']['videoProprio'] === false, $r['raw']);
check('foto achada pelo nome do arquivo (supino-reto-com-barra.png)', str_ends_with((string) $r['json']['data']['imagemUrl'], 'img/exercicios/supino-reto-com-barra.png'), $r['raw']);
$r = http('GET', "$base/api/exercicios/2", $aluno);
check('exercício sem arquivo de foto fica sem imagem', $r['status'] === 200 && $r['json']['data']['imagemUrl'] === null, $r['raw']);
check('exercício inexistente = 404', http('GET', "$base/api/exercicios/999", $aluno)['status'] === 404);

echo "== Treinos pré-montados (modelos)\n";
$r = http('GET', "$base/api/modelos", $aluno);
check('lista de modelos', count($r['json']['data'] ?? []) === 2 && $r['json']['data'][0]['totalExercicios'] === 3, $r['raw']);
$r = http('GET', "$base/api/modelos/1", $aluno);
check('modelo com 2 dias e exercícios', count($r['json']['data']['dias'] ?? []) === 2 && count($r['json']['data']['dias'][0]['exercicios']) === 2, $r['raw']);
check('modelo inexistente = 404', http('GET', "$base/api/modelos/99", $aluno)['status'] === 404);
$r = http('POST', "$base/api/modelos/1/adotar", $aluno2);
check('aluno adota modelo (cria 2 treinos)', $r['status'] === 201 && count($r['json']['data']['treinoIds']) === 2, $r['raw']);
$r = http('GET', "$base/api/treinos", $aluno2);
check('treinos adotados aparecem na conta do aluno', count($r['json']['data']) === 2 && $r['json']['data'][0]['origem'] === 'aluno', $r['raw']);
$tAdotado = $r['json']['data'][0]['id'];
check('admin não adota modelo (403)', http('POST', "$base/api/modelos/1/adotar", $admin)['status'] === 403);

echo "== Treinos\n";
$r = http('GET', "$base/api/treinos", $aluno);
$t = $r['json']['data'][0] ?? [];
check('aluno vê treino do instrutor com 2 exercícios', ($t['totalExercicios'] ?? 0) === 2 && $t['origem'] === 'instrutor', $r['raw']);
check('treino do instrutor: aluno só renomeia', $t['permissoes']['editarExercicios'] === false && $t['permissoes']['excluir'] === false);
$tInstrutor = $t['id'];
check('treino sem exercícios = 422', http('POST', "$base/api/treinos", $aluno, ['nomeTreino' => 'B', 'exercicios' => []])['status'] === 422);
check('exercício inexistente = 422', http('POST', "$base/api/treinos", $aluno, ['nomeTreino' => 'B', 'exercicios' => [['codExercicio' => 999, 'series' => 3, 'repeticoes' => 10]]])['status'] === 422);
$r = http('POST', "$base/api/treinos", $aluno, ['nomeTreino' => 'Meu treino', 'alunoId' => 9, 'observacoes' => 'Foco', 'exercicios' => [['codExercicio' => 1, 'series' => '3', 'repeticoes' => '10', 'carga' => '12,5'], ['codExercicio' => 3, 'series' => 3, 'repeticoes' => 10]]]);
check('aluno cria treino para si (ignora alunoId)', $r['status'] === 201, $r['raw']);
$meu = $r['json']['data']['id'];
$r = http('GET', "$base/api/treinos/$meu", $aluno);
check('detalhe: carga 12.5, grupo automático e permissões', $r['json']['data']['exercicios'][0]['carga'] === 12.5 && $r['json']['data']['grupoMuscular'] === 'Peito · Costas' && $r['json']['data']['permissoes']['excluir'] === true, $r['raw']);
check('aluno não vê treino de outro aluno (404)', http('GET', "$base/api/treinos/$meu", $aluno2)['status'] === 404);
$r = http('POST', "$base/api/treinos/$meu", $aluno, ['nomeTreino' => 'Peito e costas', 'exercicios' => [['codExercicio' => 2, 'series' => 4, 'repeticoes' => 8, 'carga' => 20]]]);
check('aluno edita o próprio treino', $r['status'] === 200 && $r['json']['data']['nome'] === 'Peito e costas' && count($r['json']['data']['exercicios']) === 1, $r['raw']);
$r = http('POST', "$base/api/treinos/$tInstrutor", $aluno, ['nomeTreino' => 'Meu A', 'exercicios' => [['codExercicio' => 3, 'series' => 1, 'repeticoes' => 1]]]);
check('aluno renomeia treino do instrutor sem mexer nos exercícios', $r['status'] === 200 && $r['json']['data']['nome'] === 'Meu A' && count($r['json']['data']['exercicios']) === 2, $r['raw']);
check('aluno não exclui treino do instrutor (403)', http('DELETE', "$base/api/treinos/$tInstrutor", $aluno)['status'] === 403);
$r = http('POST', "$base/api/treinos/$tInstrutor", $instrutor2, ['nomeTreino' => 'A reforçado', 'exercicios' => [['codExercicio' => 1, 'series' => 5, 'repeticoes' => 5, 'carga' => 50], ['codExercicio' => 4, 'series' => 3, 'repeticoes' => 12]]]);
check('OUTRO instrutor edita o treino', $r['status'] === 200 && $r['json']['data']['editadoPor'] === 'Murilo' && count($r['json']['data']['exercicios']) === 2, $r['raw']);
check('instrutor sem alunoId = 422', http('POST', "$base/api/treinos", $instrutor, ['nomeTreino' => 'C', 'exercicios' => [['codExercicio' => 2, 'series' => 3, 'repeticoes' => 10]]])['status'] === 422);
$r = http('POST', "$base/api/treinos", $instrutor, ['nomeTreino' => 'C', 'alunoId' => '1', 'exercicios' => json_encode([['codExercicio' => 2, 'series' => 3, 'repeticoes' => 10, 'carga' => 20]])], $png);
check('instrutor cria treino com foto (multipart)', $r['status'] === 201, $r['raw']);
$r = http('GET', "$base/api/treinos", $aluno);
$ultimo = end($r['json']['data']);
$img = http('GET', $ultimo['imagemUrl'] ?? "$base/api/imagens/0");
check('foto do treino servida como image/png', $img['status'] === 200 && str_contains($img['headers'], 'image/png'), $img['headers']);
check('instrutor não cria treino para instrutor (422)', http('POST', "$base/api/treinos", $instrutor, ['nomeTreino' => 'D', 'alunoId' => 2, 'exercicios' => [['codExercicio' => 2, 'series' => 3, 'repeticoes' => 10]]])['status'] === 422);
check('aluno exclui o próprio treino', http('DELETE', "$base/api/treinos/$meu", $aluno)['status'] === 200 && http('GET', "$base/api/treinos/$meu", $aluno)['status'] === 404);
$r = http('GET', "$base/api/alunos", $instrutor);
check('instrutor lista alunos (3)', count($r['json']['data'] ?? []) === 3, $r['raw']);
check('aluno não lista alunos (403)', http('GET', "$base/api/alunos", $aluno)['status'] === 403);
$r = http('GET', "$base/api/alunos/10/treinos", $instrutor);
check('instrutor vê treinos de um aluno', $r['status'] === 200 && count($r['json']['data']['treinos']) === 2, $r['raw']);

echo "== Pedido de treino (ficha técnica)\n";
$form = ['altura' => '1,76', 'peso' => '76', 'objetivos' => 'Hipertrofia', 'diasTreino' => '4 dias', 'experiencia' => 'Intermediário', 'comentarios' => 'OK'];
check('ficha incompleta = 422', http('POST', "$base/api/fichas-tecnicas", $aluno2, ['altura' => '1'])['status'] === 422);
check('instrutor não envia ficha (403)', http('POST', "$base/api/fichas-tecnicas", $instrutor, $form)['status'] === 403);
check('instrutor preferido inválido = 422', http('POST', "$base/api/fichas-tecnicas", $aluno2, $form + ['preferidoId' => 10])['status'] === 422);
$r = http('POST', "$base/api/fichas-tecnicas", $aluno2, $form + ['preferidoId' => 2]);
check('aluno pede treino (preferindo o instrutor 2)', $r['status'] === 201, $r['raw']);
$fichaId = $r['json']['data']['id'];
$r = http('GET', "$base/api/fichas-tecnicas/minha", $aluno2);
check('/minha: status aberta e sem instrutor', $r['json']['data']['status'] === 'aberta' && $r['json']['data']['instrutor'] === null && $r['json']['data']['preferidoNome'] === 'Kauã Moledo', $r['raw']);
check('aluno não lista solicitações (403)', http('GET', "$base/api/fichas-tecnicas", $aluno)['status'] === 403);
$r = http('GET', "$base/api/fichas-tecnicas", $instrutor);
check('instrutor lista solicitações (aberta primeiro)', $r['json']['data'][0]['status'] === 'aberta' && $r['json']['data'][0]['alunoId'] === 10, $r['raw']);
$r = http('POST', "$base/api/fichas-tecnicas/$fichaId/assumir", $instrutor);
check('instrutor assume o pedido', $r['status'] === 200 && $r['json']['data']['status'] === 'em_atendimento' && $r['json']['data']['instrutor']['nome'] === 'Kauã Moledo', $r['raw']);
check('outro instrutor não assume (409)', http('POST', "$base/api/fichas-tecnicas/$fichaId/assumir", $instrutor2)['status'] === 409);
$r = http('GET', "$base/api/chat/conversas", $aluno2);
$conv = array_values(array_filter($r['json']['data'], fn ($c) => $c['tipo'] === 'direto'));
check('chat com o instrutor abriu sozinho com mensagem de boas-vindas', count($conv) === 1 && $conv[0]['naoLidas'] === 1 && str_contains($conv[0]['ultimaMensagem'], 'montar o seu treino'), $r['raw']);
$r = http('POST', "$base/api/treinos", $instrutor, ['nomeTreino' => 'Plano inicial', 'alunoId' => 10, 'exercicios' => [['codExercicio' => 4, 'series' => 3, 'repeticoes' => 12]]]);
check('instrutor emite o treino', $r['status'] === 201);
check('pedido fica atendido', http('GET', "$base/api/fichas-tecnicas/minha", $aluno2)['json']['data']['status'] === 'atendida');
check('instrutor abre ficha do aluno', (http('GET', "$base/api/fichas-tecnicas/aluno/10", $instrutor)['json']['data']['objetivos'] ?? '') === 'Hipertrofia');

echo "== Pagamentos (administração)\n";
$r = http('GET', "$base/api/pagamentos/status", $aluno);
check('aluno: pago, código, próximo vencimento e histórico', $r['json']['data']['status'] === 'pago' && preg_match('/^\d{6}$/', $r['json']['data']['codigo']) === 1 && $r['json']['data']['proximoVencimento'] === date('Y-m-d', strtotime('+25 days')), $r['raw']);
check('instrutor não vê pagamento (403)', http('GET', "$base/api/pagamentos/status", $instrutor)['status'] === 403);
check('aluno não acessa o admin (403)', http('GET', "$base/api/admin/resumo", $aluno)['status'] === 403);
$r = http('GET', "$base/api/admin/resumo", $admin);
check('resumo do admin', $r['status'] === 200 && $r['json']['data']['alunos'] === 3 && $r['json']['data']['pagamentos']['vencido'] === 1 && $r['json']['data']['pagamentos']['pendente'] === 1, $r['raw']);
$r = http('GET', "$base/api/admin/alunos?status=vencido", $admin);
check('filtro de vencidos', count($r['json']['data']) === 1 && $r['json']['data'][0]['nome'] === 'Geovanna', $r['raw']);
check('admin não recebe o código dos alunos', !str_contains($r['raw'], 'codigo'), $r['raw']);
$r = login($base, 'gp');
check('aluno vencido consegue entrar (para ver o código e pagar)', $r['status'] === 200 && $r['json']['data']['usuario']['statusPagamento'] === 'vencido', $r['raw']);
$tokenGp = $r['json']['data']['token'];
$codigoGp = http('GET', "$base/api/pagamentos/status", $tokenGp)['json']['data']['codigo'];
$codigoVg = http('GET', "$base/api/pagamentos/status", $aluno)['json']['data']['codigo'];
check('cada aluno tem um código diferente', $codigoGp !== $codigoVg);
check('o código do mesmo aluno é estável no dia', http('GET', "$base/api/pagamentos/status", $tokenGp)['json']['data']['codigo'] === $codigoGp);
check('código inválido = 404', http('POST', "$base/api/admin/pagamentos", $admin, ['codigo' => '000000'])['status'] === 404);
check('código com tamanho errado = 404', http('POST', "$base/api/admin/pagamentos", $admin, ['codigo' => '12'])['status'] === 404);
check('aluno não consulta código (403)', http('POST', "$base/api/admin/pagamentos/consultar", $aluno, ['codigo' => $codigoGp])['status'] === 403);
$r = http('POST', "$base/api/admin/pagamentos/consultar", $admin, ['codigo' => substr($codigoGp, 0, 3) . ' ' . substr($codigoGp, 3)]);
check('admin consulta o código e vê só o nome do aluno', $r['status'] === 200 && $r['json']['data']['nome'] === 'Geovanna' && $r['json']['data']['statusPagamento'] === 'vencido', $r['raw']);
$r = http('POST', "$base/api/admin/pagamentos", $admin, ['codigo' => $codigoGp]);
check('admin confirma pagamento pelo código', $r['status'] === 201 && $r['json']['data']['statusPagamento'] === 'pago' && $r['json']['data']['diasDesdePagamento'] === 0, $r['raw']);
check('confirmar de novo no mesmo dia = 409', http('POST', "$base/api/admin/pagamentos", $admin, ['codigo' => $codigoGp])['status'] === 409);
check('histórico do aluno tem o mês pago', (http('GET', "$base/api/pagamentos/status", $tokenGp)['json']['data']['historico'][0]['referencia'] ?? '') === date('Y-m'));
check('aluno não confirma pagamento (403)', http('POST', "$base/api/admin/pagamentos", $aluno, ['codigo' => $codigoVg])['status'] === 403);

echo "== Feedback\n";
$r = http('GET', "$base/api/feedbacks/publicos", $aluno);
check('públicos: só os autorizados, com nome fictício', count($r['json']['data']) === 1 && !in_array($r['json']['data'][0]['nome'], ['Vitor Gabriel', 'Vitor G. Soares'], true) && !str_contains($r['raw'], 'alunoId'), $r['raw']);
check('feedback sem estrelas válidas = 422', http('POST', "$base/api/feedback", $aluno, ['mensagem' => 'x', 'estrelas' => 9])['status'] === 422);
$r = http('POST', "$base/api/feedback", $aluno2, ['mensagem' => 'Adorei o app', 'estrelas' => 5, 'permiteExibir' => true]);
check('feedback com permissão salvo', $r['status'] === 201);
http('POST', "$base/api/feedback", $aluno2, ['mensagem' => 'Segredo', 'estrelas' => 4]);
$r = http('GET', "$base/api/feedbacks/publicos", $aluno);
check('novo comentário autorizado aparece; o sem permissão não', count($r['json']['data']) === 2 && !str_contains($r['raw'], 'Segredo'), $r['raw']);
$r = http('GET', "$base/api/admin/feedbacks", $admin);
check('admin vê todos (4) com nome real', count($r['json']['data']) === 4 && $r['json']['data'][0]['nome'] === 'Ana Flávia', $r['raw']);
$fid = $r['json']['data'][1]['id'];
check('admin oculta um feedback', http('POST', "$base/api/admin/feedbacks/$fid/visibilidade", $admin, ['oculto' => true])['status'] === 200);
check('oculto some da home', count(http('GET', "$base/api/feedbacks/publicos", $aluno)['json']['data']) === 1);

echo "== Chat\n";
$r = http('POST', "$base/api/chat/conversas", $aluno, ['usuarioId' => 2]);
check('aluno abre conversa com instrutor', $r['status'] === 200 && $r['json']['data']['tipo'] === 'direto', $r['raw']);
$canal = $r['json']['data']['id'];
check('abrir de novo reaproveita o canal', http('POST', "$base/api/chat/conversas", $aluno, ['usuarioId' => 2])['json']['data']['id'] === $canal);
check('aluno x aluno = 400', http('POST', "$base/api/chat/conversas", $aluno, ['usuarioId' => 10])['status'] === 400);
check('instrutor x instrutor é permitido', http('POST', "$base/api/chat/conversas", $instrutor, ['usuarioId' => 8])['status'] === 200);
check('mensagem vazia = 422', http('POST', "$base/api/chat/conversas/$canal/mensagens", $aluno, ['texto' => '  '])['status'] === 422);
$r = http('POST', "$base/api/chat/conversas/$canal/mensagens", $aluno, ['texto' => 'Oi professor!']);
check('aluno envia mensagem', $r['status'] === 201 && $r['json']['data']['minha'] === true, $r['raw']);
$primeira = $r['json']['data']['id'];
$r = http('GET', "$base/api/chat/conversas", $instrutor);
$c = array_values(array_filter($r['json']['data'], fn ($x) => $x['id'] === $canal))[0] ?? [];
check('instrutor vê 1 não lida e a prévia', ($c['naoLidas'] ?? 0) === 1 && ($c['ultimaMensagem'] ?? '') === 'Oi professor!', $r['raw']);
check('selo total de não lidas', http('GET', "$base/api/chat/nao-lidas", $instrutor)['json']['data']['total'] === 1);
$r = http('GET', "$base/api/chat/conversas/$canal/mensagens", $instrutor);
check('instrutor lê o histórico (minha=false)', count($r['json']['data']) === 1 && $r['json']['data'][0]['minha'] === false, $r['raw']);
check('ao ler, zera as não lidas', http('GET', "$base/api/chat/nao-lidas", $instrutor)['json']['data']['total'] === 0);
http('POST', "$base/api/chat/conversas/$canal/mensagens", $instrutor, ['texto' => 'Fala, campeão']);
$r = http('GET', "$base/api/chat/conversas/$canal/mensagens?depois=$primeira", $aluno);
check('polling devolve só as novas', count($r['json']['data']) === 1 && $r['json']['data'][0]['texto'] === 'Fala, campeão', $r['raw']);
check('quem não participa não lê (404)', http('GET', "$base/api/chat/conversas/$canal/mensagens", $aluno2)['status'] === 404);
check('admin não lê conversa direta (404)', http('GET', "$base/api/chat/conversas/$canal/mensagens", $admin)['status'] === 404);

echo "== Chat com a FitVale (sistema)\n";
$r = http('GET', "$base/api/chat/conversas", $aluno);
$sis = array_values(array_filter($r['json']['data'], fn ($x) => $x['tipo'] === 'sistema'))[0] ?? null;
check('aluno sempre tem o canal "FitVale"', $sis !== null && $sis['contato']['nome'] === 'FitVale', $r['raw']);
$sid = $sis['id'];
http('POST', "$base/api/chat/conversas/$sid/mensagens", $aluno, ['texto' => 'O chuveiro do vestiário está quebrado.']);
$r = http('GET', "$base/api/chat/conversas", $admin);
$a = array_values(array_filter($r['json']['data'], fn ($x) => $x['id'] === $sid))[0] ?? [];
check('admin vê a reclamação com o nome do aluno e 1 não lida', ($a['contato']['nome'] ?? '') === 'Vitor G. Soares' && $a['naoLidas'] === 1, $r['raw']);
$r = http('POST', "$base/api/chat/conversas/$sid/mensagens", $admin, ['texto' => 'Obrigado! Vamos consertar.']);
check('admin responde', $r['status'] === 201);
$r = http('GET', "$base/api/chat/conversas/$sid/mensagens", $aluno);
check('aluno recebe a resposta', end($r['json']['data'])['minha'] === false && str_contains(end($r['json']['data'])['texto'], 'consertar'), $r['raw']);
check('outro aluno não lê o canal (404)', http('GET', "$base/api/chat/conversas/$sid/mensagens", $aluno2)['status'] === 404);
$r = http('POST', "$base/api/admin/avisos", $admin, ['texto' => 'A academia fecha às 18h na sexta.']);
check('aviso geral enviado a todos', $r['status'] === 201 && $r['json']['data']['destinatarios'] === 5, $r['raw']);
$r = http('GET', "$base/api/chat/conversas", $instrutor2);
$sis2 = array_values(array_filter($r['json']['data'], fn ($x) => $x['tipo'] === 'sistema'))[0] ?? [];
check('instrutor recebe o aviso no canal FitVale', ($sis2['ultimaMensagem'] ?? '') === 'A academia fecha às 18h na sexta.' && $sis2['naoLidas'] === 1, $r['raw']);
check('aluno não envia aviso geral (403)', http('POST', "$base/api/admin/avisos", $aluno, ['texto' => 'x'])['status'] === 403);

echo "\n$total verificações, $falhas falha(s)\n";
exit($falhas === 0 ? 0 : 1);
