<?php

namespace Letopis\Laravel\Tests\Unit;

use Letopis\Laravel\Exceptions\LetopisException;
use Letopis\Laravel\Webhooks\WebhookSignature;
use PHPUnit\Framework\TestCase;

class WebhookSignatureTest extends TestCase
{
    private string $secret = 'whsec_test1234';
    private string $body   = '{"entity_id":"d-1","version":17}';

    public function test_valid_signature_passes(): void
    {
        $signature = WebhookSignature::compute($this->secret, $this->body);
        WebhookSignature::verify($this->secret, $this->body, $signature);
        $this->addToAssertionCount(1);
    }

    public function test_wrong_secret_throws(): void
    {
        $signature = WebhookSignature::compute('wrong-secret', $this->body);
        $this->expectException(LetopisException::class);
        WebhookSignature::verify($this->secret, $this->body, $signature);
    }

    public function test_tampered_body_throws(): void
    {
        $signature = WebhookSignature::compute($this->secret, $this->body);
        $this->expectException(LetopisException::class);
        WebhookSignature::verify($this->secret, $this->body . ' ', $signature);
    }

    public function test_invalid_format_throws(): void
    {
        $this->expectException(LetopisException::class);
        WebhookSignature::verify($this->secret, $this->body, 'not-a-valid-signature');
    }

    public function test_compute_returns_sha256_prefix(): void
    {
        $sig = WebhookSignature::compute($this->secret, $this->body);
        $this->assertStringStartsWith('sha256=', $sig);
    }
}
