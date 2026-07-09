<?php

namespace Letopis\Laravel\Resources;

use Letopis\Laravel\LetopisManager;

/**
 * Root-level admin operations (tenant & key management).
 * Requires a root-scoped key or an admin-scope tenant key.
 */
class AdminResource
{
    public function __construct(private readonly LetopisManager $manager) {}

    // -------------------------------------------------------------------------
    // Tenants
    // -------------------------------------------------------------------------

    public function listTenants(): array
    {
        $response = $this->manager->buildRequest()->get('/admin/tenants');
        $this->manager->throwIfFailed($response);
        return $response->json('tenants', []);
    }

    public function createTenant(array $tenant): array
    {
        $response = $this->manager->buildRequest()->post('/admin/tenants', $tenant);
        $this->manager->throwIfFailed($response);
        return $response->json();
    }

    public function deleteTenant(string $tenantId): void
    {
        $response = $this->manager->buildRequest()->delete("/admin/tenants/{$tenantId}");
        $this->manager->throwIfFailed($response);
    }

    // -------------------------------------------------------------------------
    // API keys
    // -------------------------------------------------------------------------

    public function listKeys(): array
    {
        $response = $this->manager->buildRequest()->get('/admin/keys');
        $this->manager->throwIfFailed($response);
        return $response->json('keys', []);
    }

    /**
     * Create a new API key. The plain-text key value is returned once and not stored.
     */
    public function createKey(array $params): array
    {
        $response = $this->manager->buildRequest()->post('/admin/keys', $params);
        $this->manager->throwIfFailed($response);
        return $response->json();
    }

    public function deleteKey(string $keyId): void
    {
        $response = $this->manager->buildRequest()->delete("/admin/keys/{$keyId}");
        $this->manager->throwIfFailed($response);
    }

    // -------------------------------------------------------------------------
    // Purge (right to be forgotten)
    // -------------------------------------------------------------------------

    public function purgeEntity(string $collection, string $entityId): array
    {
        $response = $this->manager->buildRequest()
            ->post("/collections/{$collection}/entities/{$entityId}:purge", [
                'confirm' => $entityId,
            ]);
        $this->manager->throwIfFailed($response);
        return $response->json();
    }

    public function purgeCollection(string $collection): array
    {
        $response = $this->manager->buildRequest()
            ->post("/collections/{$collection}:purge", ['confirm' => $collection]);
        $this->manager->throwIfFailed($response);
        return $response->json();
    }
}
