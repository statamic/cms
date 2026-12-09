<?php

namespace Statamic\StaticCaching\NoCache;

use Statamic\Facades\File;
use Statamic\Support\Arr;

class StringFragment
{
    private $contents;
    private $extension;
    private $data;
    private $directory;

    public function __construct($region, $contents, $extension, $data)
    {
        $this->contents = $contents;
        $this->extension = $extension;
        $this->data = $data;
        $this->directory = storage_path('statamic/tmp/nocache');
    }

    public function render(): string
    {
        // Replaced rather than added, so the namespace doesn't gain a path on every render.
        view()->replaceNamespace('nocache', $this->directory);

        $view = $this->createView();

        $this->data['__frontmatter'] = Arr::pull($this->data, 'view', []);

        return view('nocache::'.$view, $this->data)->render();
    }

    private function createView(): string
    {
        // The view is named after its contents, not the request. Long-lived processes (like
        // Octane workers) share the view finder, the view factory and the event dispatcher,
        // which cache every view name they see, and Blade compiles each new path to a new
        // file. A random name per render would make all of them grow on every request.
        $view = 'fragment_'.sha1($this->extension.$this->contents);

        $path = vsprintf('%s/%s.%s', [
            $this->directory,
            $view,
            $this->extension,
        ]);

        if (! is_file($path)) {
            File::makeDirectory($this->directory);

            // Written atomically, so a concurrent render never reads a half-written view.
            app('files')->replace($path, $this->contents);
        }

        return $view;
    }
}
