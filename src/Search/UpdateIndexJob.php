<?php

namespace Statamic\Search;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Statamic\Events\SearchIndexUpdated;
use Statamic\Facades\Search;

/**
 * @internal
 */
class UpdateIndexJob implements ShouldQueue
{
    use Queueable;

    // Public because Laravel's queue reads $timeout, and tests inspect $name and $locale on pushed jobs.
    public ?int $timeout = null;

    public function __construct(
        public string $name,
        public ?string $locale = null,
    ) {
        $this->onConnection($connection = config('statamic.search.queue_connection', config('queue.default')));
        $this->onQueue(config('statamic.search.queue', config("queue.connections.{$connection}.queue")));

        if (filled($timeout = config('statamic.search.queue_timeout'))) {
            $this->timeout = (int) $timeout;
        }
    }

    public function handle(): void
    {
        // Not chained: update() has no return type, so third-party drivers may not return the index.
        $index = Search::index($this->name, $this->locale);
        $index->update();

        SearchIndexUpdated::dispatch($index);
    }
}
