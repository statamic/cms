<?php

namespace Tests\Feature\Utilities;

use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Events\SearchIndexUpdated;
use Statamic\Facades\User;
use Statamic\Search\Index;
use Statamic\Search\UpdateIndexJob;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class UpdateSearchTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    public function setUp(): void
    {
        parent::setUp();

        Event::fake([SearchIndexUpdated::class]);
    }

    public function tearDown(): void
    {
        // Reset the static state of the Index class
        Index::resolveNameUsing(null);

        parent::tearDown();
    }

    private function setUpIndexes()
    {
        $this->setSites([
            'en' => ['url' => '/', 'locale' => 'en'],
            'fr' => ['url' => '/fr/', 'locale' => 'fr'],
        ]);

        config(['statamic.search.indexes' => [
            'test' => ['driver' => 'null'],
            'localized' => ['driver' => 'null', 'sites' => ['en', 'fr']],
        ]]);
    }

    private function update(array $indexes)
    {
        return $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->post(cp_route('utilities.search.update'), ['indexes' => $indexes]);
    }

    private function assertIndexesUpdated(array $names)
    {
        $updated = Event::dispatched(SearchIndexUpdated::class)->map(fn ($event) => $event[0]->index->name());

        $this->assertEquals($names, $updated->all());
    }

    #[Test]
    public function it_updates_the_selected_indexes()
    {
        $this->setUpIndexes();

        $this->update(['test::null', 'localized_fr::fr'])->assertSessionHas('success', 'Update successful.');

        $this->assertIndexesUpdated(['test', 'localized_fr']);
    }

    #[Test]
    public function it_queues_the_selected_indexes_on_an_async_queue()
    {
        Queue::fake();

        config([
            'queue.default' => 'sync',
            'statamic.search.queue_connection' => 'redis',
            'statamic.search.queue' => 'indexing',
        ]);

        $this->setUpIndexes();

        $this->update(['test::null', 'localized_fr::fr'])->assertSessionHas('success', 'Search index update queued.');

        $this->assertIndexesUpdated([]);

        $pushed = Queue::pushed(UpdateIndexJob::class);
        $this->assertEquals([['test', null], ['localized', 'fr']], $pushed->map(fn ($job) => [$job->name, $job->locale])->all());
        $this->assertEquals([['redis', 'indexing']], $pushed->map(fn ($job) => [$job->connection, $job->queue])->unique()->values()->all());

        // Running the queued jobs performs the actual update.
        $pushed->each->handle();

        $this->assertIndexesUpdated(['test', 'localized_fr']);
    }

    #[Test]
    public function it_updates_inline_when_the_configured_connection_uses_the_sync_driver()
    {
        config([
            'statamic.search.queue_connection' => 'inline',
            'queue.connections.inline.driver' => 'sync',
        ]);

        $this->setUpIndexes();

        $this->update(['test::null'])->assertSessionHas('success', 'Update successful.');

        $this->assertIndexesUpdated(['test']);
    }

    #[Test]
    public function it_updates_the_selected_indexes_when_the_names_have_been_customized()
    {
        // When a custom resolver prefixes the name, the resolved name can no longer be
        // reversed back into the configured handle by string manipulation.
        Index::resolveNameUsing(fn ($name, $locale) => 'prefix_'.($locale ? $name.'_'.$locale : $name));

        $this->setUpIndexes();

        $this->update(['prefix_test::null', 'prefix_localized_fr::fr'])->assertSessionHas('success');

        $this->assertIndexesUpdated(['prefix_test', 'prefix_localized_fr']);
    }

    #[Test]
    public function it_errors_when_the_index_doesnt_exist()
    {
        $this->setUpIndexes();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Search index [unknown] is not defined.');

        $this->withoutExceptionHandling()->update(['unknown::null']);
    }

    #[Test]
    public function it_queues_nothing_when_any_index_doesnt_exist()
    {
        Queue::fake();

        $this->setUpIndexes();

        $response = $this->update(['test::null', 'unknown::null'])->assertStatus(500);

        $this->assertInstanceOf(\InvalidArgumentException::class, $response->exception);
        Queue::assertNotPushed(UpdateIndexJob::class);
    }
}
