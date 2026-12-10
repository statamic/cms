<?php

namespace Statamic\Search;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Statamic\Events\SearchIndexUpdated;
use Statamic\Facades\Search;

class UpdateIndexJob implements ShouldQueue
{
    use Queueable;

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
        $index = Search::index($this->name, $this->locale)->update();

        SearchIndexUpdated::dispatch($index);
    }
}
