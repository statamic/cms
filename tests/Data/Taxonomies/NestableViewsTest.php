<?php

namespace Tests\Data\Taxonomies;

use Facades\Tests\Factories\EntryFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Collection;
use Statamic\Facades\Taxonomy;
use Statamic\Facades\Term;
use Tests\FakesViews;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class NestableViewsTest extends TestCase
{
    use FakesViews;
    use PreventSavingStacheItemsToDisk;

    public function setUp(): void
    {
        parent::setUp();

        $this->withStandardFakeViews();

        tap(Taxonomy::make('categories')->title('Categories')->structureContents([]))->save();

        foreach (['animals', 'cat', 'calico', 'plants'] as $slug) {
            tap(Term::make($slug)->taxonomy('categories')->data(['title' => ucfirst($slug)]))->save();
        }

        Taxonomy::findByHandle('categories')->structure()->tree()->tree([
            ['term' => 'animals', 'children' => [
                ['term' => 'cat', 'children' => [
                    ['term' => 'calico'],
                ]],
            ]],
            ['term' => 'plants'],
        ])->save();
    }

    #[Test]
    public function it_loads_nested_terms_at_their_nested_urls()
    {
        $this->viewShouldReturnRaw('categories.show', 'showing {{ title }}');

        $this->get('/categories/animals')->assertOk()->assertSeeText('showing Animals');
        $this->get('/categories/animals/cat')->assertOk()->assertSeeText('showing Cat');
        $this->get('/categories/animals/cat/calico')->assertOk()->assertSeeText('showing Calico');
    }

    #[Test]
    public function flat_urls_301_redirect_to_the_canonical_nested_url()
    {
        $this->viewShouldReturnRaw('categories.show', 'showing {{ title }}');

        $this->get('/categories/calico')
            ->assertStatus(301)
            ->assertRedirect('/categories/animals/cat/calico');

        $this->get('/categories/cat')
            ->assertStatus(301)
            ->assertRedirect('/categories/animals/cat');
    }

    #[Test]
    public function flat_url_redirects_preserve_the_query_string()
    {
        $this->viewShouldReturnRaw('categories.show', 'showing {{ title }}');

        $this->get('/categories/calico?page=2')
            ->assertStatus(301)
            ->assertRedirect('/categories/animals/cat/calico?page=2');
    }

    #[Test]
    #[DataProvider('incorrectNestedUrlProvider')]
    public function incorrect_nested_urls_404($url)
    {
        $this->viewShouldReturnRaw('categories.show', 'showing {{ title }}');

        $this->get($url)->assertNotFound();
    }

    public static function incorrectNestedUrlProvider()
    {
        return [
            'garbage parents' => ['/categories/nonsense/also-nonsense/calico'],
            'wrong but real ancestor' => ['/categories/plants/calico'],
            'skipped level' => ['/categories/animals/calico'],
            'reversed ancestors' => ['/categories/cat/animals/calico'],
            'real term as parent of a root term' => ['/categories/calico/animals'],
        ];
    }

    #[Test]
    public function collection_scoped_urls_resolve_only_at_canonical_or_flat_urls()
    {
        Collection::make('blog')->taxonomies(['categories'])->save();

        $this->viewShouldReturnRaw('blog.categories.show', 'showing {{ title }}');

        $this->get('/blog/categories/animals/cat/calico')->assertOk()->assertSeeText('showing Calico');
        $this->get('/blog/categories/calico')
            ->assertStatus(301)
            ->assertRedirect('/blog/categories/animals/cat/calico');
        $this->get('/blog/categories/nonsense/calico')->assertNotFound();
    }

    #[Test]
    public function unknown_terms_404()
    {
        $this->viewShouldReturnRaw('categories.show', 'showing {{ title }}');

        $this->get('/categories/animals/nonexistent')->assertNotFound();
    }

    #[Test]
    public function term_page_entries_include_descendants_unless_disabled()
    {
        Collection::make('blog')->taxonomies(['categories'])->save();

        EntryFactory::collection('blog')->slug('about-cats')->data(['categories' => ['cat']])->create();
        EntryFactory::collection('blog')->slug('about-calicos')->data(['categories' => ['calico']])->create();
        EntryFactory::collection('blog')->slug('about-animals')->data(['categories' => ['animals']])->create();

        $this->viewShouldReturnRaw('categories.show', '{{ entries sort="slug" }}{{ slug }},{{ /entries }}');
        $this->get('/categories/animals/cat')->assertOk()->assertSeeText('about-calicos,about-cats,')->assertDontSeeText('about-animals');

        $this->viewShouldReturnRaw('categories.show', '{{ entries with_descendants="false" sort="slug" }}{{ slug }},{{ /entries }}');
        $this->get('/categories/animals/cat')->assertOk()->assertSeeText('about-cats,')->assertDontSeeText('about-calicos');
    }
}
