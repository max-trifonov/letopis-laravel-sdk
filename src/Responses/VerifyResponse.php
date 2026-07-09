<?php

namespace Letopis\Laravel\Responses;

readonly class VerifyResponse
{
    public function __construct(
        public bool $valid,
        public ?int $brokenAtVersion = null,
        public bool $purged = false,
        public ?string $auditRef = null,
        /** Present when verify was submitted async (collection-wide verify) */
        public ?string $ticketId = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            valid: $data['valid'] ?? false,
            brokenAtVersion: $data['broken_at_version'] ?? null,
            purged: $data['purged'] ?? false,
            auditRef: $data['audit_ref'] ?? null,
            ticketId: $data['ticket_id'] ?? null,
        );
    }
}
