<?php

namespace Letopis\Laravel;

use Letopis\Laravel\Responses\HistoryResponse;

class HistoryQuery
{
    private array $params = [];

    public function __construct(
        private readonly LetopisManager $manager,
        private readonly string $collection,
        private readonly string $entityId,
    ) {}

    public function from(string $date): static
    {
        $this->params['from'] = $date;
        return $this;
    }

    public function to(string $date): static
    {
        $this->params['to'] = $date;
        return $this;
    }

    public function authorId(string $authorId): static
    {
        $this->params['author_id'] = $authorId;
        return $this;
    }

    public function op(string $op): static
    {
        $this->params['op'] = $op;
        return $this;
    }

    public function path(string $path): static
    {
        $this->params['path'] = $path;
        return $this;
    }

    public function source(string $source): static
    {
        $this->params['source'] = $source;
        return $this;
    }

    public function flowId(string $flowId): static
    {
        $this->params['flow_id'] = $flowId;
        return $this;
    }

    public function limit(int $limit): static
    {
        $this->params['limit'] = $limit;
        return $this;
    }

    public function cursor(string $cursor): static
    {
        $this->params['cursor'] = $cursor;
        return $this;
    }

    /** @param  string  $field  'version' | 'ts_source' | 'ts_received' */
    public function orderBy(string $field, string $direction = 'desc'): static
    {
        $this->params['order_by'] = $field;
        $this->params['order']    = $direction;
        return $this;
    }

    /** 'native' (default) | 'json-patch' */
    public function format(string $format): static
    {
        $this->params['format'] = $format;
        return $this;
    }

    public function get(): HistoryResponse
    {
        $response = $this->manager->buildRequest()
            ->get(
                "/collections/{$this->collection}/entities/{$this->entityId}/history",
                $this->params,
            );

        $this->manager->throwIfFailed($response);
        return HistoryResponse::fromArray($response->json());
    }
}
