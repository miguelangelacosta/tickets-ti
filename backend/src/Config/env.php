<?php
declare(strict_types=1);

namespace App\Config;

if (!function_exists('env')) {
    /**
     * Obtiene una variable de entorno de forma segura.
     * getenv() retorna false cuando la variable no existe; este helper lo trata como inexistente.
     */
    function env(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? getenv($key);
        if ($value === false || $value === null || $value === '') {
            return $default;
        }
        return $value;
    }
}