<?php

namespace Statamic\Http\Controllers\CP\Taxonomies;

use Facades\Statamic\CP\LivePreview;
use Illuminate\Http\Request;
use Statamic\Contracts\Taxonomies\Term as TermContract;
use Statamic\Facades\Term;
use Statamic\Http\Controllers\CP\PreviewController;
use Statamic\Support\Arr;

class TermPreviewController extends PreviewController
{
    public function create(Request $request, $taxonomy, $site)
    {
        abort_unless(LivePreview::earlyEnabled(), 404);

        $this->authorize('create', [TermContract::class, $taxonomy]);

        $fields = $taxonomy->termBlueprint($request->blueprint)
            ->fields()
            ->addValues($preview = $request->preview)
            ->process();

        $values = Arr::except($fields->values()->all(), ['slug']);

        $term = Term::make()
            ->slug($preview['slug'] ?? 'slug')
            ->taxonomy($taxonomy)
            ->in($site->handle())
            ->data($values);

        return $this->tokenizeAndReturn($request, $term);
    }
}
