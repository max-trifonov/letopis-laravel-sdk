<?php

namespace Letopis\Laravel\Responses;

readonly class TicketResponse
{
    public function __construct(
        public string $ticketId,
        /** accepted | processing | stored | failed | partial */
        public string $status,
        public ?string $entityCollection = null,
        public ?string $entityId = null,
        public ?string $error = null,
        public ?string $createdAt = null,
        public ?string $updatedAt = null,
    ) {}

    public function isTerminal(): bool
    {
        return in_array($this->status, ['stored', 'failed', 'partial'], true);
    }

    public function isStored(): bool  { return $this->status === 'stored'; }
    public function isFailed(): bool  { return $this->status === 'failed'; }
    public function isPartial(): bool { return $this->status === 'partial'; }

    public static function fromArray(array $data): self
    {
        return new self(
            ticketId: $data['ticket_id'],
            status: $data['status'],
            entityCollection: $data['entity_collection'] ?? null,
            entityId: $data['entity_id'] ?? null,
            error: $data['error'] ?? null,
            createdAt: $data['created_at'] ?? null,
            updatedAt: $data['updated_at'] ?? null,
        );
    }
}
