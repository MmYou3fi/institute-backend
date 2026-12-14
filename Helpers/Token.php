<?php

declare(strict_types=1);

namespace Helpers;

use Core\Env;
use JsonException;
use RuntimeException;

final class Token
{
    private const ALGORITHM = 'HS256';
    private const ISSUER = 'kooch-eim';
    private const VALID_ROLES = ['admin', 'teacher', 'student'];

    public static function generate(int $userId, string $role): string
    {
        $issuedAt = time();
        $ttl = max(300, (int) Env::get('JWT_TTL', '28800'));

        try {
            $headerJson = json_encode(
                ['typ' => 'JWT', 'alg' => self::ALGORITHM],
                JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
            );
            $payloadJson = json_encode([
                'iss' => self::ISSUER,
                'sub' => (string) $userId,
                'jti' => bin2hex(random_bytes(8)),
                'user_id' => $userId,
                'role' => $role,
                'iat' => $issuedAt,
                'nbf' => $issuedAt,
                'exp' => $issuedAt + $ttl,
            ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new RuntimeException('JWT payload could not be encoded.', 0, $exception);
        }

        $header = self::base64UrlEncode($headerJson);
        $payload = self::base64UrlEncode($payloadJson);
        $signature = self::base64UrlEncode(
            hash_hmac('sha256', $header . '.' . $payload, self::secret(), true)
        );

        return $header . '.' . $payload . '.' . $signature;
    }

    public static function verify(string $token): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        if ($encodedHeader === '' || $encodedPayload === '' || $encodedSignature === '') {
            return null;
        }

        $headerRaw = self::base64UrlDecode($encodedHeader);
        $payloadRaw = self::base64UrlDecode($encodedPayload);
        $signatureRaw = self::base64UrlDecode($encodedSignature);
        if ($headerRaw === null || $payloadRaw === null || $signatureRaw === null) {
            return null;
        }

        try {
            $header = json_decode($headerRaw, true, 16, JSON_THROW_ON_ERROR);
            $payload = json_decode($payloadRaw, true, 32, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return null;
        }

        if (!is_array($header) || !is_array($payload)) {
            return null;
        }
        if (($header['alg'] ?? null) !== self::ALGORITHM || (($header['typ'] ?? 'JWT') !== 'JWT')) {
            return null;
        }

        $expected = hash_hmac('sha256', $encodedHeader . '.' . $encodedPayload, self::secret(), true);
        if (!hash_equals($expected, $signatureRaw)) {
            return null;
        }

        if (
            !isset($payload['user_id'], $payload['role'], $payload['iat'], $payload['exp'])
            || !is_int($payload['user_id'])
            || $payload['user_id'] <= 0
            || !is_string($payload['role'])
            || !in_array($payload['role'], self::VALID_ROLES, true)
            || !is_int($payload['iat'])
            || !is_int($payload['exp'])
        ) {
            return null;
        }

        if (isset($payload['iss']) && $payload['iss'] !== self::ISSUER) {
            return null;
        }

        $now = time();
        if ($payload['iat'] > ($now + 60)) {
            return null;
        }
        if (isset($payload['nbf']) && (!is_int($payload['nbf']) || $payload['nbf'] > ($now + 60))) {
            return null;
        }
        if ($payload['exp'] <= $now) {
            return null;
        }

        return $payload;
    }

    private static function secret(): string
    {
        $secret = Env::get('JWT_SECRET', '');

        if (strlen($secret) < 32) {
            throw new RuntimeException('JWT_SECRET is missing or too short in .env');
        }

        return $secret;
    }

    private static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $data): ?string
    {
        if (preg_match('/^[A-Za-z0-9_-]+$/D', $data) !== 1) {
            return null;
        }

        $remainder = strlen($data) % 4;
        if ($remainder === 1) {
            return null;
        }
        if ($remainder !== 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
