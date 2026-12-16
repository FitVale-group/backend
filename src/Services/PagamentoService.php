<?php

declare(strict_types=1);

namespace FitVale\Services;

use DateTimeImmutable;
use FitVale\Repositories\AlunoRepository;

/**
 * Regra da mensalidade, calculada a partir da data do último pagamento:
 *   até 30 dias  -> pago
 *   31 a 60 dias -> pendente
 *   mais de 60   -> vencido
 * Sem data de pagamento registrada, mantém o status que está no banco.
 */
final class PagamentoService
{
    public function __construct(private AlunoRepository $alunos)
    {
    }

    public static function calcularStatus(?string $pagamentoData, string $statusAtual, ?DateTimeImmutable $hoje = null): string
    {
        if ($pagamentoData === null || $pagamentoData === '') {
            return $statusAtual;
        }
        $hoje ??= new DateTimeImmutable('today');
        $dias = self::diasDesde($pagamentoData, $hoje);

        return match (true) {
            $dias <= 30 => 'pago',
            $dias <= 60 => 'pendente',
            default => 'vencido',
        };
    }

    private const MOD = 1000000;

    /**
     * Código de pagamento do dia: 6 dígitos que mudam todos os dias e só aparecem no app do aluno.
     * É uma troca reversível (id * K + D) mod 1.000.000, com K e D derivados de um segredo do servidor
     * e da data. Como K é coprimo de 1.000.000, dois alunos nunca recebem o mesmo código no mesmo dia,
     * e o servidor consegue descobrir de quem é o código sem guardá-lo no banco.
     */
    public static function codigoDoDia(int $alunoId, ?string $data = null): string
    {
        [$k, $d] = self::chaves($data ?? date('Y-m-d'));
        return str_pad((string) (($alunoId * $k + $d) % self::MOD), 6, '0', STR_PAD_LEFT);
    }

    /** Descobre o aluno dono de um código de hoje (null se o código não for válido). */
    public static function idDoCodigoDeHoje(string $codigo): ?int
    {
        $limpo = preg_replace('/\D+/', '', $codigo) ?? '';
        if (strlen($limpo) !== 6) {
            return null;
        }
        [$k, $d] = self::chaves(date('Y-m-d'));
        $id = (((int) $limpo - $d) % self::MOD + self::MOD) % self::MOD * self::inverso($k) % self::MOD;
        return $id > 0 ? $id : null;
    }

    /** @return array{0:int,1:int} multiplicador (coprimo de 10^6) e deslocamento do dia */
    private static function chaves(string $data): array
    {
        $segredo = (string) (\FitVale\Core\Env::get('APP_SECRET') ?? 'fitvale');
        $k = (hexdec(substr(hash_hmac('sha256', "k|$data", $segredo), 0, 8)) % 400000) * 2 + 100001;
        while ($k % 5 === 0) {
            $k += 2; // ímpar e não múltiplo de 5 = coprimo de 1.000.000
        }
        $d = hexdec(substr(hash_hmac('sha256', "d|$data", $segredo), 0, 8)) % self::MOD;
        return [$k, $d];
    }

    /** Inverso modular de $k em relação a 1.000.000 (algoritmo de Euclides estendido). */
    private static function inverso(int $k): int
    {
        [$a, $b, $x0, $x1] = [$k, self::MOD, 1, 0];
        while ($b !== 0) {
            $q = intdiv($a, $b);
            [$a, $b] = [$b, $a - $q * $b];
            [$x0, $x1] = [$x1, $x0 - $q * $x1];
        }
        return (($x0 % self::MOD) + self::MOD) % self::MOD;
    }

    /** Data em que a mensalidade seguinte vence (30 dias após o último pagamento). */
    public static function proximoVencimento(?string $pagamentoData): ?string
    {
        return $pagamentoData ? (new DateTimeImmutable($pagamentoData))->modify('+30 days')->format('Y-m-d') : null;
    }

    public static function diasDesde(string $pagamentoData, ?DateTimeImmutable $hoje = null): int
    {
        $hoje ??= new DateTimeImmutable('today');
        $data = new DateTimeImmutable($pagamentoData);
        // Data futura conta como "hoje" (0 dias).
        return max(0, (int) $data->diff($hoje)->format('%r%a'));
    }

    /**
     * Recalcula o status do aluno e grava no banco se mudou.
     *
     * @param array<string,mixed> $aluno linha da tabela aluno
     * @return array<string,mixed> a mesma linha, com statusPagamento atualizado
     */
    public function sincronizar(array $aluno): array
    {
        if (($aluno['tipoUsuario'] ?? '') !== 'aluno') {
            return $aluno;
        }
        $novo = self::calcularStatus($aluno['pagamentoData'] ?? null, (string) $aluno['statusPagamento']);
        if ($novo !== $aluno['statusPagamento']) {
            $this->alunos->atualizarStatusPagamento((int) $aluno['codAluno'], $novo);
            $aluno['statusPagamento'] = $novo;
        }
        return $aluno;
    }
}
