<?php
require_once __DIR__ . '/config.php';

function db(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        // DB_SQLITE_PATH existe só para testes automatizados; em produção usa MySQL.
        $dsn = defined('DB_SQLITE_PATH')
            ? 'sqlite:' . DB_SQLITE_PATH
            : 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            if (defined('DB_SQLITE_PATH')) {
                $pdo->exec('PRAGMA foreign_keys = ON');
            }
        } catch (PDOException $e) {
            die('Erro ao conectar ao banco de dados. Verifique o config/config.php e o MySQL.');
        }
    }

    return $pdo;
}

/** Trava de linha usada nas inscrições (evita vender mais vagas do que existem). */
function for_update(): string {
    return defined('DB_SQLITE_PATH') ? '' : ' FOR UPDATE';
}
