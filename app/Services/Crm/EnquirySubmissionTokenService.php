<?php

namespace App\Services\Crm;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Issues and verifies HMAC-signed session-bound submission tokens and per-render idempotency keys
 * without storing or exposing raw session IDs or visitor PII.
 */
final class EnquirySubmissionTokenService
{
    public const int MAX_AGE_SECONDS = 43200; // 12 hours

    public function __construct() {}

    /** @return array{submission_token: string, idempotency_key: string} */
    public function issue(Request $request): array
    {
        $payload = [
            'jti' => Str::ulid()->toBase32(),
            'iat' => now()->timestamp,
            'sid' => $this->sessionHash($request),
        ];

        $encoded = $this->base64UrlEncode((string) json_encode($payload, JSON_THROW_ON_ERROR));
        $signature = hash_hmac('sha256', $encoded, $this->signingKey());

        return [
            'submission_token' => $encoded.'.'.$signature,
            'idempotency_key' => 'vvm-'.Str::ulid()->toBase32(),
        ];
    }

    /** @return array{valid: bool, elapsed_seconds: int, reason: ?string} */
    public function verify(?string $token, Request $request): array
    {
        if (! is_string($token) || ! str_contains($token, '.')) {
            return ['valid' => false, 'elapsed_seconds' => 0, 'reason' => 'malformed'];
        }

        [$encoded, $signature] = explode('.', $token, 2);
        $expected = hash_hmac('sha256', $encoded, $this->signingKey());
        if (! hash_equals($expected, $signature)) {
            return ['valid' => false, 'elapsed_seconds' => 0, 'reason' => 'signature'];
        }

        $raw = $this->base64UrlDecode($encoded);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($decoded) || ! is_int($decoded['iat'] ?? null) || ! is_string($decoded['sid'] ?? null)) {
            return ['valid' => false, 'elapsed_seconds' => 0, 'reason' => 'payload'];
        }

        if (! hash_equals($decoded['sid'], $this->sessionHash($request))) {
            return ['valid' => false, 'elapsed_seconds' => 0, 'reason' => 'session_mismatch'];
        }

        $now = (int) now()->timestamp;
        $elapsed = $now - (int) $decoded['iat'];
        if ($elapsed < -60) {
            return ['valid' => false, 'elapsed_seconds' => 0, 'reason' => 'future_timestamp'];
        }

        if ($elapsed > self::MAX_AGE_SECONDS) {
            return ['valid' => false, 'elapsed_seconds' => $elapsed, 'reason' => 'expired'];
        }

        return [
            'valid' => true,
            'elapsed_seconds' => max(0, $elapsed),
            'reason' => null,
        ];
    }

    public function sessionHash(Request $request): string
    {
        return hash('sha256', (string) $request->session()->getId());
    }

    private function signingKey(): string
    {
        return (string) config('app.key', 'vvm-local-fallback-signing-key');
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private function base64UrlDecode(string $value): ?string
    {
        $remainder = strlen($value) % 4;
        if ($remainder > 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
