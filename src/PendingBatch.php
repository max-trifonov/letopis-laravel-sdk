<?php

namespace Letopis\Laravel;

use Letopis\Laravel\Responses\BatchResponse;

class PendingBatch
{
    private ?string $mode = null;
    private array $events = [];

    public function __construct(private readonly LetopisManager $manager) {}

    public function strict(): static  { $this->mode = 'strict';  return $this; }
    public function durable(): static { $this->mode = 'durable'; return $this; }
    public function fast(): static    { $this->mode = 'fast';    return $this; }

    /**
     * Add an event to the batch.
     *
     * @param  string  $type     'state' | 'diff' | 'delete'
     * @param  array   $payload  Same structure as the single-event endpoint body.
     */
    public function add(string $collection, string $entityId, string $type, array $payload): static
    {
        $this->events[] = [
            'collection' => $collection,
            'entity_id'  => $entityId,
            'type'       => $type,
            'payload'    => $payload,
        ];
        return $this;
    }

    public function addState(string $collection, string $entityId, array $state, array $extra = []): static
    {
        return $this->add($collection, $entityId, 'state', array_merge($extra, ['state' => $state]));
    }

    public function addDiff(string $collection, string $entityId, array $changes, array $extra = []): static
    {
        return $this->add($collection, $entityId, 'diff', array_merge($extra, ['changes' => $changes]));
    }

    public function addDelete(string $collection, string $entityId, array $meta = []): static
    {
        return $this->add($collection, $entityId, 'delete', $meta ?: []);
    }

    public function send(): BatchResponse
    {
        $response = $this->manager->buildRequest($this->mode)
            ->post('/events:batch', ['events' => $this->events]);

        $this->manager->throwIfFailed($response);
        return BatchResponse::fromArray($response->json());
    }
}
