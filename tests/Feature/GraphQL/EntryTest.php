<?php

namespace Tests\Feature\GraphQL;

use Facades\Statamic\API\FilterAuthorizer;
use Facades\Statamic\API\ResourceAuthorizer;
use Facades\Statamic\CP\LivePreview;
use Facades\Statamic\Fields\BlueprintRepository;
use Facades\Tests\Factories\EntryFactory;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Collection;
use Statamic\Facades\GraphQL;
use Statamic\Structures\CollectionStructure;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

#[Group('graphql')]
class EntryTest extends TestCase
{
    use CreatesQueryableTestEntries;
    use EnablesQueries;
    use PreventSavingStacheItemsToDisk;

    protected $enabledQueries = ['collections'];

    public function setUp(): void
    {
        parent::setUp();

        BlueprintRepository::partialMock();

        $this->createEntries();
    }

    #[Test]
    public function query_only_works_if_enabled()
    {
        ResourceAuthorizer::shouldReceive('isAllowed')->with('graphql', 'collections')->andReturnFalse()->once();
        ResourceAuthorizer::shouldReceive('allowedSubResources')->with('graphql', 'collections')->never();
        ResourceAuthorizer::makePartial();

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => '{entry}'])
            ->assertSee('Cannot query field \"entry\" on type \"Query\"', false);
    }

    #[Test]
    public function it_cannot_query_against_non_allowed_sub_resource_with_collection_arg()
    {
        $query = <<<'GQL'
{
    entry(collection: "events") {
        title
    }
}
GQL;

        ResourceAuthorizer::shouldReceive('isAllowed')->with('graphql', 'collections')->andReturnTrue()->once();
        ResourceAuthorizer::shouldReceive('allowedSubResources')->with('graphql', 'collections')->andReturn([])->once();
        ResourceAuthorizer::makePartial();

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertJson([
                'errors' => [[
                    'message' => 'validation',
                    'extensions' => [
                        'validation' => [
                            'collection' => ['Forbidden: events'],
                        ],
                    ],
                ]],
                'data' => [
                    'entry' => null,
                ],
            ]);
    }

    public static function findEventOneByArgProvider()
    {
        return [
            ['id: "3"'],
            ['slug: "event-one"'],
            ['uri: "/events/event-one"'],
        ];
    }

    #[Test]
    #[DataProvider('findEventOneByArgProvider')]
    public function it_does_not_find_entries_in_non_allowed_sub_resources_with_other_args($arg)
    {
        $query = <<<"GQL"
{
    entry({$arg}) {
        title
        uri
    }
}
GQL;

        ResourceAuthorizer::shouldReceive('isAllowed')->with('graphql', 'collections')->andReturnTrue()->once();
        ResourceAuthorizer::shouldReceive('allowedSubResources')->with('graphql', 'collections')->andReturn([])->twice();
        ResourceAuthorizer::makePartial();

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => null]]);
    }

    #[Test]
    public function it_queries_an_entry_by_id()
    {
        $query = <<<'GQL'
{
    entry(id: "3") {
        id
        title
        slug
        url
        uri
        edit_url
        permalink
        published
        private
        status
        date
        last_modified
        blueprint
        collection {
            title
            handle
        }
        locale
        site {
            handle
            name
        }
    }
}
GQL;

        ResourceAuthorizer::shouldReceive('isAllowed')->with('graphql', 'collections')->andReturnTrue()->once();
        ResourceAuthorizer::shouldReceive('allowedSubResources')->with('graphql', 'collections')->andReturn(Collection::handles()->all())->twice();
        ResourceAuthorizer::makePartial();

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => [
                'entry' => [
                    'id' => '3',
                    'title' => 'Event One',
                    'slug' => 'event-one',
                    'url' => '/events/event-one',
                    'uri' => '/events/event-one',
                    'edit_url' => 'http://localhost/cp/collections/events/entries/3',
                    'permalink' => 'http://localhost/events/event-one',
                    'published' => true,
                    'private' => false,
                    'status' => 'published',
                    'date' => '2017-11-03 00:00:00',
                    'last_modified' => '2017-12-25 13:29:00',
                    'blueprint' => 'event',
                    'collection' => [
                        'title' => 'Events',
                        'handle' => 'events',
                    ],
                    'locale' => 'en',
                    'site' => [
                        'handle' => 'en',
                        'name' => 'English',
                    ],
                ],
            ]]);
    }

    #[Test]
    public function it_queries_an_entry_by_slug()
    {
        EntryFactory::collection('blog')->id('123')->slug('foo')->create();
        EntryFactory::collection('events')->id('456')->slug('foo')->create();

        $query = <<<'GQL'
{
    entry(slug: "foo") {
        id
    }
}
GQL;

        ResourceAuthorizer::shouldReceive('isAllowed')->with('graphql', 'collections')->andReturnTrue()->once();
        ResourceAuthorizer::shouldReceive('allowedSubResources')->with('graphql', 'collections')->andReturn(Collection::handles()->all())->twice();
        ResourceAuthorizer::makePartial();

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => [
                'entry' => [
                    'id' => '123',
                ],
            ]]);
    }

    #[Test]
    public function it_queries_an_entry_by_slug_and_collection()
    {
        EntryFactory::collection('blog')->id('123')->slug('foo')->create();
        EntryFactory::collection('events')->id('456')->slug('foo')->create();

        $query = <<<'GQL'
{
    entry(slug: "foo", collection: "events") {
        id
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => [
                'entry' => [
                    'id' => '456',
                ],
            ]]);
    }

    #[Test]
    public function it_queries_an_entry_by_uri()
    {
        $query = <<<'GQL'
{
    entry(uri: "/events/event-two") {
        id
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => [
                'entry' => [
                    'id' => '4',
                ],
            ]]);
    }

    #[Test]
    #[DefineEnvironment('useMultipleSites')]
    public function it_queries_an_entry_in_a_specific_site()
    {
        Collection::find('events')->routes('/events/{slug}')->sites(['en', 'fr'])->save();

        EntryFactory::collection('events')->locale('fr')->origin('4')->id('44')->slug('event-two')->create();

        $query = <<<'GQL'
{
    entry(uri: "/events/event-two", site: "fr") {
        id
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => [
                'entry' => [
                    'id' => '44',
                ],
            ]]);
    }

    #[Test]
    public function it_queries_an_existing_entry_parent()
    {
        $this->createStructuredCollection();

        $query = <<<'GQL'
{
    entry(id: "4") {
        parent {
            title
        }
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => [
                'entry' => [
                    'parent' => [
                        'title' => 'Event One',
                    ],
                ],
            ]]);
    }

    #[Test]
    public function it_queries_a_non_existing_entry_parent()
    {
        $this->createStructuredCollection();

        $query = <<<'GQL'
{
    entry(id: "3") {
        parent {
            id
        }
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => [
                'entry' => [
                    'parent' => null,
                ],
            ]]);
    }

    #[Test]
    public function it_cannot_filter_entry_by_default()
    {
        EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(false)
            ->create();

        $query = <<<'GQL'
{
    entry(id: "6", filter: { status: { is: "draft" } }) {
        title
    }
}
GQL;

        FilterAuthorizer::shouldReceive('allowedForSubResources')
            ->with('graphql', 'collections', '*')
            ->andReturn([])
            ->once();

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertJson([
                'errors' => [[
                    'message' => 'validation',
                    'extensions' => [
                        'validation' => [
                            'filter' => ['Forbidden: status'],
                        ],
                    ],
                ]],
                'data' => [
                    'entry' => null,
                ],
            ]);
    }

    #[Test]
    public function it_can_filter_entry_when_configuration_allows_for_it()
    {
        EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(false)
            ->create();

        $query = <<<'GQL'
{
    entry(id: "6", filter: { status: { is: "draft" } }) {
        title
    }
}
GQL;

        FilterAuthorizer::shouldReceive('allowedForSubResources')
            ->with('graphql', 'collections', '*')
            ->andReturn(['status'])
            ->once();

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => [
                'title' => 'That was so rad!',
            ]]]);
    }

    #[Test]
    public function it_filters_entries_with_equalto_shorthand()
    {
        EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(false)
            ->create();

        $query = <<<'GQL'
{
    entry(id: "6", filter: { status: "draft" }) {
        title
    }
}
GQL;

        FilterAuthorizer::shouldReceive('allowedForSubResources')
            ->with('graphql', 'collections', '*')
            ->andReturn(['status'])
            ->once();

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => [
                'title' => 'That was so rad!',
            ]]]);
    }

    #[Test]
    public function it_filters_entries_with_multiple_conditions_of_the_same_type()
    {
        EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(true)
            ->create();

        $query = <<<'GQL'
{
    entry(id: "6", filter: {
        title: [
            { contains: "rad" },
            { contains: "so" },
        ]
    }) {
        title
    }
}
GQL;

        FilterAuthorizer::shouldReceive('allowedForSubResources')
            ->with('graphql', 'collections', '*')
            ->andReturn(['title'])
            ->once();

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => [
                'title' => 'That was so rad!',
            ]]]);
    }

    #[Test]
    public function it_can_add_custom_fields_to_interface()
    {
        GraphQL::addField('EntryInterface', 'one', function () {
            return [
                'type' => GraphQL::string(),
                'resolve' => function ($a) {
                    return 'first';
                },
            ];
        });

        GraphQL::addField('EntryInterface', 'two', function () {
            return [
                'type' => GraphQL::string(),
                'resolve' => function ($a) {
                    return 'second';
                },
            ];
        });

        GraphQL::addField('EntryInterface', 'title', function () {
            return [
                'type' => GraphQL::string(),
                'resolve' => function ($a) {
                    return 'the overridden title';
                },
            ];
        });

        $query = <<<'GQL'
{
    entry(id: "3") {
        id
        one
        two
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => [
                'entry' => [
                    'id' => '3',
                    'one' => 'first',
                    'two' => 'second',
                    'title' => 'the overridden title',
                ],
            ]]);
    }

    #[Test]
    public function it_can_add_custom_fields_to_an_implementation()
    {
        GraphQL::addField('Entry_Blog_ArtDirected', 'one', function () {
            return [
                'type' => GraphQL::string(),
                'resolve' => function ($a) {
                    return 'first';
                },
            ];
        });

        GraphQL::addField('Entry_Blog_ArtDirected', 'title', function () {
            return [
                'type' => GraphQL::string(),
                'resolve' => function ($a) {
                    return 'the overridden title';
                },
            ];
        });

        $query = <<<'GQL'
{
    entry(id: "2") {
        id
        ... on Entry_Blog_ArtDirected {
            one
            title
        }
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => [
                'entry' => [
                    'id' => '2',
                    'one' => 'first',
                    'title' => 'the overridden title',
                ],
            ]]);
    }

    #[Test]
    public function adding_custom_field_to_an_implementation_does_not_add_it_to_the_interface()
    {
        GraphQL::addField('Entry_Blog_ArtDirected', 'one', function () {
            return [
                'type' => GraphQL::string(),
                'resolve' => function ($a) {
                    return 'first';
                },
            ];
        });

        $query = <<<'GQL'
{
    entry(id: "2") {
        id
        one
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertJson(['errors' => [[
                'message' => 'Cannot query field "one" on type "EntryInterface". Did you mean to use an inline fragment on "Entry_Blog_ArtDirected"?',
            ]]]);
    }

    protected function useMultipleSites()
    {
        $this->setSites([
            'en' => ['url' => 'http://localhost/', 'locale' => 'en'],
            'fr' => ['url' => 'http://localhost/fr/', 'locale' => 'fr'],
        ]);
    }

    private function createStructuredCollection()
    {
        $collection = Collection::find('events');
        $structure = (new CollectionStructure)->maxDepth(3);
        $collection->structure($structure)->save();

        $collection->structure()->in('en')->tree([
            ['entry' => '3', 'children' => [
                ['entry' => '4'],
            ]],
        ])->save();
    }

    #[Test]
    public function it_only_shows_published_entries_by_default()
    {
        FilterAuthorizer::shouldReceive('allowedForSubResources')
            ->andReturn(['published', 'status']);

        EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(false)
            ->create();
        EntryFactory::collection('blog')
            ->id('7')
            ->slug('that-will-be-so-rad')
            ->data(['title' => 'That will be so rad!'])
            ->date(now()->addMonths(2))
            ->create();

        $query = <<<'GQL'
{
    entry(id: "6") {
        id
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => null]]);

        $query = <<<'GQL'
{
    entry(id: "6", filter: {published: true}) {
        id
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => null]]);

        $query = <<<'GQL'
{
    entry(id: "6", filter: { status: "draft" }) {
        id
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => [
                'id' => '6',
                'title' => 'That was so rad!',
            ]]]);

        $query = <<<'GQL'
{
    entry(id: "6", filter: { published: false }) {
        id
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => [
                'id' => '6',
                'title' => 'That was so rad!',
            ]]]);

        $query = <<<'GQL'
{
    entry(id: "6", filter: { status: "scheduled" }) {
        id
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => null]]);

        $query = <<<'GQL'
{
    entry(id: "7", filter: { status: "scheduled" }) {
        id
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => [
                'id' => '7',
                'title' => 'That will be so rad!',
            ]]]);
    }

    #[Test]
    public function it_only_shows_unpublished_entries_with_token()
    {
        FilterAuthorizer::shouldReceive('allowedForSubResources')
            ->andReturn(['published', 'status']);

        $entry = EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(false)
            ->create();

        LivePreview::tokenize('test-token', $entry);

        $query = <<<'GQL'
{
    entry(id: "6") {
        id
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => null]]);

        $this
            ->withoutExceptionHandling()
            ->post('/graphql?token=test-token', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => [
                'id' => '6',
                'title' => 'That was so rad!',
            ]]]);
    }

    #[Test]
    public function it_does_not_show_unpublished_entries_with_token_for_different_entry()
    {
        FilterAuthorizer::shouldReceive('allowedForSubResources')
            ->andReturn(['published', 'status']);

        EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(false)
            ->create();

        $other = EntryFactory::collection('blog')
            ->id('7')
            ->slug('other')
            ->data(['title' => 'Other'])
            ->create();

        LivePreview::tokenize('test-token', $other);

        $query = <<<'GQL'
{
    entry(id: "6") {
        id
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql?token=test-token', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => null]]);
    }

    #[Test]
    public function it_can_filter_entry_using_filters_allowed_for_the_given_collection()
    {
        config()->set('statamic.graphql.resources.collections', [
            'blog' => ['enabled' => true, 'allowed_filters' => ['title']],
            'events' => ['enabled' => true],
        ]);

        $query = <<<'GQL'
{
    entry(collection: "blog", id: "1", filter: { title: { contains: "Standard" } }) {
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => [
                'title' => 'Standard Blog Post',
            ]]]);
    }

    #[Test]
    public function it_only_allows_filters_allowed_for_all_collections_when_no_collection_is_given()
    {
        config()->set('statamic.graphql.resources.collections', [
            'blog' => ['enabled' => true, 'allowed_filters' => ['title']],
            'events' => ['enabled' => true],
        ]);

        $query = <<<'GQL'
{
    entry(id: "1", filter: { title: { contains: "Standard" } }) {
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertJson([
                'errors' => [[
                    'message' => 'validation',
                    'extensions' => [
                        'validation' => [
                            'filter' => ['Forbidden: title'],
                        ],
                    ],
                ]],
                'data' => [
                    'entry' => null,
                ],
            ]);
    }

    #[Test]
    public function it_forbids_filters_that_are_not_allowed_even_when_no_entry_matches()
    {
        EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(false)
            ->create();

        $query = <<<'GQL'
{
    entry(id: "6", filter: { title: { starts_with: "Nope" }, status: "draft" }) {
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertJson([
                'errors' => [[
                    'message' => 'validation',
                    'extensions' => [
                        'validation' => [
                            'filter' => ['Forbidden: title, status'],
                        ],
                    ],
                ]],
                'data' => [
                    'entry' => null,
                ],
            ]);
    }

    #[Test]
    public function it_does_not_find_unpublished_entries_using_allowed_filters()
    {
        config()->set('statamic.graphql.resources.collections', [
            '*' => ['enabled' => true, 'allowed_filters' => ['title']],
        ]);

        EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(false)
            ->create();

        $query = <<<'GQL'
{
    entry(id: "6", filter: { title: { starts_with: "That" } }) {
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => null]]);
    }

    #[Test]
    public function it_cannot_filter_entry_by_collection()
    {
        config()->set('statamic.graphql.resources.collections', [
            'blog' => ['enabled' => true, 'allowed_filters' => ['collection', 'title']],
            'events' => false,
        ]);

        $query = <<<'GQL'
{
    entry(filter: { collection: "events", title: { starts_with: "Event" } }) {
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertJson([
                'errors' => [[
                    'message' => 'validation',
                    'extensions' => [
                        'validation' => [
                            'filter' => ['Forbidden: collection'],
                        ],
                    ],
                ]],
                'data' => [
                    'entry' => null,
                ],
            ]);
    }

    #[Test]
    public function it_shows_unpublished_entries_with_token_when_querying_by_collection_and_filter()
    {
        config()->set('statamic.graphql.resources.collections', [
            'blog' => ['enabled' => true, 'allowed_filters' => ['slug']],
            'events' => ['enabled' => true],
        ]);

        $entry = EntryFactory::collection('blog')
            ->id('6')
            ->slug('that-was-so-rad')
            ->data(['title' => 'That was so rad!'])
            ->published(false)
            ->create();

        LivePreview::tokenize('test-token', $entry);

        $query = <<<'GQL'
{
    entry(collection: "blog", filter: { slug: "that-was-so-rad" }) {
        id
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => null]]);

        $this
            ->withoutExceptionHandling()
            ->post('/graphql?token=test-token', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => [
                'id' => '6',
                'title' => 'That was so rad!',
            ]]]);
    }

    #[Test]
    public function it_does_not_return_entries_outside_the_allowed_collections()
    {
        config()->set('statamic.graphql.resources.collections', [
            'blog' => ['enabled' => true],
            'events' => false,
        ]);

        FilterAuthorizer::shouldReceive('allowedForSubResources')
            ->with('graphql', 'collections', '*')
            ->andReturn(['collections']);

        $query = <<<'GQL'
{
    entry(id: "3", filter: { collections: { in: ["events"] } }) {
        title
    }
}
GQL;

        $this
            ->withoutExceptionHandling()
            ->post('/graphql', ['query' => $query])
            ->assertGqlOk()
            ->assertExactJson(['data' => ['entry' => null]]);
    }
}
