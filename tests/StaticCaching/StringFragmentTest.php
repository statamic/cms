<?php

namespace Tests\StaticCaching;

use PHPUnit\Framework\Attributes\Test;
use Statamic\StaticCaching\NoCache\StringFragment;
use Tests\TestCase;

class StringFragmentTest extends TestCase
{
    #[Test]
    public function it_writes_temporary_views_to_statamic_storage()
    {
        $compiledViewDirectory = storage_path('framework/views/string-fragment-'.uniqid());

        config()->set('view.compiled', $compiledViewDirectory);

        try {
            $fragment = new StringFragment('test-region', 'Hello {{ name }}', 'antlers.html', ['name' => 'World']);

            $this->assertSame('Hello World', $fragment->render());
            $this->assertDirectoryExists(storage_path('statamic/tmp/nocache'));
            $this->assertDirectoryDoesNotExist($compiledViewDirectory.'/nocache');
        } finally {
            app('files')->deleteDirectory($compiledViewDirectory);
        }
    }

    #[Test]
    public function it_reuses_the_view_for_the_same_contents()
    {
        $first = new StringFragment('region-one', 'Hello {{ name }}', 'antlers.html', ['name' => 'World']);
        $second = new StringFragment('region-two', 'Hello {{ name }}', 'antlers.html', ['name' => 'Jack']);

        $this->assertSame('Hello World', $first->render());
        $this->assertSame('Hello Jack', $second->render());

        $views = (fn () => $this->views)->call(view()->getFinder());
        $fragments = array_filter(array_keys($views), fn ($name) => str_starts_with($name, 'nocache::fragment_'));

        $this->assertCount(1, $fragments);
        $this->assertFileExists(reset($views));
    }

    #[Test]
    public function rendering_again_does_not_grow_the_view_finder()
    {
        $render = fn () => (new StringFragment('region', 'Hello {{ name }}', 'antlers.html', ['name' => 'World']))->render();

        $render();
        $views = count((fn () => $this->views)->call(view()->getFinder()));
        $hints = view()->getFinder()->getHints();

        $render();
        $render();

        $this->assertCount($views, (fn () => $this->views)->call(view()->getFinder()));
        $this->assertSame($hints, view()->getFinder()->getHints());
    }
}
