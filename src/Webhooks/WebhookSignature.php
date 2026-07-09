<?php

namespace Letopis\Laravel\Webhooks;

use Letopis\Laravel\Exceptions\LetopisException;

class WebhookSignature
{
    /**
     * Verify the HMAC-SHA256 signature sent by Letopis on incoming webhooks.
     *
     * @param  string  $secret   Plain-text secret configured in the rule's secret_ref.
     * @param  string  $rawBody  Raw request body bytes (do NOT json_decode first).
     * @param  string  $header   Value of the X-HM-Signature header, e.g. "sha256=abcdef…".
     * @throws LetopisException  If the signature does not match.
     */
    public static function verify(string $secret, string $rawBody, string $header): void
    {
        if (!str_starts_with($header, 'sha256=')) {
            throw new LetopisException('Invalid signature format — expected "sha256=<hex>".');
        }

        $expected = 'sha256=' . hash_hmac('sha256', $rawBody, $secret);

        if (!hash_equals($expected, $header)) {
            throw new LetopisException('Webhook signature mismatch.');
        }
    }

    /**
     * Compute the signature for a payload (useful for testing).
     */
    public static function compute(string $secret, string $rawBody): string
    {
        return 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
    }
}
