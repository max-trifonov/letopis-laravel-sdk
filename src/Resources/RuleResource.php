<?php

namespace Letopis\Laravel\Resources;

use Letopis\Laravel\LetopisManager;

class RuleResource
{
    public function __construct(
        private readonly LetopisManager $manager,
        private readonly string $collection,
    ) {}

    private function base(): string
    {
        return "/collections/{$this->collection}/rules";
    }

    public function list(): array
    {
        $response = $this->manager->buildRequest()->get($this->base());
        $this->manager->throwIfFailed($response);
        return $response->json('rules', []);
    }

    public function create(array $rule): array
    {
        $response = $this->manager->buildRequest()->post($this->base(), $rule);
        $this->manager->throwIfFailed($response);
        return $response->json();
    }

    public function get(string $ruleId): array
    {
        $response = $this->manager->buildRequest()->get("{$this->base()}/{$ruleId}");
        $this->manager->throwIfFailed($response);
        return $response->json();
    }

    public function update(string $ruleId, array $rule): array
    {
        $response = $this->manager->buildRequest()->put("{$this->base()}/{$ruleId}", $rule);
        $this->manager->throwIfFailed($response);
        return $response->json();
    }

    public function delete(string $ruleId): void
    {
        $response = $this->manager->buildRequest()->delete("{$this->base()}/{$ruleId}");
        $this->manager->throwIfFailed($response);
    }

    // -------------------------------------------------------------------------
    // DLQ
    // -------------------------------------------------------------------------

    public function dlq(string $ruleId, ?string $cursor = null): array
    {
        $query = $cursor !== null ? ['cursor' => $cursor] : [];
        $response = $this->manager->buildRequest()
            ->get("{$this->base()}/{$ruleId}/dlq", $query);
        $this->manager->throwIfFailed($response);
        return $response->json();
    }

    /** @param  string[]|null  $ids  null = redeliver all failed deliveries for the rule. */
    public function redeliver(string $ruleId, ?array $ids = null): int
    {
        $body = $ids !== null ? ['ids' => $ids] : new \stdClass();
        $response = $this->manager->buildRequest()
            ->post("{$this->base()}/{$ruleId}/dlq:redeliver", $body);
        $this->manager->throwIfFailed($response);
        return $response->json('requeued', 0);
    }
}
