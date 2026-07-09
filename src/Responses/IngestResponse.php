<?php

namespace Letopis\Laravel\Responses;

readonly class IngestResponse
{
    public function __construct(
        /** 'accepted' (202) | 'created' (201) | 'no_changes' (200) */
        public string $status,
        /** Present when status=accepted or status=partial */
        public ?string $ticketId = null,
        /** Present when status=created (strict mode) */
        public ?string $entityId = null,
        public ?int $version = null,
        public ?int $changesCount = null,
    ) {}

    public function isAccepted(): bool
    {
        return $this->status === 'accepted';
    }

    public function isCreated(): bool
    {
        return $this->status === 'created';
    }

    public function isNoChanges(): bool
    {
        return $this->status === 'no_changes';
    }

    public static function fromHttpResponse(\Illuminate\Http\Client\Response $response): self
    {
        $data = $response->json() ?? [];

        return match ($response->status()) {
            200 => new self(status: 'no_changes'),
            201 => new self(
                status: 'created',
                entityId: $data['entity_id'] ?? null,
                version: $data['version'] ?? null,
                changesCount: $data['changes_count'] ?? null,
            ),
            default => new self(
                status: 'accepted',
                ticketId: $data['ticket_id'] ?? null,
            ),
        };
    }
}
