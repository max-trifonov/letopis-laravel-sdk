<?php

namespace Letopis\Laravel\Tests\Feature;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Letopis\Laravel\Concerns\HasLetopisHistory;
use Letopis\Laravel\Facades\Letopis;
use Orchestra\Testbench\TestCase;

class HasLetopisHistoryTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [\Letopis\Laravel\LetopisServiceProvider::class];
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
        ]);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('widgets', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
    }

    public function test_created_event_is_recorded(): void
    {
        $fake = Letopis::fake();

        $widget = TestWidget::create(['name' => 'Foo']);

        $fake->assertIngestedState('widgets', (string) $widget->id);
    }

    public function test_updated_event_is_recorded(): void
    {
        $fake = Letopis::fake();

        $widget = TestWidget::create(['name' => 'Foo']);
        $widget->update(['name' => 'Bar']);

        $fake->assertIngestedDiff('widgets', (string) $widget->id);
    }

    public function test_deleted_event_is_recorded(): void
    {
        $fake = Letopis::fake();

        $widget = TestWidget::create(['name' => 'Foo']);
        $widget->delete();

        $fake->assertDeleted('widgets', (string) $widget->id);
    }

    public function test_event_is_deferred_until_transaction_commits(): void
    {
        $fake = Letopis::fake();

        DB::transaction(function () use ($fake) {
            TestWidget::create(['name' => 'Foo']);

            $this->assertCount(0, $fake->recordedRequests(), 'Event fired before the transaction committed.');
        });

        $this->assertCount(1, $fake->recordedRequests());
    }

    public function test_event_is_dropped_on_rollback(): void
    {
        $fake = Letopis::fake();

        try {
            DB::transaction(function () {
                TestWidget::create(['name' => 'Foo']);
                throw new \RuntimeException('force rollback');
            });
        } catch (\RuntimeException) {
            // expected
        }

        $fake->assertNothingSent();
    }
}

class TestWidget extends Model
{
    use HasLetopisHistory;

    protected $table = 'widgets';
    protected $fillable = ['name'];
}
