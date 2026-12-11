<?php
/**
 * ROOTIFY - Pure PHP HS256 JWT Helper
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

final class JwtHelper
{
    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string
    {
        $remainder = strlen($data) % 4;
        if ($remainder > 0) {
            $data .= str_repeat('=', 4 - $remainder);
        }
        $decoded = base64_decode(strtr($data, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid base64url encoding');
        }
        return $decoded;
    }

    public static function encode(array $payload, ?int $ttlSeconds = null): string
    {
        $now = time();
        $ttl = $ttlSeconds ?? JWT_TTL_SECONDS;

        $header = ['typ' => 'JWT', 'alg' => 'HS256'];
        $claims = array_merge($payload, [
            'iat' => $now,
            'exp' => $now + $ttl,
            'iss' => APP_NAME,
        ]);

        $headerEncoded = self::base64UrlEncode(json_encode($header, JSON_THROW_ON_ERROR));
        $claimsEncoded = self::base64UrlEncode(json_encode($claims, JSON_THROW_ON_ERROR));
        $signingInput = $headerEncoded . '.' . $claimsEncoded;
        $signature = hash_hmac('sha256', $signingInput, JWT_SECRET, true);

        return $signingInput . '.' . self::base64UrlEncode($signature);
    }

    public static function decode(string $token): array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed token');
        }

        [$headerEncoded, $claimsEncoded, $signatureEncoded] = $parts;
        $header = json_decode(self::base64UrlDecode($headerEncoded), true);
        if (!is_array($header) || ($header['alg'] ?? '') !== 'HS256') {
            throw new RuntimeException('Unsupported token algorithm');
        }

        $signingInput = $headerEncoded . '.' . $claimsEncoded;
        $expectedSignature = hash_hmac('sha256', $signingInput, JWT_SECRET, true);
        $actualSignature = self::base64UrlDecode($signatureEncoded);

        if (!hash_equals($expectedSignature, $actualSignature)) {
            throw new RuntimeException('Invalid token signature');
        }

        $claims = json_decode(self::base64UrlDecode($claimsEncoded), true);
        if (!is_array($claims)) {
            throw new RuntimeException('Invalid token payload');
        }

        if (!isset($claims['exp']) || time() >= (int)$claims['exp']) {
            throw new RuntimeException('Token expired');
        }

        return $claims;
    }
}
