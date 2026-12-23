<?php

namespace App\Services\AlertThis;

use Illuminate\Contracts\Encryption\DecryptException;
use InvalidArgumentException;

class PayloadCrypto
{
    public function encryptJson(array $payload): string
    {
        return $this->encryptString((string) json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    public function encryptString(string $plain): string
    {
        $key = $this->apiKey();
        $iv = random_bytes(16);
        $value = openssl_encrypt(
            $plain,
            'AES-256-CBC',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
        );

        if ($value === false) {
            throw new InvalidArgumentException('Unable to encrypt payload.');
        }

        $iv = base64_encode($iv);
        $value = base64_encode($value);

        return base64_encode(json_encode([
            'iv' => $iv,
            'value' => $value,
            'mac' => hash_hmac('sha256', $iv.'.'.$value, $key),
        ], JSON_UNESCAPED_SLASHES));
    }


    public function decryptMysqlEncryptedCid(string $encryptedText): string
    {
        $cipherText = base64_decode($this->base64UrlDecode(rawurldecode($encryptedText)), true);

        if ($cipherText === false) {
            throw new DecryptException('Encrypted QR payload is not valid base64.');
        }

        $secret = (string) config('alertthis.encryption.key');

        if ($secret === '') {
            throw new InvalidArgumentException('ENCRYPT_KEY is not configured.');
        }

        $sha256Key = hash('sha256', $secret, true);
        $plain = $this->decryptMysqlCipherText($cipherText, $sha256Key);

        if (! preg_match('/^11221-([0-9]{13})$/', $plain, $matches)) {
            throw new DecryptException('Encrypted QR payload does not contain a valid CID.');
        }

        return $matches[1];
    }

    public function decryptJson(string|array $payload): array
    {
        if (is_array($payload)) {
            $payload = $payload['payload'] ?? $payload['data'] ?? $payload['encrypted'] ?? $payload;
        }

        if (is_array($payload)) {
            return $payload;
        }

        $decrypted = $this->decryptString($payload);
        $decoded = json_decode($decrypted, true);

        if (! is_array($decoded)) {
            throw new DecryptException('Decrypted payload is not valid JSON.');
        }

        return $decoded;
    }

    public function decryptString(string $payload): string
    {
        $decodedPayload = base64_decode($payload, true);

        if ($decodedPayload === false) {
            throw new DecryptException('Encrypted payload is not valid base64.');
        }

        $decoded = json_decode($decodedPayload, true);

        if (is_array($decoded) && isset($decoded['iv'], $decoded['value'], $decoded['mac'])) {
            return $this->decryptEnvelope($decoded, $this->apiKey());
        }

        throw new DecryptException('Unsupported encrypted payload format.');
    }

    private function base64UrlEncode(string $payload): string
    {
        return rtrim(strtr(base64_encode($payload), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $payload): string
    {
        $payload = strtr($payload, '-_', '+/');

        return $payload.str_repeat('=', (4 - strlen($payload) % 4) % 4);
    }

    private function decryptEnvelope(array $payload, string $key): string
    {
        $iv = base64_decode((string) $payload['iv'], true);
        $value = base64_decode((string) $payload['value'], true);

        if ($iv === false || $value === false || ! is_string($payload['mac'] ?? null)) {
            throw new DecryptException('Encrypted payload is malformed.');
        }

        $expected = hash_hmac('sha256', $payload['iv'].'.'.$payload['value'], $key);

        if (! hash_equals($expected, (string) $payload['mac'])) {
            throw new DecryptException('Encrypted payload MAC is invalid.');
        }

        $plain = openssl_decrypt(
            $value,
            'AES-256-CBC',
            $key,
            OPENSSL_RAW_DATA,
            $iv,
        );

        if ($plain === false) {
            throw new DecryptException('Unable to decrypt payload.');
        }

        return $plain;
    }

    private function decryptMysqlCipherText(string $cipherText, string $key): string
    {
        $plain = openssl_decrypt(
            $cipherText,
            'aes-128-ecb',
            $this->mysqlAesKey($key, 16),
            OPENSSL_RAW_DATA,
        );

        if ($plain === false) {
            throw new DecryptException('Unable to decrypt encrypted QR payload.');
        }

        return $plain;
    }

    private function mysqlAesKey(string $key, int $bytes): string
    {
        $finalKey = array_fill(0, $bytes, 0);

        for ($i = 0, $length = strlen($key); $i < $length; $i++) {
            $finalKey[$i % $bytes] ^= ord($key[$i]);
        }

        return implode('', array_map('chr', $finalKey));
    }

    private function apiKey(): string
    {
        $key = (string) config('alertthis.encryption.key');

        if ($key === '') {
            throw new InvalidArgumentException('ENCRYPT_KEY is not configured.');
        }

        return hash('sha256', $key, true);
    }
}
