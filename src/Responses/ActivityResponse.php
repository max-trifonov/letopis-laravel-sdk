<?php

namespace Letopis\Laravel\Responses;

readonly class ActivityResponse
{
    public function __construct(
        public string $status,
        public string $activityId,
        public string $flowId,
        /** Present in strict mode (201) */
        public ?string $ticketId = null,
    ) {}

    public function isAccepted(): bool { return $this->status === 'accepted'; }
    public function isCreated(): bool  { return $this->status === 'created'; }

    public static function fromHttpResponse(\Illuminate\Http\Client\Response $response): self
    {
        $data = $response->json() ?? [];

        return new self(
            status: $response->status() === 201 ? 'created' : 'accepted',
            activityId: $data['activity_id'],
            flowId: $data['flow_id'],
            ticketId: $data['ticket_id'] ?? null,
        );
    }
}
