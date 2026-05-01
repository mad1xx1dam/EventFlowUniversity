<?php
namespace App\Core;

class Config {
    private static ?array $settings = null;

    public static function get(string $key = null) {
        if (self::$settings === null) {
            self::$settings = require __DIR__ . '/../../config/config.php';
        }
        if ($key === null) {
            return self::$settings;
        }
        return self::$settings[$key] ?? null;
    }
}