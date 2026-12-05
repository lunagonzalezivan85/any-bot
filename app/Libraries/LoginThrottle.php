<?php

namespace App\Libraries;

/**
 * SEC-1: frena la fuerza bruta en /login contando solo intentos FALLIDOS por IP.
 * Un login correcto limpia el contador, así una oficina con IP compartida no se bloquea por usarlo.
 *
 * ponytail: contador por IP en la caché local (ventana deslizante de 15 min). Un ataque distribuido
 * desde muchas IPs lo frena el rate limiting de Cloudflare (SEC-5); con varios servidores PHP, mover la caché a Redis.
 */
class LoginThrottle
{
    public const MAX_FAILURES = 5;
    public const WINDOW       = 900;

    public static function blocked(string $ip): bool
    {
        return (int) cache(self::key($ip)) >= self::MAX_FAILURES;
    }

    public static function fail(string $ip): void
    {
        cache()->save(self::key($ip), (int) cache(self::key($ip)) + 1, self::WINDOW);
    }

    public static function clear(string $ip): void
    {
        cache()->delete(self::key($ip));
    }

    private static function key(string $ip): string
    {
        return 'login_fail_' . md5($ip);
    }
}
