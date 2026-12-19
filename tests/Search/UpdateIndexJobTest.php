<?php

namespace Tests\Search;

use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Events\SearchIndexUpdated;
use Statamic\Facades\Search;
use Statamic\Search\Null\NullIndex;
use Statamic\Search\UpdateIndexJob;
use Tests\TestCase;

class UpdateIndexJobTest extends TestCase
{
    #[Test, DataProvider('timeoutProvider')]
    public function it_sets_the_timeout_from_config($configured, $expected)
    {
        config(['statamic.search.queue_timeout' => $configured]);

        $this->assertSame($expected, (new UpdateIndexJob('test', null))->timeout);
    }

    public static function timeoutProvider()
    {
        return [
            'not configured' => [null, null],
            'empty env var' => ['', null],
            'integer' => [300, 300],
            'string from env' => ['300', 300],
        ];
    }

    #[Test]
    public function it_uses_the_configured_queue_and_connection()
    {
        config([
            'statamic.search.queue' => 'indexing',
            'statamic.search.queue_connection' => 'sqs',
        ]);

        $job = new UpdateIndexJob('test', null);

        $this->assertSame('indexing', $job->queue);
        $this->assertSame('sqs', $job->connection);
    }

    #[Test]
    public function it_dispatches_the_event_with_the_index_even_when_update_returns_nothing()
    {
        Event::fake([SearchIndexUpdated::class]);

        Search::extend('void', fn ($app, $config, $name, $locale) => new class($name, $config, $locale) extends NullIndex
        {
            public function update()
            {
                //
            }
        });

        config(['statamic.search.indexes' => ['test' => ['driver' => 'void']]]);

        (new UpdateIndexJob('test'))->handle();

        Event::assertDispatched(SearchIndexUpdated::class, fn ($event) => $event->index?->name() === 'test');
    }
}
