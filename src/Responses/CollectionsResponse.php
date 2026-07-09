<?php

namespace Letopis\Laravel\Responses;

readonly class CollectionInfo
{
    public function __construct(
        public string $name,
        public int $entities,
        public int $events,
        public ?string $lastEventAt,
        public array $config,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            name: $data['name'],
            entities: $data['entities'] ?? 0,
            events: $data['events'] ?? 0,
            lastEventAt: $data['last_event_at'] ?? null,
            config: $data['config'] ?? [],
        );
    }
}

readonly class CollectionsResponse
{
    /**
     * @param CollectionInfo[] $collections
     */
    public function __construct(public array $collections) {}

    public static function fromArray(array $data): self
    {
        return new self(
            collections: array_map(
                static fn(array $c) => CollectionInfo::fromArray($c),
                $data['collections'] ?? [],
            ),
        );
    }
}
