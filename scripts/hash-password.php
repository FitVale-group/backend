<?php

declare(strict_types=1);

/**
 * Gera o hash bcrypt de uma senha, para cadastrar usuários direto no banco:
 *   php scripts/hash-password.php minhaSenha
 * Cole o resultado na coluna `senha` da tabela `aluno`.
 */
if (!isset($argv[1]) || $argv[1] === '') {
    fwrite(STDERR, "Uso: php scripts/hash-password.php <senha>\n");
    exit(1);
}
echo password_hash($argv[1], PASSWORD_BCRYPT), "\n";
