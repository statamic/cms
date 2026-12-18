<?php

namespace Statamic\StaticCaching\NoCache;

use Closure;
use Statamic\Facades\Site;
use Statamic\Http\Middleware\Localize;

class NoCacheLocalize extends Localize
{
    public function handle($request, Closure $next)
    {
        $url = $request->validate(['url' => 'required|string'])['url'];

        Site::resolveCurrentUrlUsing(fn () => $url);

        return parent::handle($request, $next);
    }
}
