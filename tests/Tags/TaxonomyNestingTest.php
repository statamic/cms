<?php

namespace Tests\Tags;

use Facades\Tests\Factories\EntryFactory;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Antlers;
use Statamic\Facades\Collection;
use Statamic\Facades\Taxonomy;
use Statamic\Facades\Term;
use Statamic\Tags\Context;
use Statamic\Tags\Parameters;
use Statamic\Tags\Taxonomy\Terms;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class TaxonomyNestingTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    public function setUp(): void
    {
        parent::setUp();

        tap(Taxonomy::make('categories')->structureContents([]))->save();

        foreach (['animals', 'cat', 'calico', 'tabby', 'furniture'] as $slug) {
            tap(Term::make($slug)->taxonomy('categories')->data(['title' => ucfirst($slug)]))->save();
        }

        Taxonomy::findByHandle('categories')->structure()->tree()->tree([
            ['term' => 'animals', 'children' => [
                ['term' => 'cat', 'children' => [
                    ['term' => 'calico'],
                    ['term' => 'tabby'],
                ]],
            ]],
            ['term' => 'furniture'],
        ])->save();
    }

    private function terms($params)
    {
        return (new Terms(Parameters::make($params, new Context)))->get();
    }

    #[Test]
    public function parent_param_gets_direct_children()
    {
        $terms = $this->terms(['from' => 'categories', 'parent' => 'cat']);

        $this->assertEquals(['calico', 'tabby'], $terms->map->slug()->sort()->values()->all());
    }

    #[Test]
    public function parent_param_with_depth_gets_descendants()
    {
        $terms = $this->terms(['from' => 'categories', 'parent' => 'animals', 'depth' => 2]);

        $this->assertEquals(['calico', 'cat', 'tabby'], $terms->map->slug()->sort()->values()->all());
    }

    #[Test]
    public function depth_param_limits_to_top_levels()
    {
        $terms = $this->terms(['from' => 'categories', 'depth' => 1]);

        $this->assertEquals(['animals', 'furniture'], $terms->map->slug()->sort()->values()->all());
    }

    #[Test]
    public function an_unknown_parent_returns_nothing()
    {
        $terms = $this->terms(['from' => 'categories', 'parent' => 'nonexistent']);

        $this->assertCount(0, $terms);
    }

    #[Test]
    public function parent_and_depth_params_work_with_localized_slugs()
    {
        $this->setSites([
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => '/'],
            'fr' => ['name' => 'French', 'locale' => 'fr_FR', 'url' => '/fr/'],
        ]);

        tap(Taxonomy::make('topics')->sites(['en', 'fr'])->structureContents([]))->save();

        foreach ([
            'animals' => 'animaux',
            'cat' => 'chat',
            'calico' => 'calico-fr',
            'tabby' => 'tigre',
            'furniture' => 'meubles',
        ] as $en => $fr) {
            tap(Term::make($en)->taxonomy('topics'), function ($term) use ($en, $fr) {
                $term->in('en')->slug($en)->set('title', ucfirst($en));
                $term->in('fr')->slug($fr)->set('title', ucfirst($fr));
            })->save();
        }

        Taxonomy::findByHandle('topics')->structure()->tree()->tree([
            ['term' => 'animals', 'children' => [
                ['term' => 'cat', 'children' => [
                    ['term' => 'calico'],
                    ['term' => 'tabby'],
                ]],
            ]],
            ['term' => 'furniture'],
        ])->save();

        $children = $this->terms(['from' => 'topics', 'parent' => 'chat', 'site' => 'fr']);
        $this->assertEquals(['calico-fr', 'tigre'], $children->map->slug()->sort()->values()->all());

        $descendants = $this->terms(['from' => 'topics', 'parent' => 'animaux', 'depth' => 2, 'site' => 'fr']);
        $this->assertEquals(['calico-fr', 'chat', 'tigre'], $descendants->map->slug()->sort()->values()->all());

        $top = $this->terms(['from' => 'topics', 'depth' => 1, 'site' => 'fr']);
        $this->assertEquals(['animaux', 'meubles'], $top->map->slug()->sort()->values()->all());

        $viaDefaultSlug = $this->terms(['from' => 'topics', 'parent' => 'cat', 'site' => 'fr']);
        $this->assertEquals(['calico-fr', 'tigre'], $viaDefaultSlug->map->slug()->sort()->values()->all());
    }

    #[Test]
    public function parent_param_is_ignored_on_flat_taxonomies()
    {
        tap(Taxonomy::make('tags'))->save();
        tap(Term::make('foo')->taxonomy('tags')->data(['title' => 'Foo']))->save();

        $terms = $this->terms(['from' => 'tags', 'parent' => 'anything']);

        $this->assertEquals(['foo'], $terms->map->slug()->all());
    }

    #[Test]
    public function with_descendants_includes_entries_tagged_with_descendant_terms()
    {
        Collection::make('blog')->taxonomies(['categories'])->save();

        EntryFactory::collection('blog')->slug('about-cats')->data(['categories' => ['cat']])->create();
        EntryFactory::collection('blog')->slug('about-calicos')->data(['categories' => ['calico']])->create();
        EntryFactory::collection('blog')->slug('about-couches')->data(['categories' => ['furniture']])->create();

        $without = \Statamic\Facades\Entry::query()->withTaxonomyDescendants(false)->whereTaxonomy('categories::cat')->get();
        $this->assertEquals(['about-cats'], $without->map->slug()->all());

        $with = \Statamic\Facades\Entry::query()->whereTaxonomy('categories::cat')->get();
        $this->assertEquals(['about-calicos', 'about-cats'], $with->map->slug()->sort()->values()->all());
    }

    #[Test]
    public function with_descendants_can_be_disabled()
    {
        Collection::make('blog')->taxonomies(['categories'])->save();

        EntryFactory::collection('blog')->slug('about-cats')->data(['categories' => ['cat']])->create();
        EntryFactory::collection('blog')->slug('about-calicos')->data(['categories' => ['calico']])->create();

        $entries = \Statamic\Facades\Entry::query()->withTaxonomyDescendants(false)->whereTaxonomy('categories::cat')->get();

        $this->assertEquals(['about-cats'], $entries->map->slug()->all());
    }

    #[Test]
    public function collection_tag_taxonomy_filter_includes_descendants_unless_disabled()
    {
        Collection::make('blog')->taxonomies(['categories'])->save();

        EntryFactory::collection('blog')->slug('about-cats')->data(['categories' => ['cat']])->create();
        EntryFactory::collection('blog')->slug('about-calicos')->data(['categories' => ['calico']])->create();
        EntryFactory::collection('blog')->slug('about-couches')->data(['categories' => ['furniture']])->create();

        $this->assertEquals('about-calicos,about-cats,', $this->parse(
            '{{ collection:blog taxonomy:categories="cat" sort="slug" }}{{ slug }},{{ /collection:blog }}'
        ));

        $this->assertEquals('about-cats,', $this->parse(
            '{{ collection:blog taxonomy:categories="cat" with_descendants="false" sort="slug" }}{{ slug }},{{ /collection:blog }}'
        ));
    }

    #[Test]
    public function nesting_fields_are_available_in_a_taxonomy_loop()
    {
        // The REST API keeps its term output flat, but that's done by checking for an
        // API route, so templates should still be able to traverse a structure.
        config(['statamic.api.enabled' => true]);

        $this->assertEquals('[Animals:Cat,][Calico:][Cat:Calico,Tabby,][Furniture:][Tabby:]', $this->parse(
            '{{ taxonomy:categories }}[{{ title }}:{{ children }}{{ title }},{{ /children }}]{{ /taxonomy:categories }}'
        ));

        $this->assertEquals('[Animals:][Calico:Animals,Cat,][Cat:Animals,][Furniture:][Tabby:Animals,Cat,]', $this->parse(
            '{{ taxonomy:categories }}[{{ title }}:{{ ancestors }}{{ title }},{{ /ancestors }}]{{ /taxonomy:categories }}'
        ));

        $this->assertEquals('[Animals:1][Calico:3][Cat:2][Furniture:1][Tabby:3]', $this->parse(
            '{{ taxonomy:categories }}[{{ title }}:{{ depth }}]{{ /taxonomy:categories }}'
        ));

        $this->assertEquals('[Animals:][Calico:Cat][Cat:Animals][Furniture:][Tabby:Cat]', $this->parse(
            '{{ taxonomy:categories }}[{{ title }}:{{ parent:title }}]{{ /taxonomy:categories }}'
        ));
    }

    private function parse(string $template): string
    {
        return (string) Antlers::parse($template, [], true);
    }
}
