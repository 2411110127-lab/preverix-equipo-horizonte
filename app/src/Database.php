<?php
declare(strict_types=1);

final class Database
{
    public static function connect(array $config): PDO
    {
        $host = $config['host'] ?? null;
        $port = $config['port'] ?? null;
        $name = $config['name'] ?? null;
        $user = $config['user'] ?? null;
        $password = $config['password'] ?? null;

        if (
            !is_string($host)
            || $host === ''
            || !is_int($port)
            || $port < 1
            || $port > 65535
            || !is_string($name)
            || preg_match('/^[A-Za-z0-9_]+$/D', $name) !== 1
            || !is_string($user)
            || !is_string($password)
        ) {
            throw new RuntimeException('La configuración de base de datos es inválida.');
        }

        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $host,
            $port,
            $name
        );

        try {
            return new PDO($dsn, $user, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $exception) {
            error_log('PREVERIX PDO connection failed; SQLSTATE=' . (string) $exception->getCode());
            throw new RuntimeException(
                'No se pudo conectar a la base de datos configurada.',
                0,
                $exception
            );
        }
    }
}
