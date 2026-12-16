<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

/**
 * Canais e mensagens do chat (tudo guardado no servidor).
 *  - direto:  idPersonal (instrutor) x idUsuario (aluno ou outro instrutor)
 *  - sistema: idUsuario x administração da FitVale
 */
final class ChatRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    /** @return array<string,mixed>|null */
    public function buscarPorId(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM canais_chat WHERE idCanalChat = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** @return array<string,mixed>|null */
    public function buscarPorNome(string $nomeCanal): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM canais_chat WHERE nomeCanal = ? LIMIT 1');
        $stmt->execute([$nomeCanal]);
        return $stmt->fetch() ?: null;
    }

    /** Devolve o canal, criando se ainda não existir (seguro contra criação simultânea). @return array<string,mixed> */
    public function garantir(string $nomeCanal, string $tipo, ?int $idPersonal, int $idUsuario): array
    {
        $canal = $this->buscarPorNome($nomeCanal);
        if ($canal === null) {
            try {
                $stmt = $this->db->prepare('INSERT INTO canais_chat (nomeCanal, tipo, idPersonal, idUsuario, criadoEm) VALUES (?, ?, ?, ?, ?)');
                $stmt->execute([$nomeCanal, $tipo, $idPersonal, $idUsuario, date('Y-m-d H:i:s')]);
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e; // 23000 = outro pedido criou o mesmo canal agora; seguimos
                }
            }
            $canal = $this->buscarPorNome($nomeCanal);
        }
        return $canal;
    }

    /** Canais que o usuário enxerga (administrador: todos os canais do sistema). @return list<array<string,mixed>> */
    public function canaisDoUsuario(int $usuarioId, string $tipo): array
    {
        if ($tipo === 'admin') {
            $stmt = $this->db->prepare("SELECT * FROM canais_chat WHERE tipo = 'sistema'");
            $stmt->execute();
        } else {
            $stmt = $this->db->prepare('SELECT * FROM canais_chat WHERE idPersonal = ? OR idUsuario = ?');
            $stmt->execute([$usuarioId, $usuarioId]);
        }
        return $stmt->fetchAll();
    }

    /** Condição SQL de "mensagem não lida para quem está vendo". @return array{0:string,1:list<mixed>} */
    private function condicaoNaoLida(int $usuarioId, string $tipo): array
    {
        // Administrador só considera não lidas as mensagens vindas de usuários (não de outro admin).
        $sql = 'm.lidaEm IS NULL AND m.remetenteId <> ?' . ($tipo === 'admin' ? " AND s.tipoUsuario <> 'admin'" : '');
        return [$sql, [$usuarioId]];
    }

    /**
     * Última mensagem de cada canal.
     *
     * @param list<int> $canalIds
     * @return array<int,array<string,mixed>> indexado por canalId
     */
    public function ultimas(array $canalIds): array
    {
        if ($canalIds === []) {
            return [];
        }
        $marks = implode(',', array_fill(0, count($canalIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT m.* FROM mensagem_chat m
              WHERE m.id IN (SELECT MAX(id) FROM mensagem_chat WHERE canalId IN ($marks) GROUP BY canalId)"
        );
        $stmt->execute($canalIds);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(int) $row['canalId']] = $row;
        }
        return $out;
    }

    /**
     * @param list<int> $canalIds
     * @return array<int,int> canalId => quantidade de não lidas
     */
    public function naoLidasPorCanal(array $canalIds, int $usuarioId, string $tipo): array
    {
        if ($canalIds === []) {
            return [];
        }
        [$cond, $args] = $this->condicaoNaoLida($usuarioId, $tipo);
        $marks = implode(',', array_fill(0, count($canalIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT m.canalId, COUNT(*) AS total FROM mensagem_chat m
               JOIN aluno s ON s.codAluno = m.remetenteId
              WHERE m.canalId IN ($marks) AND $cond GROUP BY m.canalId"
        );
        $stmt->execute([...$canalIds, ...$args]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[(int) $row['canalId']] = (int) $row['total'];
        }
        return $out;
    }

    /** @return list<array<string,mixed>> mensagens: depois=0 devolve as últimas 100; senão só as novas */
    public function mensagens(int $canalId, int $depois): array
    {
        if ($depois <= 0) {
            $stmt = $this->db->prepare('SELECT * FROM mensagem_chat WHERE canalId = ? ORDER BY id DESC LIMIT 100');
            $stmt->execute([$canalId]);
            return array_reverse($stmt->fetchAll());
        }
        $stmt = $this->db->prepare('SELECT * FROM mensagem_chat WHERE canalId = ? AND id > ? ORDER BY id LIMIT 200');
        $stmt->execute([$canalId, $depois]);
        return $stmt->fetchAll();
    }

    public function marcarLidas(int $canalId, int $usuarioId, string $tipo): void
    {
        $extra = $tipo === 'admin'
            ? " AND remetenteId IN (SELECT codAluno FROM aluno WHERE tipoUsuario <> 'admin')"
            : '';
        $stmt = $this->db->prepare(
            "UPDATE mensagem_chat SET lidaEm = ? WHERE canalId = ? AND lidaEm IS NULL AND remetenteId <> ?$extra"
        );
        $stmt->execute([date('Y-m-d H:i:s'), $canalId, $usuarioId]);
    }

    /** @return array<string,mixed> a mensagem criada */
    public function enviar(int $canalId, int $remetenteId, string $texto): array
    {
        $stmt = $this->db->prepare('INSERT INTO mensagem_chat (canalId, remetenteId, texto, criadoEm) VALUES (?, ?, ?, ?)');
        $stmt->execute([$canalId, $remetenteId, $texto, date('Y-m-d H:i:s')]);
        $id = (int) $this->db->lastInsertId();
        $stmt = $this->db->prepare('SELECT * FROM mensagem_chat WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function totalNaoLidas(int $usuarioId, string $tipo): int
    {
        $canais = array_map(static fn (array $c): int => (int) $c['idCanalChat'], $this->canaisDoUsuario($usuarioId, $tipo));
        return array_sum($this->naoLidasPorCanal($canais, $usuarioId, $tipo));
    }
}
