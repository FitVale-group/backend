<?php

declare(strict_types=1);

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
$r = http('GET', "$base/api/me");
check('sem token = 401', $r['status'] === 401);

echo "== Login\n";
$r = login($base, 'vg', 'errada');
check('senha errada = 401', $r['status'] === 401);
$r = login($base, 'gp');
check('aluno com mensalidade vencida = 403', $r['status'] === 403, $r['raw']);
$r = login($base, 'vg');
check('login aluno ok', $r['status'] === 200 && !empty($r['json']['data']['token']), $r['raw']);
check('resposta não vaza senha', !str_contains($r['raw'], 'senha') && !str_contains($r['raw'], '$2y$'));
$aluno = $r['json']['data']['token'] ?? '';
$r = login($base, 'kr');
check('login instrutor ok', $r['status'] === 200 && $r['json']['data']['usuario']['tipo'] === 'instrutor');
$instrutor = $r['json']['data']['token'] ?? '';
$r = login($base, 'af');
check('login com 40 dias sem pagar = pendente', $r['status'] === 200 && $r['json']['data']['usuario']['statusPagamento'] === 'pendente', $r['raw']);
$aluno2 = $r['json']['data']['token'] ?? '';
$r = http('GET', "$base/api/me", $aluno . 'x');
check('token adulterado = 401', $r['status'] === 401);

echo "== Perfil / listas\n";
$r = http('GET', "$base/api/me", $aluno);
check('/me traz imagem absoluta', $r['status'] === 200 && str_starts_with($r['json']['data']['imagem'], 'http'), $r['raw']);
$r = http('GET', "$base/api/me", $aluno2);
check('imagem padrão quando não tem foto', str_ends_with($r['json']['data']['imagem'] ?? '', 'img/perfilPadrao.png'));
$r = http('GET', "$base/api/instrutores", $aluno);
check('lista de instrutores (2)', count($r['json']['data'] ?? []) === 2);
$r = http('GET', "$base/api/exercicios", $aluno);
check('lista de exercícios', ($r['json']['data'][0]['nome'] ?? '') !== '');

echo "== Treinos\n";
$r = http('GET', "$base/api/treinos", $aluno);
$t = $r['json']['data'][0] ?? [];
check('aluno vê seu treino com 2 exercícios', ($t['totalExercicios'] ?? 0) === 2 && count($t['exercicios'] ?? []) === 2, $r['raw']);
$r = http('GET', "$base/api/treinos", $aluno2);
check('aluno sem treino recebe lista vazia (não erro)', $r['status'] === 200 && $r['json']['data'] === []);
$r = http('POST', "$base/api/treinos", $aluno, ['nomeTreino' => 'B', 'grupoMuscular' => 'Peito', 'exercicios' => []]);
check('treino sem exercícios = 422', $r['status'] === 422);
$r = http('POST', "$base/api/treinos", $aluno, ['nomeTreino' => 'B', 'grupoMuscular' => 'Peito', 'exercicios' => [['codExercicio' => 999, 'series' => 3, 'repeticoes' => 10, 'carga' => 5]]]);
check('exercício inexistente = 422', $r['status'] === 422);
$r = http('POST', "$base/api/treinos", $aluno, ['nomeTreino' => 'B', 'grupoMuscular' => 'Peito', 'alunoId' => 9, 'exercicios' => [['codExercicio' => 1, 'series' => '3', 'repeticoes' => '10', 'carga' => '12,5']]]);
check('aluno cria treino para si (ignora alunoId)', $r['status'] === 201, $r['raw']);
$r = http('GET', "$base/api/treinos", $aluno);
check('novo treino aparece com carga 12.5', count($r['json']['data']) === 2 && $r['json']['data'][1]['exercicios'][0]['carga'] === 12.5, $r['raw']);
$r = http('POST', "$base/api/treinos", $instrutor, ['nomeTreino' => 'C', 'grupoMuscular' => 'Costas', 'exercicios' => [['codExercicio' => 2, 'series' => 3, 'repeticoes' => 10, 'carga' => 0]]]);
check('instrutor sem alunoId = 422', $r['status'] === 422);

