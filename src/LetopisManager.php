<?php

namespace Letopis\Laravel;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Letopis\Laravel\Exceptions\AuthenticationException;
use Letopis\Laravel\Exceptions\AuthorizationException;
use Letopis\Laravel\Exceptions\ConflictException;
use Letopis\Laravel\Exceptions\LetopisException;
use Letopis\Laravel\Exceptions\NotFoundException;
use Letopis\Laravel\Exceptions\PayloadTooLargeException;
use Letopis\Laravel\Exceptions\PluginRejectionException;
use Letopis\Laravel\Exceptions\RateLimitException;
use Letopis\Laravel\Exceptions\ServerException;
use Letopis\Laravel\Exceptions\ValidationException;
use Letopis\Laravel\Resources\AdminResource;
use Letopis\Laravel\Resources\CollectionConfigResource;
use Letopis\Laravel\Resources\RuleResource;
use Letopis\Laravel\Responses\CollectionsResponse;
use Letopis\Laravel\Responses\FlowResponse;
use Letopis\Laravel\Responses\HistoryResponse;
use Letopis\Laravel\Responses\IngestResponse;
use Letopis\Laravel\Responses\StateResponse;
use Letopis\Laravel\Responses\TicketResponse;
use Letopis\Laravel\Responses\VerifyResponse;
use Letopis\Laravel\Testing\FakeLetopis;

class LetopisManager
{
    public function __construct(protected array $config) {}

    public function getDefaultSource(): ?string
    {
        $source = $this->config['source'] ?? null;
        return ($source !== null && $source !== '') ? $source : null;
    }

    // -------------------------------------------------------------------------
    // HTTP client
    // -------------------------------------------------------------------------

    public function buildRequest(?string $mode = null): PendingRequest
    {
        $headers = ['Accept' => 'application/json'];

        $effectiveMode = $mode ?? $this->config['default_mode'] ?? null;
        if ($effectiveMode !== null) {
            $headers['X-Letopis-Mode'] = $effectiveMode;
        }

        $baseUrl = rtrim($this->config['base_url'], '/') . '/api/v1';

        $request = Http::baseUrl($baseUrl)
            ->withToken($this->config['api_key'])
            ->withHeaders($headers)
            ->timeout($this->config['timeout'] ?? 30)
            ->acceptJson();

        $retryTimes = (int) ($this->config['retry']['times'] ?? 3);
        if ($retryTimes > 0) {
            $request = $request->retry(
                $retryTimes,
                (int) ($this->config['retry']['sleep'] ?? 200),
                fn(\Throwable $e) => $e instanceof ConnectionException,
                throw: false,
            );
        }

        return $request;
    }

    // -------------------------------------------------------------------------
    // Ingest
    // -------------------------------------------------------------------------

    public function ingest(string $collection, string $entityId): PendingIngest
    {
        return new PendingIngest($this, $collection, $entityId);
    }

    public function batch(): PendingBatch
    {
        return new PendingBatch($this);
    }

    // -------------------------------------------------------------------------
    // History / State
    // -------------------------------------------------------------------------

    public function history(string $collection, string $entityId): HistoryQuery
    {
        return new HistoryQuery($this, $collection, $entityId);
    }

    public function state(string $collection, string $entityId): StateResponse
    {
        $response = $this->buildRequest()
            ->get("/collections/{$collection}/entities/{$entityId}/state");

        $this->throwIfFailed($response);
        return StateResponse::fromArray($response->json());
    }

    public function stateAtVersion(string $collection, string $entityId, int $version): StateResponse
    {
        $response = $this->buildRequest()
            ->get("/collections/{$collection}/entities/{$entityId}/state", ['version' => $version]);

        $this->throwIfFailed($response);
        return StateResponse::fromArray($response->json());
    }

    public function stateAt(string $collection, string $entityId, string $at): StateResponse
    {
        $response = $this->buildRequest()
            ->get("/collections/{$collection}/entities/{$entityId}/state", ['at' => $at]);

        $this->throwIfFailed($response);
        return StateResponse::fromArray($response->json());
    }

    // -------------------------------------------------------------------------
    // Tickets
    // -------------------------------------------------------------------------

    public function ticket(string $ticketId): TicketResponse
    {
        $response = $this->buildRequest()->get("/tickets/{$ticketId}");
        $this->throwIfFailed($response);
        return TicketResponse::fromArray($response->json());
    }

