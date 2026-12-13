<?php

declare(strict_types=1);

namespace App\Config;

final class Config
{
    public static function dbPath(): string
    {
        $path = getenv('DB_PATH');

        if (is_string($path) && $path !== '') {
            return $path;
        }

        return dirname(__DIR__, 2) . '/var/pacientes.sqlite';
    }

    /**
     * Origens autorizadas a chamar a API pelo navegador (CORS).
     *
     * @return string[]
     */
    public static function corsAllowedOrigins(): array
    {
        $value = getenv('CORS_ALLOWED_ORIGINS');

        if (!is_string($value) || trim($value) === '') {
            return ['http://localhost:8080', 'http://127.0.0.1:8080'];
        }

        return array_values(array_filter(array_map('trim', explode(',', $value))));
    }
    public static function dbHost(): string
{
    return self::env('DB_HOST', 'mysql');
}

public static function dbPort(): string
{
    return self::env('DB_PORT', '3306');
}

public static function dbName(): string
{
    return self::env('DB_NAME', 'pacientes');
}

public static function dbUser(): string
{
    return self::env('DB_USER', 'app');
}

public static function dbPass(): string
{
    return self::env('DB_PASS', '');
}

private static function env(string $name, string $default): string
{
    $value = getenv($name);

    return is_string($value) && $value !== '' ? $value : $default;
}
}
