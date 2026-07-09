<?php

namespace Letopis\Laravel;

use Letopis\Laravel\Data\Change;
use Letopis\Laravel\Responses\IngestResponse;

class PendingIngest
{
    private ?string $mode = null;
    private array $meta = [];

    public function __construct(
        private readonly LetopisManager $manager,
        private readonly string $collection,
        private readonly string $entityId,
    ) {
        if ($source = $manager->getDefaultSource()) {
            $this->meta['source'] = $source;
        }
    }

    // -------------------------------------------------------------------------
    // Reliability mode
    // -------------------------------------------------------------------------

    public function strict(): static
    {
        $this->mode = 'strict';
        return $this;
    }

    public function durable(): static
    {
        $this->mode = 'durable';
        return $this;
    }

    public function fast(): static
    {
        $this->mode = 'fast';
        return $this;
    }

    // -------------------------------------------------------------------------
    // Metadata
    // -------------------------------------------------------------------------

    public function authorId(string $authorId): static
    {
        $this->meta['author_id'] = $authorId;
        return $this;
    }

    public function source(string $source): static
    {
        $this->meta['source'] = $source;
        return $this;
    }

    public function tsSource(string $tsSource): static
    {
        $this->meta['ts_source'] = $tsSource;
        return $this;
    }

    public function meta(array $meta): static
    {
        $this->meta['meta'] = $meta;
        return $this;
    }

    public function eventId(string $eventId): static
    {
        $this->meta['event_id'] = $eventId;
        return $this;
    }

    /** Alias for eventId(), matches the Idempotency-Key header semantics. */
    public function idempotencyKey(string $key): static
    {
        return $this->eventId($key);
    }

    public function expectedVersion(int $version): static
    {
        $this->meta['expected_version'] = $version;
        return $this;
    }

    public function op(string $op): static
    {
        $this->meta['op'] = $op;
        return $this;
    }

    public function flow(string $flowId, array $causedBy = [], ?string $step = null): static
    {
        $flow = ['flow_id' => $flowId];
        if ($causedBy) $flow['caused_by'] = $causedBy;
        if ($step !== null) $flow['step'] = $step;
        $this->meta['flow'] = $flow;
        return $this;
    }

    // -------------------------------------------------------------------------
    // Terminal methods
    // -------------------------------------------------------------------------

    /**
     * Ingest a full entity state; the server computes the diff.
     */
    public function state(array $state): IngestResponse
    {
        $payload = array_merge($this->meta, ['state' => $state]);
        $response = $this->manager->buildRequest($this->mode)
            ->post("/collections/{$this->collection}/entities/{$this->entityId}/state", $payload);

        return $this->manager->parseIngestResponse($response);
    }

    /**
     * Ingest a pre-computed diff.
     *
     * @param  Change[]|array[]  $changes  Change objects or plain arrays.
     */
    public function diff(array $changes): IngestResponse
    {
        $serialized = array_map(
            static fn($c) => $c instanceof Change ? $c->toArray() : $c,
            $changes,
        );

        $payload = array_merge($this->meta, ['changes' => $serialized]);
        $response = $this->manager->buildRequest($this->mode)
            ->post("/collections/{$this->collection}/entities/{$this->entityId}/diff", $payload);

        return $this->manager->parseIngestResponse($response);
    }

    /**
     * Record a delete event.
     */
    public function delete(): IngestResponse
    {
        $response = $this->manager->buildRequest($this->mode)
            ->post("/collections/{$this->collection}/entities/{$this->entityId}/delete", $this->meta ?: new \stdClass());

        return $this->manager->parseIngestResponse($response);
    }
}
