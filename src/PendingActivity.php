<?php

namespace Letopis\Laravel;

use Letopis\Laravel\Responses\ActivityResponse;

class PendingActivity
{
    private ?string $mode = null;
    private array $payload = [];

    public function __construct(private readonly LetopisManager $manager)
    {
        if ($source = $manager->getDefaultSource()) {
            $this->payload['source'] = $source;
        }
    }

    public function strict(): static  { $this->mode = 'strict';  return $this; }
    public function durable(): static { $this->mode = 'durable'; return $this; }
    public function fast(): static    { $this->mode = 'fast';    return $this; }

    public function type(string $type): static
    {
        $this->payload['type'] = $type;
        return $this;
    }

    public function activityId(string $activityId): static
    {
        $this->payload['activity_id'] = $activityId;
        return $this;
    }

    public function flowId(string $flowId): static
    {
        $this->payload['flow_id'] = $flowId;
        return $this;
    }

    public function authorId(string $authorId): static
    {
        $this->payload['author_id'] = $authorId;
        return $this;
    }

    public function source(string $source): static
    {
        $this->payload['source'] = $source;
        return $this;
    }

    public function tsSource(string $tsSource): static
    {
        $this->payload['ts_source'] = $tsSource;
        return $this;
    }

    public function causedBy(array $causedBy): static
    {
        $this->payload['caused_by'] = $causedBy;
        return $this;
    }

    public function refs(array $refs): static
    {
        $this->payload['refs'] = $refs;
        return $this;
    }

    public function data(array $data): static
    {
        $this->payload['data'] = $data;
        return $this;
    }

    public function meta(array $meta): static
    {
        $this->payload['meta'] = $meta;
        return $this;
    }

    public function create(): ActivityResponse
    {
        $response = $this->manager->buildRequest($this->mode)
            ->post('/activities', $this->payload ?: new \stdClass());

        $this->manager->throwIfFailed($response);
        return ActivityResponse::fromHttpResponse($response);
    }
}
