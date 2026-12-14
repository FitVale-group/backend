<?php

declare(strict_types=1);

namespace FitVale\Core;

use PDO;
use RuntimeException;

/**
 * Conexão única com o banco (PDO).
 *
 * Configuração (variáveis de ambiente):
 *  - DATABASE_URL = mysql://usuario:senha@host:4000/banco   (jeito mais simples), OU
 *  - DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD
 *  - DB_SSL=true            liga TLS (obrigatório em bancos de nuvem como TiDB Cloud)
 *  - DB_SSL_CA=/caminho.pem certificado da CA (padrão: certificados do sistema)
 *  - DB_SSL_VERIFY=false    desliga a verificação do certificado (não recomendado)
 *  - DB_DRIVER=sqlite       apenas para testes automatizados (DB_SQLITE_PATH)
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        return self::$pdo ??= self::connect();
    }

    private static function connect(): PDO
    {
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        if (Env::get('DB_DRIVER', 'mysql') === 'sqlite') {
            $pdo = new PDO('sqlite:' . Env::get('DB_SQLITE_PATH', ':memory:'), null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            return $pdo;
        }

        $cfg = self::mysqlConfig();

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $cfg['host'], $cfg['port'], $cfg['name']);

        if ($cfg['ssl']) {
            $options[PDO::MYSQL_ATTR_SSL_CA] = $cfg['ssl_ca'];
            $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = $cfg['ssl_verify'];
        }

        try {
            $pdo = new PDO($dsn, $cfg['user'], $cfg['password'], $options);
        } catch (\PDOException $e) {
            error_log('[FitVale] Falha ao conectar no banco: ' . $e->getMessage());
            throw new RuntimeException('Não foi possível conectar ao banco de dados.', 0, $e);
        }

        $pdo->exec("SET time_zone = '-03:00'");
        return $pdo;
    }

    /** @return array{host:string,port:int,name:string,user:string,password:string,ssl:bool,ssl_ca:string,ssl_verify:bool} */
    private static function mysqlConfig(): array
    {
        $host = 'localhost';
        $port = 3306;
        $name = 'fitvale';
        $user = 'root';
        $password = '';
        $ssl = false;

        $url = Env::get('DATABASE_URL');
        if ($url !== null) {
            $parts = parse_url($url);
            if ($parts === false || empty($parts['host'])) {
                throw new RuntimeException('DATABASE_URL inválida.');
            }
            $host = $parts['host'];
            $port = (int) ($parts['port'] ?? 3306);
            $name = ltrim($parts['path'] ?? '', '/') ?: $name;
            $user = rawurldecode($parts['user'] ?? $user);
            $password = rawurldecode($parts['pass'] ?? '');
            parse_str($parts['query'] ?? '', $query);
            $mode = strtolower((string) ($query['ssl-mode'] ?? $query['sslmode'] ?? $query['ssl'] ?? ''));
            $ssl = $mode !== '' && !in_array($mode, ['disabled', 'disable', 'false', '0'], true);
        }

        $ssl = Env::bool('DB_SSL', $ssl);

        return [
            'host' => Env::get('DB_HOST', $host),
            'port' => Env::int('DB_PORT', $port),
            'name' => Env::get('DB_NAME', $name),
            'user' => Env::get('DB_USER', $user),
            'password' => Env::get('DB_PASSWORD', $password),
            'ssl' => $ssl,
            'ssl_ca' => Env::get('DB_SSL_CA', '/etc/ssl/certs/ca-certificates.crt'),
            'ssl_verify' => Env::bool('DB_SSL_VERIFY', true),
        ];
    }
}