    // -------------------------------------------------------------------------
    // Collections
    // -------------------------------------------------------------------------

    public function collections(): CollectionsResponse
    {
        $response = $this->buildRequest()->get('/collections');
        $this->throwIfFailed($response);
        return CollectionsResponse::fromArray($response->json());
    }

    // -------------------------------------------------------------------------
    // Activities & flows
    // -------------------------------------------------------------------------

    public function activity(): PendingActivity
    {
        return new PendingActivity($this);
    }

    public function flow(string $flowId, ?string $cursor = null): FlowResponse
    {
        $query = $cursor !== null ? ['cursor' => $cursor] : [];
        $response = $this->buildRequest()->get("/flows/{$flowId}", $query);
        $this->throwIfFailed($response);
        return FlowResponse::fromArray($response->json());
    }

    public function entityFlows(string $collection, string $entityId): array
    {
        $response = $this->buildRequest()
            ->get("/collections/{$collection}/entities/{$entityId}/flows");
        $this->throwIfFailed($response);
        return $response->json('flows', []);
    }

    // -------------------------------------------------------------------------
    // Rules / Config / Admin
    // -------------------------------------------------------------------------

    public function rules(string $collection): RuleResource
    {
        return new RuleResource($this, $collection);
    }

    public function collectionConfig(string $collection): CollectionConfigResource
    {
        return new CollectionConfigResource($this, $collection);
    }

    public function admin(): AdminResource
    {
        return new AdminResource($this);
    }

    // -------------------------------------------------------------------------
    // Hash-chain integrity
    // -------------------------------------------------------------------------

    public function verify(string $collection, string $entityId): VerifyResponse
    {
        $response = $this->buildRequest()
            ->post("/collections/{$collection}/entities/{$entityId}:verify");
        $this->throwIfFailed($response);
        return VerifyResponse::fromArray($response->json());
    }

    public function verifyCollection(string $collection): VerifyResponse
    {
        $response = $this->buildRequest()->post("/collections/{$collection}:verify");
        $this->throwIfFailed($response);
        return VerifyResponse::fromArray($response->json());
    }

    // -------------------------------------------------------------------------
    // Health / meta
    // -------------------------------------------------------------------------

    public function healthz(): array
    {
        $response = Http::baseUrl(rtrim($this->config['base_url'], '/'))
            ->timeout(10)
            ->get('/healthz');
        return $response->json() ?? [];
    }

    public function readyz(): array
    {
        $response = Http::baseUrl(rtrim($this->config['base_url'], '/'))
            ->timeout(10)
            ->get('/readyz');
        return $response->json() ?? [];
    }

    public function version(): array
    {
        $response = $this->buildRequest()->get('/version');
        return $response->json() ?? [];
    }

    // -------------------------------------------------------------------------
    // Internal helpers (used by PendingIngest, PendingBatch, etc.)
    // -------------------------------------------------------------------------

    public function parseIngestResponse(Response $response): IngestResponse
    {
        $this->throwIfFailed($response);
        return IngestResponse::fromHttpResponse($response);
    }

    public function throwIfFailed(Response $response): void
    {
        if ($response->successful()) {
            return;
        }

        $body = $response->json() ?? [];
        $error = $body['error'] ?? [];
        $message = $error['message'] ?? $response->body();
        $code = $error['code'] ?? 'unknown';
        $details = $error['details'] ?? [];

        throw match ($response->status()) {
            400 => new ValidationException($message, $code, $details),
            401 => new AuthenticationException($message),
            403 => new AuthorizationException($message, $code),
            404 => new NotFoundException($message),
            409 => new ConflictException($message, $code),
            413 => new PayloadTooLargeException($message),
            422 => new PluginRejectionException($message),
            429 => new RateLimitException(
                $message,
                (int) ($response->header('Retry-After') ?? 0),
            ),
            503 => new ServerException($message, 503),
            default => new LetopisException($message, $code, $response->status()),
        };
    }

    // -------------------------------------------------------------------------
    // Testing
    // -------------------------------------------------------------------------

    public static function fake(): FakeLetopis
    {
        $fake = new FakeLetopis();
        app()->instance(LetopisManager::class, $fake);
        return $fake;
    }
}
