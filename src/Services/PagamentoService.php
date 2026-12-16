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

    /** Código curto do aluno, usado na recepção para localizar a conta (ex.: FV0001). */
    public static function codigo(int $alunoId): string
    {
        return 'FV' . str_pad((string) $alunoId, 4, '0', STR_PAD_LEFT);
    }

    /** Extrai o id de um código "FV0001" (ou número puro). */
    public static function idDoCodigo(string $codigo): ?int
    {
        return preg_match('/^(?:FV)?0*(\d+)$/i', trim($codigo), $m) ? (int) $m[1] : null;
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
