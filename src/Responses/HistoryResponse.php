<?php

namespace Letopis\Laravel\Responses;

readonly class HistoryResponse
{
    /**
     * @param EventRecord[] $events
     */
    public function __construct(
        public string $entityId,
        public array $events,
        public ?string $nextCursor,
    ) {}

    public function hasMore(): bool
    {
        return $this->nextCursor !== null;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            entityId: $data['entity_id'],
            events: array_map(
                static fn(array $e) => EventRecord::fromArray($e),
                $data['events'] ?? [],
            ),
            nextCursor: $data['next_cursor'] ?? null,
        );
    }
}
