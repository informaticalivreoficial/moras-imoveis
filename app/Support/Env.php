<?php

namespace App\Support;

class Env
{
    /**
     * Lê uma variável de ambiente booleana.
     *
     * No Coolify o arquivo .env gerado para os containers tem os valores entre
     * aspas (ex.: APP_DEBUG="false"). O container recebe a string `"false"`
     * (com aspas) e o cast `(bool) "false"` resulta em `true`, invertendo a
     * configuração. Este helper normaliza esses casos.
     */
    public static function bool(string $key, bool $default = false): bool
    {
        $value = env($key);

        if ($value === null) {
            return $default;
        }

        if (is_bool($value)) {
            return $value;
        }

        $value = strtolower(trim((string) $value, " \t\n\r\0\x0B\"'"));

        return in_array($value, ['1', 'true', 'on', 'yes'], true);
    }
}
