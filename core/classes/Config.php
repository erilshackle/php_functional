<?php

final class Config
{

    static array $configs = [];

    public static function get($key, $default = null)
    {
        if (empty(self::$configs)) {
            self::$configs = self::load('config');
        }
        if (str_contains($key, '.')) {
            [$section, $name] = explode('.', $key, 2);
            return self::$configs[$section][$name] ?? $default;
        }
        return self::$configs[$key] ?? $default;
    }

    public static function load($config)
    {
        $configFile = DIR_CONFIGS . "/$config.php";

        if (!file_exists($configFile)) {
            throw new Exception("Arquivo de configuração {$config}.php não encontrado.");
        }
        return include $configFile;
    }
}
