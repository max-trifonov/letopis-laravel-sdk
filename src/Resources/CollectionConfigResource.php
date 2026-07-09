<?php

namespace Letopis\Laravel\Resources;

use Letopis\Laravel\LetopisManager;

class CollectionConfigResource
{
    public function __construct(
        private readonly LetopisManager $manager,
        private readonly string $collection,
    ) {}

    private function url(): string
    {
        return "/collections/{$this->collection}/config";
    }

    /**
     * Read current config (defaults are annotated server-side).
     */
    public function get(): array
    {
        $response = $this->manager->buildRequest()->get($this->url());
        $this->manager->throwIfFailed($response);
        return $response->json();
    }

    /**
     * Write collection config. Only the fields you provide are updated.
     *
     * Example:
     *   ->put(['reliability_mode' => 'strict', 'snapshot_interval' => 50])
     */
    public function put(array $config): array
    {
        $response = $this->manager->buildRequest()->put($this->url(), $config);
        $this->manager->throwIfFailed($response);
        return $response->json();
    }
}
