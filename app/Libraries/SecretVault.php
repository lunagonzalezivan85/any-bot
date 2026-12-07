<?php

namespace App\Libraries;

/**
 * Cifra y enmascara API keys por tenant con AES-256-GCM compartible con Node.
 */
class SecretVault
{
    public static function encrypt(string $plain): string
    {
        $iv  = random_bytes(12);
        $tag = '';
        $ct  = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($ct === false) {
            throw new \RuntimeException('No se pudo cifrar la API key.');
        }

        return base64_encode($iv . $tag . $ct);
    }

    public static function decrypt(string $encoded): string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 29) {
            throw new \RuntimeException('API key cifrada inválida.');
        }

        $iv    = substr($raw, 0, 12);
        $tag   = substr($raw, 12, 16);
        $ct    = substr($raw, 28);
        $plain = openssl_decrypt($ct, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($plain === false) {
            throw new \RuntimeException('No se pudo descifrar la API key.');
        }

        return $plain;
    }

    public static function maskHint(string $plain): string
    {
        $trimmed = trim($plain);
        $len     = strlen($trimmed);
        if ($len <= 4) {
            return '••••';
        }

        return '••••' . substr($trimmed, -4);
    }

    private static function key(): string
    {
        $secret = (string) (env('ARM_INTERNAL_TOKEN') ?: env('encryption.key') ?: 'arm-fallback-dev-key');

        return hash('sha256', $secret, true);
    }
}
