<?php

declare(strict_types=1);

namespace FitVale\Repositories;

use FitVale\Core\Database;
use PDO;

final class ChatRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::pdo();
    }

    /**
     * Conversas do usuário, já com os dados da outra pessoa.
     *
     * @return list<array<string,mixed>>
     */
    public function listarDoUsuario(int $usuarioId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.idCanalChat, c.nomeCanal, a.codAluno, a.nome, a.imagem, a.tipoUsuario
               FROM canais_chat c
               JOIN aluno a ON a.codAluno = CASE WHEN c.idPersonal = ? THEN c.idUsuario ELSE c.idPersonal END
              WHERE c.idPersonal = ? OR c.idUsuario = ?
              ORDER BY c.idCanalChat DESC'
        );
        $stmt->execute([$usuarioId, $usuarioId, $usuarioId]);
        return $stmt->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function buscarPorNome(string $nomeCanal): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM canais_chat WHERE nomeCanal = ? LIMIT 1');
        $stmt->execute([$nomeCanal]);
        return $stmt->fetch() ?: null;
    }

    public function criar(string $nomeCanal, int $instrutorId, int $alunoId): void
    {
        $stmt = $this->db->prepare('INSERT INTO canais_chat (nomeCanal, idPersonal, idUsuario) VALUES (?, ?, ?)');
        $stmt->execute([$nomeCanal, $instrutorId, $alunoId]);
    }
}
