<?php
declare(strict_types=1);

final class Database {
    public static function connect(): PDO {
        $config = require ROOT_PATH . '/config/database.example.php';
        $local = ROOT_PATH . '/config/database.local.php';
        if (is_file($local)) { $config = array_replace($config, require $local); }
        foreach (['host', 'port', 'database', 'username', 'password'] as $key) {
            $env = getenv('TEI_DB_' . strtoupper($key));
            if ($env !== false) { $config[$key] = $env; }
        }
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['host'], $config['port'], $config['database']);
        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
