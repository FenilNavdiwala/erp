<?php

namespace App\Services;

use RuntimeException;

class PayloadCipher
{
    /**
     * Encrypt a JSON string with AES-256-GCM.
     * The browser splits the Web Crypto result into ciphertext + tag the same way.
     *
     * @return array{encrypted: bool, alg: string, iv: string, tag: string, data: string}
     */
    public static function encrypt(string $plaintext, string $keyB64): array
    {
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt(
            $plaintext,
            'aes-256-gcm',
            self::key($keyB64),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '',
            16
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Unable to encrypt payload.');
        }

        return [
            'encrypted' => true,
            'alg' => 'A256GCM',
            'iv' => base64_encode($iv),
            'tag' => base64_encode($tag),
            'data' => base64_encode($ciphertext),
        ];
    }

    public static function decrypt(array $envelope, string $keyB64): string
    {
        foreach (['iv', 'tag', 'data'] as $field) {
            if (!isset($envelope[$field]) || !is_string($envelope[$field])) {
                throw new RuntimeException('Encrypted payload is incomplete.');
            }
        }

        $iv = base64_decode($envelope['iv'], true);
        $tag = base64_decode($envelope['tag'], true);
        $data = base64_decode($envelope['data'], true);

        if ($iv === false || $tag === false || $data === false) {
            throw new RuntimeException('Encrypted payload is not valid base64.');
        }

        $plain = openssl_decrypt(
            $data,
            'aes-256-gcm',
            self::key($keyB64),
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            ''
        );

        if ($plain === false) {
            throw new RuntimeException('Unable to decrypt payload.');
        }

        return $plain;
    }

    public static function validKey(?string $keyB64): bool
    {
        if (!is_string($keyB64) || $keyB64 === '') {
            return false;
        }

        $key = base64_decode($keyB64, true);

        return $key !== false && strlen($key) === 32;
    }

    private static function key(string $keyB64): string
    {
        $key = base64_decode($keyB64, true);

        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('Payload key must be 32 bytes.');
        }

        return $key;
    }
}
