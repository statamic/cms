<?php

namespace Statamic\Http\Controllers\CP\Utilities;

use Illuminate\Http\Request;
use Statamic\Facades\Search;
use Statamic\Http\Controllers\CP\CpController;
use Statamic\Search\UpdateIndexJob;
use Statamic\Support\Str;

use function Statamic\trans as __;

class UpdateSearchController extends CpController
{
    public function update(Request $request)
    {
        $indexes = collect($request->validate([
            'indexes' => 'required',
        ])['indexes']);

        $availableIndexes = Search::indexes();

        // Resolve every index before dispatching so an unknown one fails the request without queuing partial updates.
        $jobs = $indexes->map(function ($index) use ($availableIndexes) {
            $name = Str::before($index, '::');

            $index = $availableIndexes->get($name) ?? throw new \InvalidArgumentException("Search index [{$name}] is not defined.");

            return new UpdateIndexJob($index->handle(), $index->locale());
        });

        $jobs->each(fn ($job) => dispatch($job));

        $connection = $jobs->first()->connection ?: config('queue.default');
        $queued = ! in_array(config("queue.connections.{$connection}.driver", $connection), ['sync', 'null'], true);

        return back()->withSuccess($queued
            ? __('Search index update queued.')
            : __('Update successful.'));
    }
}
