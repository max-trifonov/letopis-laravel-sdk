<?php

namespace Letopis\Laravel\Responses;

readonly class FlowNode
{
    public function __construct(
        /** 'event' | 'activity' */
        public string $kind,
        public string $tsReceived,
        public array $causedBy,
        // event-only fields
        public ?string $collection = null,
        public ?string $entityId = null,
        public ?int $version = null,
        public ?string $op = null,
        public ?string $step = null,
        // activity-only fields
        public ?string $activityId = null,
        public ?string $type = null,
        public ?array $refs = null,
        public ?array $data = null,
    ) {}

    public function isEvent(): bool    { return $this->kind === 'event'; }
    public function isActivity(): bool { return $this->kind === 'activity'; }

    public static function fromArray(array $data): self
    {
        return new self(
            kind: $data['kind'],
            tsReceived: $data['ts_received'],
            causedBy: $data['caused_by'] ?? [],
            collection: $data['collection'] ?? null,
            entityId: $data['entity_id'] ?? null,
            version: $data['version'] ?? null,
            op: $data['op'] ?? null,
            step: $data['step'] ?? null,
            activityId: $data['activity_id'] ?? null,
            type: $data['type'] ?? null,
            refs: $data['refs'] ?? null,
            data: $data['data'] ?? null,
        );
    }
}

readonly class FlowResponse
{
    /**
     * @param FlowNode[] $nodes
     */
    public function __construct(
        public string $flowId,
        public array $nodes,
        public ?string $nextCursor,
    ) {}

    public function hasMore(): bool
    {
        return $this->nextCursor !== null;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            flowId: $data['flow_id'],
            nodes: array_map(
                static fn(array $n) => FlowNode::fromArray($n),
                $data['nodes'] ?? [],
            ),
            nextCursor: $data['next_cursor'] ?? null,
        );
    }
}
