<?php

namespace Letopis\Laravel\Responses;

readonly class BatchReject
{
    public function __construct(
        public int $index,
        public string $errorCode,
        public string $errorMessage,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            index: $data['index'],
            errorCode: $data['error']['code'] ?? 'unknown',
            errorMessage: $data['error']['message'] ?? '',
        );
    }
}

readonly class BatchResponse
{
    /**
     * @param BatchReject[] $rejected
     */
    public function __construct(
        public string $ticketId,
        public int $accepted,
        public array $rejected,
        /** 'accepted' | 'partial' */
        public string $status,
    ) {}

    public function isPartial(): bool
    {
        return count($this->rejected) > 0;
    }

    public static function fromArray(array $data): self
    {
        return new self(
            ticketId: $data['ticket_id'],
            accepted: $data['accepted'] ?? 0,
            rejected: array_map(
                static fn(array $r) => BatchReject::fromArray($r),
                $data['rejected'] ?? [],
            ),
            status: isset($data['rejected']) && count($data['rejected']) > 0 ? 'partial' : 'accepted',
        );
    }
}
