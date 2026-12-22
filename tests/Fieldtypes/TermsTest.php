<?php

namespace Tests\Fieldtypes;

use Facades\Tests\Factories\EntryFactory;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Event;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Entries\Collection as CollectionContract;
use Statamic\Contracts\Query\Builder;
use Statamic\Data\AugmentedCollection;
use Statamic\Facades;
use Statamic\Facades\Site;
use Statamic\Facades\Term;
use Statamic\Fields\Field;
use Statamic\Fieldtypes\Terms;
use Statamic\Taxonomies\LocalizedTerm;
use Statamic\Taxonomies\TermCollection;
use Tests\Fieldtypes\Concerns\TestsQueryableValueWithMaxItems;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class TermsTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;
    use TestsQueryableValueWithMaxItems;

    public function setUp(): void
    {
        parent::setUp();

        $this->setSites([
            'en' => ['url' => 'http://localhost/', 'locale' => 'en'],
            'fr' => ['url' => 'http://localhost/fr/', 'locale' => 'fr'],
        ]);

        Facades\Collection::make('blog')->taxonomies(['tags'])->save();
        Facades\Taxonomy::make('tags')->sites(['en', 'fr'])->save();
        Facades\Taxonomy::make('categories')->sites(['en', 'fr'])->save();

        Term::make('one')->taxonomy('tags')
            ->dataForLocale('en', ['title' => 'One'])
            ->dataForLocale('fr', ['title' => 'Un'])
            ->save();
        Term::make('two')->taxonomy('tags')
            ->dataForLocale('en', ['title' => 'Two'])
            ->dataForLocale('fr', ['title' => 'Deux'])
            ->save();
        Term::make('three')->taxonomy('tags')
            ->dataForLocale('en', ['title' => 'Three'])
            // intentionally no french version
            ->save();
        Term::make('red')->taxonomy('categories')
            ->dataForLocale('en', ['title' => 'Red'])
            ->dataForLocale('fr', ['title' => 'Rouge'])
            ->save();
    }

    #[Test]
    public function it_augments_slugs_to_a_query_builder_when_using_a_single_taxonomy()
    {
        $augmented = $this->fieldtype(['taxonomies' => 'tags'])->augment(['one', 'two']);

        $this->assertInstanceOf(Builder::class, $augmented);
        $this->assertEveryItemIsInstanceOf(LocalizedTerm::class, $augmented->get());
        $this->assertEquals(['tags::one', 'tags::two'], $augmented->get()->map->id()->all());
    }

    #[Test]
    public function it_augments_ids_to_a_query_builder_when_using_multiple_taxonomies()
    {
        $augmented = $this->fieldtype(['taxonomies' => ['tags', 'categories']])->augment(['tags::one', 'categories::red']);

        $this->assertInstanceOf(Builder::class, $augmented);
        $this->assertEveryItemIsInstanceOf(LocalizedTerm::class, $augmented->get());
        $this->assertEquals(['tags::one', 'categories::red'], $augmented->get()->map->id()->all());
    }

    #[Test]
    public function it_throws_an_exception_when_augmenting_a_slug_when_using_multiple_taxonomies()
    {
        $this->expectExceptionMessage('Ambigious taxonomy term value [one]. Field [test] is configured with multiple taxonomies.');

        $this->fieldtype(['taxonomies' => ['tags', 'categories']])->augment(['one', 'two']);
    }

    #[Test]
    public function it_augments_to_a_single_term_when_max_items_is_one()
    {
        $augmented = $this->fieldtype(['taxonomies' => 'tags', 'max_items' => 1])->augment(['one']);

        $this->assertInstanceOf(LocalizedTerm::class, $augmented);
        $this->assertEquals('tags::one', $augmented->id());
    }

    #[Test]
    public function it_augments_to_the_term_of_the_configured_term_when_the_slug_exists_in_multiple_taxonomies()
    {
        Term::make('shared')->taxonomy('tags')->dataForLocale('en', ['title' => 'Shared Tag'])->save();
        Term::make('shared')->taxonomy('categories')->dataForLocale('en', ['title' => 'Shared Category'])->save();

        $tag = $this->fieldtype(['taxonomies' => 'tags', 'max_items' => 1])->augment('shared');
        $category = $this->fieldtype(['taxonomies' => 'categories', 'max_items' => 1])->augment('shared');

        $this->assertEquals('tags::shared', $tag->id());
        $this->assertEquals('categories::shared', $category->id());
    }

    #[Test]
    public function it_localizes_the_augmented_items_to_the_parent_entrys_locale()
    {
        $parent = EntryFactory::id('parent')->collection('blog')->slug('theparent')->locale('fr')->create();

        $augmented = $this->fieldtype(['taxonomies' => 'tags'], $parent)->augment(['one', 'two', 'three']);

        $this->assertInstanceOf(Builder::class, $augmented);
        $this->assertEveryItemIsInstanceOf(LocalizedTerm::class, $augmented->get());
        $this->assertEquals(['fr', 'fr', 'fr'], $augmented->get()->map->locale->all());
        $this->assertEquals(['Un', 'Deux', 'Three'], $augmented->get()->map->title->all());
    }

    #[Test]
    public function it_localizes_the_augmented_item_to_the_parent_entrys_locale_when_max_items_is_one()
    {
        $parent = EntryFactory::id('parent')->collection('blog')->slug('theparent')->locale('fr')->create();

        $fieldtype = $this->fieldtype(['taxonomies' => 'tags', 'max_items' => 1], $parent);

        $augmented = $fieldtype->augment(['one']);
        $this->assertInstanceOf(LocalizedTerm::class, $augmented);
        $this->assertEquals('fr', $augmented->locale());
        $this->assertEquals('Un', $augmented->title());

        $augmented = $fieldtype->augment(['three']);
        $this->assertInstanceOf(LocalizedTerm::class, $augmented);
        $this->assertEquals('fr', $augmented->locale());
        $this->assertEquals('Three', $augmented->title());
    }

    #[Test]
    public function it_localizes_the_augmented_items_to_the_current_sites_locale_when_parent_is_not_localizable()
    {
        Site::setCurrent('fr');

        $parent = new class
        {
            // Class does not implement "Localizable"
        };

        $augmented = $this->fieldtype(['taxonomies' => 'tags'], $parent)->augment(['one', 'two', 'three']);

        $this->assertInstanceOf(Builder::class, $augmented);
        $this->assertEveryItemIsInstanceOf(LocalizedTerm::class, $augmented->get());
        $this->assertEquals(['fr', 'fr', 'fr'], $augmented->get()->map->locale->all());
        $this->assertEquals(['Un', 'Deux', 'Three'], $augmented->get()->map->title->all());
    }

    #[Test]
    public function it_localizes_the_augmented_item_to_the_current_sites_locale_when_parent_is_not_localizable_when_max_items_is_one()
    {
        Site::setCurrent('fr');

        $parent = new class
        {
            // Class does not implement "Localizable"
        };

        $fieldtype = $this->fieldtype(['taxonomies' => 'tags', 'max_items' => 1], $parent);

        $augmented = $fieldtype->augment(['one']);
        $this->assertInstanceOf(LocalizedTerm::class, $augmented);
        $this->assertEquals('fr', $augmented->locale());
        $this->assertEquals('Un', $augmented->title());

        $augmented = $fieldtype->augment(['three']);
        $this->assertInstanceOf(LocalizedTerm::class, $augmented);
        $this->assertEquals('fr', $augmented->locale());
        $this->assertEquals('Three', $augmented->title());
    }

    #[Test]
    public function it_shallow_augments_slugs_to_a_collection_of_terms_when_using_a_single_taxonomy()
    {
        $augmented = $this->fieldtype(['taxonomies' => 'tags'])->shallowAugment(['one', 'two']);

        $this->assertInstanceOf(Collection::class, $augmented);
        $this->assertNotInstanceOf(TermCollection::class, $augmented);
        $this->assertEveryItemIsInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertCount(2, $augmented);
        $this->assertEquals([
            [
                'id' => 'tags::one',
                'slug' => 'one',
                'title' => 'One',
                'url' => '/tags/one',
                'permalink' => 'http://localhost/tags/one',
                'api_url' => 'http://localhost/api/taxonomies/tags/terms/one',
            ],
            [
                'id' => 'tags::two',
                'slug' => 'two',
                'title' => 'Two',
                'url' => '/tags/two',
                'permalink' => 'http://localhost/tags/two',
                'api_url' => 'http://localhost/api/taxonomies/tags/terms/two',
            ],
        ], $augmented->toArray());
    }

    #[Test]
    public function it_shallow_augments_to_a_single_term_when_max_items_is_one()
    {
        $augmented = $this->fieldtype(['taxonomies' => 'tags', 'max_items' => 1])->shallowAugment(['one']);

        $this->assertInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertEquals([
            'id' => 'tags::one',
            'title' => 'One',
            'slug' => 'one',
            'url' => '/tags/one',
            'permalink' => 'http://localhost/tags/one',
            'api_url' => 'http://localhost/api/taxonomies/tags/terms/one',
        ], $augmented->toArray());
    }

    #[Test]
    public function it_localizes_the_shallow_augmented_items_to_the_parent_entrys_locale()
    {
        $parent = EntryFactory::id('parent')->collection('blog')->slug('theparent')->locale('fr')->create();

        $augmented = $this->fieldtype(['taxonomies' => 'tags'], $parent)->shallowAugment(['one', 'three']);

        $this->assertInstanceOf(Collection::class, $augmented);
        $this->assertEveryItemIsInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertEquals([
            [
                'id' => 'tags::one',
                'title' => 'Un',
                'slug' => 'one',
                'url' => '/fr/tags/one',
                'permalink' => 'http://localhost/fr/tags/one',
                'api_url' => 'http://localhost/api/taxonomies/tags/terms/one', // doesn't seem accurate. is there a site specific url?
            ],
            [
                'id' => 'tags::three',
                'title' => 'Three',
                'slug' => 'three',
                'url' => '/fr/tags/three',
                'permalink' => 'http://localhost/fr/tags/three',
                'api_url' => 'http://localhost/api/taxonomies/tags/terms/three', // doesn't seem accurate. is there a site specific url?
            ],
        ], $augmented->toArray());
    }

    #[Test]
    public function it_localizes_the_shallow_augmented_item_to_the_parent_entrys_locale_when_max_items_is_one()
    {
        $parent = EntryFactory::id('parent')->collection('blog')->slug('theparent')->locale('fr')->create();

        $fieldtype = $this->fieldtype(['taxonomies' => 'tags', 'max_items' => 1], $parent);

        $augmented = $fieldtype->shallowAugment(['one']);
        $this->assertInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertEquals([
            'id' => 'tags::one',
            'title' => 'Un',
            'slug' => 'one',
            'url' => '/fr/tags/one',
            'permalink' => 'http://localhost/fr/tags/one',
            'api_url' => 'http://localhost/api/taxonomies/tags/terms/one', // doesn't seem accurate. is there a site specific url?
        ], $augmented->toArray());

        $augmented = $fieldtype->shallowAugment(['three']);
        $this->assertInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertEquals([
            'id' => 'tags::three',
            'title' => 'Three',
            'slug' => 'three',
            'url' => '/fr/tags/three',
            'permalink' => 'http://localhost/fr/tags/three',
            'api_url' => 'http://localhost/api/taxonomies/tags/terms/three', // doesn't seem accurate. is there a site specific url?
        ], $augmented->toArray());
    }

    #[Test]
    public function it_localizes_the_shallow_augmented_items_to_the_current_sites_locale_when_parent_is_not_localizable()
    {
        Site::setCurrent('fr');

        $parent = new class
        {
            // Class does not implement "Localizable"
        };

        $augmented = $this->fieldtype(['taxonomies' => 'tags'], $parent)->shallowAugment(['one', 'three']);

        $this->assertInstanceOf(Collection::class, $augmented);
        $this->assertEveryItemIsInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertEquals([
            [
                'id' => 'tags::one',
                'title' => 'Un',
                'slug' => 'one',
                'url' => '/fr/tags/one',
                'permalink' => 'http://localhost/fr/tags/one',
                'api_url' => 'http://localhost/api/taxonomies/tags/terms/one', // doesn't seem accurate. is there a site specific url?
            ],
            [
                'id' => 'tags::three',
                'title' => 'Three',
                'slug' => 'three',
                'url' => '/fr/tags/three',
                'permalink' => 'http://localhost/fr/tags/three',
                'api_url' => 'http://localhost/api/taxonomies/tags/terms/three', // doesn't seem accurate. is there a site specific url?
            ],
        ], $augmented->toArray()); // only 123 and 789 have localized versions
    }

    #[Test]
    public function it_localizes_the_shallow_augmented_item_to_the_current_sites_locale_when_parent_is_not_localizable_when_max_items_is_one()
    {
        Site::setCurrent('fr');

        $parent = new class
        {
            // Class does not implement "Localizable"
        };

        $fieldtype = $this->fieldtype(['taxonomies' => 'tags', 'max_items' => 1], $parent);

        $augmented = $fieldtype->shallowAugment(['one']);
        $this->assertInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertEquals([
            'id' => 'tags::one',
            'title' => 'Un',
            'slug' => 'one',
            'url' => '/fr/tags/one',
            'permalink' => 'http://localhost/fr/tags/one',
            'api_url' => 'http://localhost/api/taxonomies/tags/terms/one', // doesn't seem accurate. is there a site specific url?
        ], $augmented->toArray());

        $augmented = $fieldtype->shallowAugment(['three']);
        $this->assertInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertEquals([
            'id' => 'tags::three',
            'title' => 'Three',
            'slug' => 'three',
            'url' => '/fr/tags/three',
            'permalink' => 'http://localhost/fr/tags/three',
            'api_url' => 'http://localhost/api/taxonomies/tags/terms/three', // doesn't seem accurate. is there a site specific url?
        ], $augmented->toArray());
    }

    #[Test]
    #[DataProvider('collectionAttachmentProvider')]
    public function it_attaches_collection_during_augmentation($expectCollection, $parentIsEntry, $handle, $isRootLevel, $collectionUsesTaxonomy)
    {
        if ($collectionUsesTaxonomy) {
            Facades\Collection::find('blog')->taxonomies(['tags'])->save();
        } else {
            Facades\Collection::find('blog')->taxonomies([])->save();
        }

        // Make sure there is an entry that uses the term.
        EntryFactory::collection('blog')->data(['tags' => ['one']])->create();

        if ($parentIsEntry) {
            $parent = EntryFactory::id('parent')->collection('blog')->slug('theparent')->locale('fr')->create();
        } else {
            $parent = new class
            {
                // Class does not implement "Localizable"
            };
        }

        if (! $isRootLevel) {
            $parentField = new Field('grid', ['type' => 'grid']);
        }

        $fieldtype = $this->fieldtype(['taxonomies' => 'tags'], $parent, $handle, $parentField ?? null);

        $augmented = $fieldtype->augment(['one']);

        $collection = $augmented->first()->collection();

        if ($expectCollection) {
            $this->assertInstanceOf(CollectionContract::class, $collection);
        } else {
            $this->assertNull($collection);
        }
    }

    #[Test]
    public function it_attaches_collection_during_augmentation_even_when_no_saved_entry_uses_the_term()
    {
        // e.g. Live Preview after selecting a term that hasn't been used by a saved entry yet.
        $parent = EntryFactory::id('parent')->collection('blog')->slug('theparent')->locale('fr')->create();

        $fieldtype = $this->fieldtype(['taxonomies' => 'tags'], $parent, 'tags');

        $augmented = $fieldtype->augment(['one', 'two']);

        $this->assertEquals(['one', 'two'], $augmented->get()->map->slug()->all());
        $this->assertEquals('blog', $augmented->get()->first()->collection()->handle());
    }

    #[Test]
    public function it_falls_back_to_a_collection_where_clause_when_the_query_builder_does_not_support_collection_context()
    {
        $parent = EntryFactory::id('parent')->collection('blog')->slug('theparent')->locale('fr')->create();

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('whereIn')->with('id', ['tags::one'])->once()->andReturnSelf();
        $builder->shouldReceive('where')->with('site', 'fr')->once()->andReturnSelf();
        $builder->shouldReceive('where')->with('collection', 'blog')->once()->andReturnSelf();

        Term::partialMock()->shouldReceive('query')->andReturn($builder);

        $this->fieldtype(['taxonomies' => 'tags'], $parent, 'tags')->augment(['one']);
    }

    public static function collectionAttachmentProvider()
    {
        $expectCollection = $parentIsEntry = $isRootLevel = $collectionUsesTaxonomy = true;
        $dontExpectCollection = $parentIsNotEntry = $isNested = $collectionDoesNotUseTaxonomy = false;
        $fieldHandleMatchesTaxonomy = 'tags';
        $fieldHandleDoesNotMatchTaxonomy = 'related_tags';

        return [
            'parent is entry and handle matches taxonomy' => [
                $expectCollection, $parentIsEntry, $fieldHandleMatchesTaxonomy, $isRootLevel, $collectionUsesTaxonomy,
            ],
            'parent is entry and handle does not match taxonomy' => [
                $dontExpectCollection, $parentIsEntry, $fieldHandleDoesNotMatchTaxonomy, $isRootLevel, $collectionUsesTaxonomy,
            ],
            'parent is not entry and handle matches taxonomy' => [
                $dontExpectCollection, $parentIsNotEntry, $fieldHandleMatchesTaxonomy, $isRootLevel, $collectionUsesTaxonomy,
            ],
            'parent is not entry and handle does not match taxonomy' => [
                $dontExpectCollection, $parentIsNotEntry, $fieldHandleDoesNotMatchTaxonomy, $isRootLevel, $collectionUsesTaxonomy,
            ],
            'parent is entry, handle matches taxonomy, nested field' => [
                $dontExpectCollection, $parentIsEntry, $fieldHandleMatchesTaxonomy, $isNested, $collectionUsesTaxonomy,
            ],
            'parent is entry, handle does not match taxonomy, nested field' => [
                $dontExpectCollection, $parentIsEntry, $fieldHandleDoesNotMatchTaxonomy, $isNested, $collectionUsesTaxonomy,
            ],
            'parent is not entry, handle matches taxonomy, nested field' => [
                $dontExpectCollection, $parentIsNotEntry, $fieldHandleMatchesTaxonomy, $isNested, $collectionUsesTaxonomy,
            ],
            'parent is not entry, handle does not match taxonomy, nested field' => [
                $dontExpectCollection, $parentIsNotEntry, $fieldHandleDoesNotMatchTaxonomy, $isNested, $collectionUsesTaxonomy,
            ],
            'parent is entry and handle matches taxonomy, collection doesnt use taxonomy' => [
                $dontExpectCollection, $parentIsEntry, $fieldHandleMatchesTaxonomy, $isRootLevel, $collectionDoesNotUseTaxonomy,
            ],
            'parent is entry and handle does not match taxonomy, collection doesnt use taxonomy' => [
                $dontExpectCollection, $parentIsEntry, $fieldHandleDoesNotMatchTaxonomy, $isRootLevel, $collectionDoesNotUseTaxonomy,
            ],
            'parent is not entry and handle matches taxonomy, collection doesnt use taxonomy' => [
                $dontExpectCollection, $parentIsNotEntry, $fieldHandleMatchesTaxonomy, $isRootLevel, $collectionDoesNotUseTaxonomy,
            ],
            'parent is not entry and handle does not match taxonomy, collection doesnt use taxonomy' => [
                $dontExpectCollection, $parentIsNotEntry, $fieldHandleDoesNotMatchTaxonomy, $isRootLevel, $collectionDoesNotUseTaxonomy,
            ],
            'parent is entry, handle matches taxonomy, nested field, collection doesnt use taxonomy' => [
                $dontExpectCollection, $parentIsEntry, $fieldHandleMatchesTaxonomy, $isNested, $collectionDoesNotUseTaxonomy,
            ],
            'parent is entry, handle does not match taxonomy, nested field, collection doesnt use taxonomy' => [
                $dontExpectCollection, $parentIsEntry, $fieldHandleDoesNotMatchTaxonomy, $isNested, $collectionDoesNotUseTaxonomy,
            ],
            'parent is not entry, handle matches taxonomy, nested field, collection doesnt use taxonomy' => [
                $dontExpectCollection, $parentIsNotEntry, $fieldHandleMatchesTaxonomy, $isNested, $collectionDoesNotUseTaxonomy,
            ],
            'parent is not entry, handle does not match taxonomy, nested field, collection doesnt use taxonomy' => [
                $dontExpectCollection, $parentIsNotEntry, $fieldHandleDoesNotMatchTaxonomy, $isNested, $collectionDoesNotUseTaxonomy,
            ],
        ];
    }

    #[Test]
    public function using_both_taxonomy_and_taxonomies_throws_an_exception()
    {
        $this->expectExceptionMessage('A terms fieldtype cannot define both `taxonomy` and `taxonomies`. Use `taxonomies`.');

        $this->fieldtype(['taxonomy' => 'categories', 'taxonomies' => 'tags'])->taxonomies();
    }

    #[Test]
    public function having_taxonomy_defined_but_not_taxonomies_throws_an_exception()
    {
        $this->expectExceptionMessage('A terms fieldtype configures its available taxonomies using the `taxonomies` option, but only found `taxonomy`.');

        $this->fieldtype(['taxonomy' => 'categories'])->taxonomies();
    }

    #[Test]
    public function it_returns_an_empty_collection_when_preprocessing_index_and_nothing_is_selected()
    {
        config(['statamic.system.fake_sql_queries' => true]);
        $fieldtype = $this->fieldtype(['taxonomies' => 'tags']);

        $queries = 0;
        Event::listen(QueryExecuted::class, function () use (&$queries) {
            $queries++;
        });

        foreach ([null, []] as $value) {
            $preProcessed = $fieldtype->preProcessIndex($value);

            $this->assertInstanceOf(Collection::class, $preProcessed);
            $this->assertCount(0, $preProcessed);
        }

        $this->assertSame(0, $queries);
    }

    public function fieldtype($config = [], $parent = null, $handle = 'test', $parentField = null)
    {
        $field = new Field($handle, array_merge([
            'type' => 'terms',
        ], $config));

        if (! $parent) {
            $parent = EntryFactory::collection('blog')->create(); // necessary?
        }

        $field->setParent($parent);

        if ($parentField) {
            $field->setParentField($parentField);
        }

        return (new Terms)->setField($field);
    }
}
