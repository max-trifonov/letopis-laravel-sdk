<?php

namespace Letopis\Laravel\Facades;

use Illuminate\Support\Facades\Facade;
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
use Letopis\Laravel\Testing\FakeLetopis;

/**
 * @method static PendingIngest       ingest(string $collection, string $entityId)
 * @method static PendingBatch        batch()
 * @method static HistoryQuery        history(string $collection, string $entityId)
 * @method static StateResponse       state(string $collection, string $entityId)
 * @method static StateResponse       stateAtVersion(string $collection, string $entityId, int $version)
 * @method static StateResponse       stateAt(string $collection, string $entityId, string $at)
 * @method static TicketResponse      ticket(string $ticketId)
 * @method static CollectionsResponse collections()
 * @method static PendingActivity     activity()
 * @method static FlowResponse        flow(string $flowId, ?string $cursor = null)
 * @method static array               entityFlows(string $collection, string $entityId)
 * @method static RuleResource        rules(string $collection)
 * @method static CollectionConfigResource collectionConfig(string $collection)
 * @method static AdminResource       admin()
 * @method static VerifyResponse      verify(string $collection, string $entityId)
 * @method static VerifyResponse      verifyCollection(string $collection)
 * @method static array               healthz()
 * @method static array               readyz()
 * @method static array               version()
 * @method static FakeLetopis         fake()
 *
 * @see LetopisManager
 */
class Letopis extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return LetopisManager::class;
    }

    public static function fake(): FakeLetopis
    {
        $fake = new FakeLetopis();
        static::swap($fake);
        return $fake;
    }
}