$png = sys_get_temp_dir() . '/fitvale-foto.png';
file_put_contents($png, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
$r = http('POST', "$base/api/treinos", $instrutor, [
    'nomeTreino' => 'C', 'grupoMuscular' => 'Costas', 'alunoId' => '1',
    'exercicios' => json_encode([['codExercicio' => 2, 'series' => 3, 'repeticoes' => 10, 'carga' => 20]]),
], $png);
check('instrutor cria treino com foto (multipart)', $r['status'] === 201, $r['raw']);
$r = http('GET', "$base/api/treinos", $aluno);
$ultimo = end($r['json']['data']);
check('treino tem imagemUrl', !empty($ultimo['imagemUrl']), $r['raw']);
$img = http('GET', $ultimo['imagemUrl'] ?? "$base/api/imagens/0");
check('imagem é servida sem token, como image/png', $img['status'] === 200 && str_contains($img['headers'], 'image/png'), $img['headers']);
$r = http('POST', "$base/api/treinos", $instrutor, ['nomeTreino' => 'D', 'grupoMuscular' => 'X', 'alunoId' => 2, 'exercicios' => [['codExercicio' => 2, 'series' => 3, 'repeticoes' => 10, 'carga' => 0]]]);
check('instrutor não cria treino para outro instrutor', $r['status'] === 422);

echo "== Ficha técnica\n";
$form = ['altura' => '1,76', 'peso' => '76', 'objetivos' => 'Hipertrofia', 'diasTreino' => 'Seg a Sex', 'experiencia' => 'Intermediário',
    'preferencia' => 'Musculação', 'restricoes' => 'Nenhuma', 'habitos' => 'Ativo', 'nivelCondicionamento' => 'Bom', 'comentarios' => 'OK'];
$r = http('POST', "$base/api/fichas-tecnicas", $aluno2, $form);
check('aluno envia ficha', $r['status'] === 201, $r['raw']);
$r = http('POST', "$base/api/fichas-tecnicas", $aluno2, ['altura' => '1']);
check('ficha incompleta = 422', $r['status'] === 422);
$r = http('POST', "$base/api/fichas-tecnicas", $instrutor, $form);
check('instrutor não envia ficha (403)', $r['status'] === 403);
$r = http('GET', "$base/api/fichas-tecnicas", $aluno);
check('aluno não lista solicitações (403)', $r['status'] === 403);
$r = http('GET', "$base/api/fichas-tecnicas", $instrutor);
check('instrutor lista solicitações', $r['status'] === 200 && count($r['json']['data']) >= 1, $r['raw']);
$r = http('GET', "$base/api/fichas-tecnicas/aluno/10", $instrutor);
check('instrutor abre ficha do aluno', ($r['json']['data']['objetivos'] ?? '') === 'Hipertrofia', $r['raw']);
$r = http('GET', "$base/api/fichas-tecnicas/aluno/1", $instrutor);
check('aluno sem ficha = 404', $r['status'] === 404);
$r = http('GET', "$base/api/fichas-tecnicas/minha", $aluno);
check('aluno sem ficha: /minha = null', $r['status'] === 200 && $r['json']['data'] === null);

echo "== Pagamento / feedback\n";
$r = http('GET', "$base/api/pagamentos/status", $aluno);
check('status pago (5 dias)', ($r['json']['data']['status'] ?? '') === 'pago' && $r['json']['data']['diasDesdePagamento'] === 5, $r['raw']);
$r = http('GET', "$base/api/pagamentos/status", $aluno2);
check('status pendente (40 dias)', ($r['json']['data']['status'] ?? '') === 'pendente', $r['raw']);
$r = http('POST', "$base/api/feedback", $aluno, ['mensagem' => 'Ótima academia', 'estrelas' => 5]);
check('feedback salvo', $r['status'] === 201, $r['raw']);
$r = http('POST', "$base/api/feedback", $aluno, ['mensagem' => 'x', 'estrelas' => 9]);
check('feedback com 9 estrelas = 422', $r['status'] === 422);

echo "== Chat\n";
$r = http('POST', "$base/api/chat/conversas", $aluno, ['usuarioId' => 2]);
check('aluno abre conversa com instrutor', $r['status'] === 200 && ($r['json']['data']['canal'] ?? '') === 'chat_1_2', $r['raw']);
$r2 = http('POST', "$base/api/chat/conversas", $aluno, ['usuarioId' => 2]);
check('abrir de novo reaproveita o canal', ($r2['json']['data']['id'] ?? 0) === ($r['json']['data']['id'] ?? -1));
$r = http('POST', "$base/api/chat/conversas", $aluno, ['usuarioId' => 10]);
check('aluno x aluno = 400', $r['status'] === 400);
$r = http('GET', "$base/api/chat/conversas", $instrutor);
check('instrutor enxerga a conversa com o aluno', count($r['json']['data']) === 1 && $r['json']['data'][0]['contato']['id'] === 1 && $r['json']['data'][0]['canal'] === 'chat_1_2', $r['raw']);
$r = http('GET', "$base/api/chat/conversas", $aluno);
check('aluno enxerga a conversa com o instrutor', count($r['json']['data']) === 1 && $r['json']['data'][0]['contato']['id'] === 2);

echo "\n$total verificações, $falhas falha(s)\n";
exit($falhas === 0 ? 0 : 1);
