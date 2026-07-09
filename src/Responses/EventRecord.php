<?php

namespace Letopis\Laravel\Responses;

readonly class EventRecord
{
    public function __construct(
        public int $version,
        public string $op,
        public ?string $authorId,
        public ?string $source,
        public ?string $tsSource,
        public string $tsReceived,
        public ?string $tsStored,
        public array $changes,
        public ?array $meta,
        public ?array $integrity,
        public ?array $flow,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            version: $data['version'],
            op: $data['op'],
            authorId: $data['author_id'] ?? null,
            source: $data['source'] ?? null,
            tsSource: $data['ts_source'] ?? null,
            tsReceived: $data['ts_received'],
            tsStored: $data['ts_stored'] ?? null,
            changes: $data['changes'] ?? [],
            meta: $data['meta'] ?? null,
            integrity: $data['integrity'] ?? null,
            flow: $data['flow'] ?? null,
        );
    }
}
