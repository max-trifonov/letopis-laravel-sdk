<?php

namespace Letopis\Laravel\Responses;

readonly class StateResponse
{
    public function __construct(
        public string $entityId,
        public int $version,
        public string $ts,
        public bool $deleted,
        public ?array $state,
        public ?int $snapshotVersion,
        public ?int $eventsApplied,
    ) {}

    public static function fromArray(array $data): self
    {
        $reconstructed = $data['reconstructed_from'] ?? [];

        return new self(
            entityId: $data['entity_id'],
            version: $data['version'],
            ts: $data['ts'],
            deleted: $data['deleted'] ?? false,
            state: $data['state'] ?? null,
            snapshotVersion: $reconstructed['snapshot_version'] ?? null,
            eventsApplied: $reconstructed['events_applied'] ?? null,
        );
    }
}
