<?php

namespace App\Security;

final class ApiToken
{
    public function __construct(private readonly string $secret)
    {
        if (strlen($secret) < 32) {
            throw new \InvalidArgumentException('APP_SECRET debe tener al menos 32 caracteres.');
        }
    }

    public function issue(string $identifier, ?int $now = null): string
    {
        $body = $this->encode(json_encode(['sub' => $identifier, 'exp' => ($now ?? time()) + 3600], JSON_THROW_ON_ERROR));
        return $body . '.' . $this->encode(hash_hmac('sha256', $body, $this->secret, true));
    }

    public function identifier(string $token, ?int $now = null): string
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2 || strlen($token) > 2048) {
            throw new \InvalidArgumentException('Token inválido.');
        }
        [$body, $signature] = $parts;
        if (!hash_equals($this->encode(hash_hmac('sha256', $body, $this->secret, true)), $signature)) {
            throw new \InvalidArgumentException('Firma inválida.');
        }
        $decoded = base64_decode(strtr($body, '-_', '+/'), true);
        $claims = $decoded === false ? null : json_decode($decoded, true);
        if (!is_array($claims) || !is_string($claims['sub'] ?? null) || !is_int($claims['exp'] ?? null) || $claims['exp'] <= ($now ?? time())) {
            throw new \InvalidArgumentException('Token no válido o caducado.');
        }
        return $claims['sub'];
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
