<?php

namespace Letopis\Laravel\Tests\Feature;

use Letopis\Laravel\Facades\Letopis;
use Letopis\Laravel\Testing\FakeLetopis;
use Orchestra\Testbench\TestCase;

class FakeLetopisTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [\Letopis\Laravel\LetopisServiceProvider::class];
    }

    protected function getPackageAliases($app): array
    {
        return ['Letopis' => \Letopis\Laravel\Facades\Letopis::class];
    }

    public function test_fake_records_state_ingest(): void
    {
        $fake = Letopis::fake();
        $this->assertInstanceOf(FakeLetopis::class, $fake);

        Letopis::ingest('crm.deals', 'd-1')
            ->authorId('42')
            ->state(['title' => 'Deal #1', 'amount' => 250]);

        $fake->assertIngestedState('crm.deals', 'd-1');
    }

    public function test_fake_records_diff_ingest(): void
    {
        $fake = Letopis::fake();

        Letopis::ingest('crm.deals', 'd-1')
            ->diff([['path' => 'amount', 'op' => 'change', 'old' => 100, 'new' => 250]]);

        $fake->assertIngestedDiff('crm.deals', 'd-1');
    }

    public function test_fake_records_delete(): void
    {
        $fake = Letopis::fake();
        Letopis::ingest('crm.deals', 'd-1')->delete();
        $fake->assertDeleted('crm.deals', 'd-1');
    }

    public function test_fake_records_batch(): void
    {
        $fake = Letopis::fake();

        Letopis::batch()
            ->addState('crm.deals', 'd-1', ['amount' => 100])
            ->addState('crm.deals', 'd-2', ['amount' => 200])
            ->send();

        $fake->assertBatchSent();
    }

    public function test_fake_records_activity(): void
    {
        $fake = Letopis::fake();

        Letopis::activity()
            ->type('recalc.prices')
            ->authorId('42')
            ->data(['recalced' => 17])
            ->create();

        $fake->assertActivityCreated('recalc.prices');
    }

    public function test_nothing_sent_assertion_passes_on_empty(): void
    {
        $fake = Letopis::fake();
        $fake->assertNothingSent();
    }

    public function test_history_query_returns_fake_response(): void
    {
        Letopis::fake();

        $history = Letopis::history('crm.deals', 'd-1')->limit(10)->get();

        $this->assertSame('fake', $history->entityId);
        $this->assertEmpty($history->events);
        $this->assertNull($history->nextCursor);
    }

    public function test_state_returns_fake_response(): void
    {
        Letopis::fake();

        $state = Letopis::state('crm.deals', 'd-1');

        $this->assertSame('fake', $state->entityId);
        $this->assertSame(1, $state->version);
        $this->assertFalse($state->deleted);
    }
}
