<?php

namespace Letopis\Laravel\Testing;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Letopis\Laravel\HistoryQuery;
use Letopis\Laravel\LetopisManager;
use Letopis\Laravel\PendingActivity;
use Letopis\Laravel\PendingBatch;
use Letopis\Laravel\PendingIngest;
use Letopis\Laravel\Resources\AdminResource;
use Letopis\Laravel\Resources\CollectionConfigResource;
use Letopis\Laravel\Resources\RuleResource;
use Letopis\Laravel\Responses\CollectionsResponse;
use Letopis\Laravel\Responses\FlowResponse;
use Letopis\Laravel\Responses\StateResponse;
use Letopis\Laravel\Responses\TicketResponse;
use Letopis\Laravel\Responses\VerifyResponse;
use PHPUnit\Framework\Assert;

/**
 * Test double for LetopisManager.
 *
 * Usage in tests:
 *
 *   $fake = Letopis::fake();
 *   // … run code that uses Letopis …
 *   $fake->assertIngestedState('crm.deals', 'd-1');
 *   $fake->assertIngestedDiff('crm.deals', 'd-1');
 *   $fake->assertDeleted('crm.deals', 'd-1');
 *   $fake->assertBatchSent();
 *   $fake->assertActivityCreated('recalc.prices');
 */
class FakeLetopis extends LetopisManager
{
    /** @var Request[] */
    private array $recorded = [];

    public function __construct()
    {
        parent::__construct([
            'base_url'     => 'http://letopis.fake',
            'api_key'      => 'test-key',
            'default_mode' => null,
            'timeout'      => 5,
            'retry'        => ['times' => 0],
        ]);

        Http::fake(function (Request $request) {
            $this->recorded[] = $request;
            return $this->fakeResponseFor($request);
        });
    }

    // -------------------------------------------------------------------------
    // Default fake responses
    // -------------------------------------------------------------------------

    private function fakeResponseFor(Request $request): \GuzzleHttp\Promise\PromiseInterface
    {
        $url = $request->url();

        if ($request->method() === 'GET' && str_contains($url, '/tickets/')) {
            return Http::response([
                'ticket_id' => 'tkt_fake',
                'status'    => 'stored',
            ], 200);
        }

        if ($request->method() === 'GET' && str_contains($url, '/state')) {
            return Http::response([
                'entity_id' => 'fake',
                'version'   => 1,
                'ts'        => now()->toIso8601String(),
                'deleted'   => false,
                'state'     => [],
            ], 200);
        }

        if ($request->method() === 'GET' && str_contains($url, '/history')) {
            return Http::response([
                'entity_id'   => 'fake',
                'events'      => [],
                'next_cursor' => null,
            ], 200);
        }

        if ($request->method() === 'GET' && str_contains($url, '/collections') && !str_contains($url, '/rules')) {
            return Http::response(['collections' => []], 200);
        }

        if ($request->method() === 'GET' && str_contains($url, '/flows/')) {
            return Http::response([
                'flow_id'     => 'f_fake',
                'nodes'       => [],
                'next_cursor' => null,
            ], 200);
        }

        if ($request->method() === 'POST' && str_contains($url, '/activities')) {
            return Http::response([
                'ticket_id'   => 'tkt_fake',
                'status'      => 'accepted',
                'activity_id' => 'act_fake',
                'flow_id'     => 'f_fake',
            ], 202);
        }

        // Ingest / batch → 202 Accepted
        return Http::response([
            'ticket_id' => 'tkt_fake',
            'status'    => 'accepted',
        ], 202);
    }

    // -------------------------------------------------------------------------
    // Assertions
    // -------------------------------------------------------------------------

    /** Assert a state-ingest was sent for the given collection+entity. */
    public function assertIngestedState(string $collection, string $entityId): void
    {
        $this->assertRequestMade('POST', "/collections/{$collection}/entities/{$entityId}/state");
    }

    /** Assert a diff-ingest was sent for the given collection+entity. */
    public function assertIngestedDiff(string $collection, string $entityId): void
    {
        $this->assertRequestMade('POST', "/collections/{$collection}/entities/{$entityId}/diff");
    }

    /** Assert a delete was sent for the given collection+entity. */
    public function assertDeleted(string $collection, string $entityId): void
    {
        $this->assertRequestMade('POST', "/collections/{$collection}/entities/{$entityId}/delete");
    }

    /** Assert a batch was sent. */
    public function assertBatchSent(): void
    {
        $this->assertRequestMade('POST', '/events:batch');
    }

    /** Assert an activity was created (optionally filtering by type). */
    public function assertActivityCreated(?string $type = null): void
    {
        $found = collect($this->recorded)
            ->filter(fn(Request $r) => $r->method() === 'POST' && str_ends_with($r->url(), '/activities'))
            ->when($type !== null, fn($c) => $c->filter(
                fn(Request $r) => ($r->data()['type'] ?? null) === $type
            ))
            ->isNotEmpty();

        Assert::assertTrue($found, $type
            ? "No activity of type [{$type}] was created."
            : 'No activity was created.'
        );
    }

    /** Assert nothing was sent to Letopis during the test. */
    public function assertNothingSent(): void
    {
        Assert::assertEmpty($this->recorded, 'Unexpected Letopis requests were recorded.');
    }

    /** Access all recorded requests for custom assertions. */
    public function recordedRequests(): array
    {
        return $this->recorded;
    }

    // -------------------------------------------------------------------------
    // Internal helper
    // -------------------------------------------------------------------------

    private function assertRequestMade(string $method, string $pathSuffix): void
    {
        $found = collect($this->recorded)
            ->contains(fn(Request $r) =>
                $r->method() === $method
                && str_contains($r->url(), $pathSuffix)
            );

        Assert::assertTrue($found, "Expected {$method} request to [{$pathSuffix}] was not recorded.");
    }
}
