<?php
class Config {
    private static $env = [];

    public static function load() {
        $envFile = dirname(__DIR__) . '/.env';
        if (!file_exists($envFile)) {
            throw new Exception("Archivo .env no encontrado");
        }
        $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            list($key, $value) = explode('=', $line, 2) + [NULL, NULL];
            if ($key && $value !== NULL) {
                self::$env[trim($key)] = trim($value);
            }
        }
    }

    public static function get($key, $default = null) {
        return self::$env[$key] ?? $default;
    }
}

Config::load();