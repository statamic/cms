<?php

namespace Tests\API;

use Facades\Statamic\Console\Processes\Composer;
use Facades\Statamic\CP\LivePreview;
use Facades\Statamic\Fields\BlueprintRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Token;
use Statamic\Facades\User;
use Statamic\Query\Scopes\Scope;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class APITest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    #[Test]
    public function it_cannot_query_sites_by_default()
    {
        $this->assertEndpointNotFound('/api/sites');
    }

    #[Test]
    public function it_queries_sites()
    {
        Facades\Config::set('statamic.api.resources.sites', true);

        $this->setSites([
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => 'http://test.com/'],
            'fr' => ['name' => 'French', 'locale' => 'fr_FR', 'url' => 'http://fr.test.com/'],
            'de' => ['name' => 'German', 'locale' => 'de_DE', 'url' => 'http://test.com/de/'],
        ]);

        $this
            ->get('/api/sites')
            ->assertSuccessful()
            ->assertExactJson(['data' => [
                ['handle' => 'en', 'name' => 'English', 'locale' => 'en_US', 'short_locale' => 'en', 'url' => 'http://test.com'],
                ['handle' => 'fr', 'name' => 'French', 'locale' => 'fr_FR', 'short_locale' => 'fr', 'url' => 'http://fr.test.com'],
                ['handle' => 'de', 'name' => 'German', 'locale' => 'de_DE', 'short_locale' => 'de', 'url' => 'http://test.com/de'],
            ]]);
    }

    #[Test]
    public function it_cannot_query_collections_by_default()
    {
        Facades\Collection::make('pages')->save();

        $this->assertEndpointNotFound('/api/collections');
        $this->assertEndpointNotFound('/api/collections/pages');
    }

    #[Test]
    public function it_queries_collection_metadata()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('pages')->title('Pages')->structureContents(['root' => true, 'max_depth' => 3])->mount('home')->save();
        Facades\Entry::make()->collection('pages')->id('home')->slug('home')->published(true)->save();
        Facades\Collection::make('articles')->title('Articles')->save();

        $this
            ->get('/api/collections')
            ->assertSuccessful()
            ->assertExactJson(['data' => [
                [
                    'handle' => 'pages',
                    'title' => 'Pages',
                    'structure' => [
                        'max_depth' => 3,
                        'expects_root' => true,
                    ],
                    'mount' => 'home',
                    'api_url' => 'http://localhost/api/collections/pages',
                ],
                [
                    'handle' => 'articles',
                    'title' => 'Articles',
                    'structure' => null,
                    'mount' => null,
                    'api_url' => 'http://localhost/api/collections/articles',
                ],
            ]]);

        $this
            ->get('/api/collections/pages')
            ->assertSuccessful()
            ->assertExactJson(['data' => [
                'handle' => 'pages',
                'title' => 'Pages',
                'structure' => [
                    'max_depth' => 3,
                    'expects_root' => true,
                ],
                'mount' => 'home',
                'api_url' => 'http://localhost/api/collections/pages',
            ]]);
    }

    #[Test]
    public function it_only_queries_allowed_collections()
    {
        Facades\Config::set('statamic.api.resources.collections', ['articles']);

        Facades\Collection::make('pages')->save();
        Facades\Collection::make('articles')->title('Articles')->save();

        $this
            ->get('/api/collections')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.handle', 'articles');

        $this->assertEndpointNotFound('/api/collections/pages');
        $this->assertEndpointSuccessful('/api/collections/articles');
    }

    #[Test]
    public function it_queries_taxonomy_metadata()
    {
        Facades\Config::set('statamic.api.resources.taxonomies', true);

        Facades\Taxonomy::make('topics')->title('Topics')->save();
        Facades\Taxonomy::make('tags')->title('Tags')->save();

        $this
            ->get('/api/taxonomies')
            ->assertSuccessful()
            ->assertExactJson(['data' => [
                [
                    'handle' => 'topics',
                    'title' => 'Topics',
                    'api_url' => 'http://localhost/api/taxonomies/topics',
                ],
                [
                    'handle' => 'tags',
                    'title' => 'Tags',
                    'api_url' => 'http://localhost/api/taxonomies/tags',
                ],
            ]]);

        $this
            ->get('/api/taxonomies/topics')
            ->assertSuccessful()
            ->assertExactJson(['data' => [
                'handle' => 'topics',
                'title' => 'Topics',
                'api_url' => 'http://localhost/api/taxonomies/topics',
            ]]);
    }

    #[Test]
    public function it_only_queries_allowed_taxonomies()
    {
        Facades\Config::set('statamic.api.resources.taxonomies', ['tags']);

        Facades\Taxonomy::make('topics')->save();
        Facades\Taxonomy::make('tags')->title('Tags')->save();

        $this
            ->get('/api/taxonomies')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.handle', 'tags');

        $this->assertEndpointNotFound('/api/taxonomies/topics');
        $this->assertEndpointSuccessful('/api/taxonomies/tags');
    }

    #[Test]
    public function it_queries_nav_metadata()
    {
        Facades\Config::set('statamic.api.resources.navs', true);

        Facades\Nav::make('footer')->title('Footer')->maxDepth(2)->expectsRoot(false)->save();
        Facades\Nav::make('docs')->title('Docs')->save();

        $this
            ->get('/api/navs')
            ->assertSuccessful()
            ->assertExactJson(['data' => [
                [
                    'handle' => 'footer',
                    'title' => 'Footer',
                    'max_depth' => 2,
                    'expects_root' => false,
                    'api_url' => 'http://localhost/api/navs/footer',
                ],
                [
                    'handle' => 'docs',
                    'title' => 'Docs',
                    'max_depth' => null,
                    'expects_root' => false,
                    'api_url' => 'http://localhost/api/navs/docs',
                ],
            ]]);

        $this
            ->get('/api/navs/footer')
            ->assertSuccessful()
            ->assertExactJson(['data' => [
                'handle' => 'footer',
                'title' => 'Footer',
                'max_depth' => 2,
                'expects_root' => false,
                'api_url' => 'http://localhost/api/navs/footer',
            ]]);
    }

    #[Test]
    public function it_only_queries_allowed_navs()
    {
        Facades\Config::set('statamic.api.resources.navs', ['footer']);

        Facades\Nav::make('footer')->save();
        Facades\Nav::make('docs')->save();

        $this
            ->get('/api/navs')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.handle', 'footer');

        $this->assertEndpointSuccessful('/api/navs/footer');
        $this->assertEndpointNotFound('/api/navs/docs');
    }

    #[Test]
    public function it_queries_asset_container_metadata()
    {
        Facades\Config::set('statamic.api.resources.assets', true);

        Facades\AssetContainer::make('main')->title('Main')->save();
        Facades\AssetContainer::make('avatars')->title('Avatars')->save();

        $this
            ->get('/api/asset-containers')
            ->assertSuccessful()
            ->assertExactJson(['data' => [
                [
                    'handle' => 'main',
                    'title' => 'Main',
                    'api_url' => 'http://localhost/api/asset-containers/main',
                ],
                [
                    'handle' => 'avatars',
                    'title' => 'Avatars',
                    'api_url' => 'http://localhost/api/asset-containers/avatars',
                ],
            ]]);

        $this
            ->get('/api/asset-containers/main')
            ->assertSuccessful()
            ->assertExactJson(['data' => [
                'handle' => 'main',
                'title' => 'Main',
                'api_url' => 'http://localhost/api/asset-containers/main',
            ]]);
    }

    #[Test]
    public function it_only_queries_allowed_asset_containers()
    {
        Facades\Config::set('statamic.api.resources.assets', ['avatars']);

        Facades\AssetContainer::make('main')->save();
        Facades\AssetContainer::make('avatars')->title('Avatars')->save();

        $this
            ->get('/api/asset-containers')
            ->assertSuccessful()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.handle', 'avatars');

        $this->assertEndpointNotFound('/api/asset-containers/main');
        $this->assertEndpointSuccessful('/api/asset-containers/avatars');
    }

    #[Test]
    public function it_queries_form_sections()
    {
        Facades\Config::set('statamic.api.resources.forms', true);

        Facades\Form::make('contact')->title('Contact Us')->formFields([
            'sections' => [
                [
                    'display' => 'Your Details',
                    'instructions' => 'Tell us who you are',
                    'fields' => [
                        ['handle' => 'name', 'field' => ['type' => 'short_answer', 'display' => 'Your Name']],
                    ],
                ],
                [
                    'fields' => [
                        ['handle' => 'message', 'field' => ['type' => 'long_answer', 'display' => 'Message', 'width' => 50]],
                    ],
                ],
            ],
        ])->save();

        $this
            ->get('/api/forms/contact')
            ->assertSuccessful()
            ->assertJsonPath('data.sections', [
                [
                    'display' => 'Your Details',
                    'instructions' => 'Tell us who you are',
                    'fields' => [
                        'name' => ['type' => 'text', 'display' => 'Your Name', 'handle' => 'name', 'width' => 100],
                    ],
                ],
                [
                    'display' => null,
                    'instructions' => null,
                    'fields' => [
                        'message' => ['type' => 'textarea', 'display' => 'Message', 'width' => 50, 'handle' => 'message'],
                    ],
                ],
            ])
            ->assertJsonCount(1, 'data.pages')
            ->assertJsonPath('data.pages.0.id', 'main')
            ->assertJsonPath('data.pages.0.display', null)
            ->assertJsonPath('data.pages.0.sections.*.display', ['Your Details', null]);
    }

    #[Test]
    public function it_expands_imported_fieldset_sections_in_form_sections_and_pages()
    {
        Facades\Config::set('statamic.api.resources.forms', true);

        Facades\Fieldset::make('address')->setContents([
            'sections' => [
                [
                    'display' => 'Street',
                    'fields' => [
                        ['handle' => 'street', 'field' => ['type' => 'text']],
                    ],
                ],
                [
                    'display' => 'Location',
                    'instructions' => 'Where are you?',
                    'fields' => [
                        ['handle' => 'city', 'field' => ['type' => 'text']],
                    ],
                ],
            ],
        ])->save();

        Facades\Form::make('contact')->formFields([
            'sections' => [
                [
                    'display' => 'Your Details',
                    'fields' => [
                        ['handle' => 'name', 'field' => ['type' => 'short_answer']],
                        ['import' => 'address', 'prefix' => 'home_', 'config' => ['city' => ['display' => 'Home City']]],
                        ['handle' => 'email', 'field' => ['type' => 'short_answer']],
                    ],
                ],
            ],
        ])->save();

        $expected = [
            [
                'display' => 'Your Details',
                'instructions' => null,
                'fields' => [
                    'name' => ['type' => 'text', 'handle' => 'name', 'width' => 100],
                ],
            ],
            [
                'display' => 'Street',
                'instructions' => null,
                'fields' => [
                    'home_street' => ['type' => 'text', 'handle' => 'home_street', 'width' => 100],
                ],
            ],
            [
                'display' => 'Location',
                'instructions' => 'Where are you?',
                'fields' => [
                    'home_city' => ['type' => 'text', 'display' => 'Home City', 'handle' => 'home_city', 'width' => 100],
                ],
            ],
            [
                'display' => 'Your Details',
                'instructions' => null,
                'fields' => [
                    'email' => ['type' => 'text', 'handle' => 'email', 'width' => 100],
                ],
            ],
        ];

        $this
            ->get('/api/forms/contact')
            ->assertSuccessful()
            ->assertJsonPath('data.sections', $expected)
            ->assertJsonPath('data.pages.0.sections', $expected);
    }

    #[Test]
    public function it_queries_form_pages()
    {
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

        Facades\Config::set('statamic.api.resources.forms', true);

        Facades\Form::make('contact')->title('Contact Us')->formFields([
            'pages' => [
                [
                    'id' => 'about_you',
                    'display' => 'About You',
                    'instructions' => 'Tell us who you are',
                    'sections' => [
                        [
                            'display' => 'Your Details',
                            'fields' => [
                                ['handle' => 'name', 'field' => ['type' => 'short_answer', 'display' => 'Your Name']],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'your_message',
                    'sections' => [
                        [
                            'fields' => [
                                ['handle' => 'message', 'field' => ['type' => 'long_answer', 'display' => 'Message']],
                            ],
                        ],
                    ],
                ],
            ],
        ])->save();

        $this
            ->get('/api/forms/contact')
            ->assertSuccessful()
            ->assertJsonPath('data.pages', [
                [
                    'id' => 'about_you',
                    'display' => 'About You',
                    'instructions' => 'Tell us who you are',
                    'sections' => [
                        [
                            'display' => 'Your Details',
                            'instructions' => null,
                            'fields' => [
                                'name' => ['type' => 'text', 'display' => 'Your Name', 'handle' => 'name', 'width' => 100],
                            ],
                        ],
                    ],
                ],
                [
                    'id' => 'your_message',
                    'display' => null,
                    'instructions' => null,
                    'sections' => [
                        [
                            'display' => null,
                            'instructions' => null,
                            'fields' => [
                                'message' => ['type' => 'textarea', 'display' => 'Message', 'handle' => 'message', 'width' => 100],
                            ],
                        ],
                    ],
                ],
            ])
            ->assertJsonPath('data.sections.*.display', ['Your Details', null]);
    }

    #[Test]
    public function it_queries_form_access_restrictions()
    {
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);
        Carbon::setTestNow('2026-07-06 12:00:00');

        Facades\Config::set('statamic.api.resources.forms', true);

        Facades\Form::make('contact')->save();
        Facades\Form::make('members')->data(['require_login' => true, 'require_login_message' => 'Members only.'])->save();
        Facades\Form::make('applications')->data(['close_date' => '2026-07-01 09:00', 'closed_message' => 'Applications have closed.'])->save();
        $limited = tap(Facades\Form::make('limited')->data(['submission_limit' => 1]))->save();
        $limited->makeSubmission()->save();

        $this
            ->get('/api/forms/contact')
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.require_login', false)
            ->assertJsonPath('data.closed_message', 'This form is no longer accepting submissions.')
            ->assertJsonPath('data.require_login_message', 'You must be logged in to submit this form.')
            ->assertJsonMissingPath('data.restriction_message');

        $this
            ->get('/api/forms/members')
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'open')
            ->assertJsonPath('data.require_login', true)
            ->assertJsonPath('data.closed_message', 'This form is no longer accepting submissions.')
            ->assertJsonPath('data.require_login_message', 'Members only.')
            ->assertJsonMissingPath('data.restriction_message');

        $this
            ->get('/api/forms/applications')
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'closed')
            ->assertJsonPath('data.require_login', false)
            ->assertJsonPath('data.closed_message', 'Applications have closed.')
            ->assertJsonPath('data.require_login_message', 'You must be logged in to submit this form.')
            ->assertJsonMissingPath('data.restriction_message');

        $this
            ->get('/api/forms/limited')
            ->assertSuccessful()
            ->assertJsonPath('data.status', 'limit_reached')
            ->assertJsonPath('data.require_login', false)
            ->assertJsonPath('data.closed_message', 'This form is no longer accepting submissions.')
            ->assertJsonMissingPath('data.restriction_message');
    }

    #[Test]
    public function it_selects_entry_fields()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('pages')->save();
        Facades\Entry::make()->collection('pages')->id('about')->slug('about')->published(true)->data(['title' => 'About'])->save();

        $full = $this->get('/api/collections/pages/entries/about')->assertSuccessful()->json('data');

        $this->assertArrayHasKey('title', $full);
        $this->assertArrayHasKey('slug', $full);
        $this->assertGreaterThan(2, count($full));

        $this
            ->get('/api/collections/pages/entries?fields=id,title')
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', 'about')
            ->assertJsonPath('data.0.title', 'About')
            ->assertJsonMissingPath('data.0.slug');

        $this
            ->get('/api/collections/pages/entries/about?fields=id,title')
            ->assertSuccessful()
            ->assertJsonPath('data.id', 'about')
            ->assertJsonPath('data.title', 'About')
            ->assertJsonMissingPath('data.slug');

        $arrayForm = $this
            ->get('/api/collections/pages/entries/about?fields[]=id&fields[]=title')
            ->assertSuccessful()
            ->json('data');

        $this->assertArrayHasKey('title', $arrayForm);
        $this->assertArrayHasKey('slug', $arrayForm);
    }

    #[Test]
    public function it_selects_asset_fields()
    {
        Facades\Config::set('statamic.api.resources.assets', true);

        config(['filesystems.disks.test' => [
            'driver' => 'local',
            'root' => __DIR__.'/tmp',
        ]]);

        Storage::fake('test');
        Storage::disk('test')->put('foo.jpg', '');

        Facades\AssetContainer::make('main')->disk('test')->save();
        Facades\Asset::make()->container('main')->path('foo.jpg')->data(['alt' => 'A picture'])->save();

        $full = $this->get('/api/assets/main/foo.jpg')->assertSuccessful()->json('data');

        $this->assertArrayHasKey('alt', $full);
        $this->assertArrayHasKey('url', $full);
        $this->assertGreaterThan(2, count($full));

        $this
            ->get('/api/assets/main?fields=id,alt')
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', 'main::foo.jpg')
            ->assertJsonPath('data.0.alt', 'A picture')
            ->assertJsonMissingPath('data.0.url');

        $this
            ->get('/api/assets/main/foo.jpg?fields=id,alt')
            ->assertSuccessful()
            ->assertJsonPath('data.id', 'main::foo.jpg')
            ->assertJsonPath('data.alt', 'A picture')
            ->assertJsonMissingPath('data.url');
    }

    #[Test]
    public function it_filters_entries_by_site_query_param()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        $this->setSites([
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => 'http://localhost/'],
            'fr' => ['name' => 'French', 'locale' => 'fr_FR', 'url' => 'http://localhost/fr/'],
        ]);

        Facades\Collection::make('pages')->sites(['en', 'fr'])->save();
        Facades\Entry::make()->collection('pages')->locale('en')->id('about')->slug('about')->published(true)->data(['title' => 'About'])->save();
        Facades\Entry::make()->collection('pages')->locale('fr')->origin('about')->id('about-fr')->slug('a-propos')->published(true)->data(['title' => 'A propos'])->save();

        $this->assertEndpointDataCount('/api/collections/pages/entries', 2);
        $this->assertEndpointDataCount('/api/collections/pages/entries?site=fr', 1);

        $this
            ->get('/api/collections/pages/entries?site=fr')
            ->assertSuccessful()
            ->assertJsonPath('data.0.id', 'about-fr')
            ->assertJsonPath('data.0.title', 'A propos');

        $this
            ->get('/api/collections/pages/entries/about?site=fr')
            ->assertSuccessful()
            ->assertJsonPath('data.id', 'about-fr')
            ->assertJsonPath('data.title', 'A propos');

        $this->assertEndpointNotFound('/api/collections/pages/entries/about?site=bogus');
    }

    #[Test]
    public function it_filters_terms_by_site_query_param()
    {
        Facades\Config::set('statamic.api.resources.taxonomies', true);

        $this->setSites([
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => 'http://localhost/'],
            'fr' => ['name' => 'French', 'locale' => 'fr_FR', 'url' => 'http://localhost/fr/'],
        ]);

        Facades\Taxonomy::make('topics')->sites(['en', 'fr'])->save();
        Facades\Term::make()->taxonomy('topics')->slug('dance')->dataForLocale('en', ['title' => 'Dance'])->save();
        Facades\Term::find('topics::dance')->in('fr')->data(['title' => 'Danse'])->save();

        $this
            ->get('/api/taxonomies/topics/terms?site=fr')
            ->assertSuccessful()
            ->assertJsonPath('data.0.title', 'Danse');

        $this
            ->get('/api/taxonomies/topics/terms/dance?site=fr')
            ->assertSuccessful()
            ->assertJsonPath('data.title', 'Danse');

        $this->assertEndpointNotFound('/api/taxonomies/topics/terms/dance?site=bogus');
    }

    #[Test]
    public function it_pongs_when_pinged()
    {
        $this
            ->get('/api/ping')
            ->assertSuccessful()
            ->assertExactJson(['ping' => 'pong']);
    }

    #[Test]
    public function not_found_responses_are_formatted_with_json()
    {
        $this
            ->get('/api/blah')
            ->assertNotFound()
            ->assertJson(['message' => 'Not found.']);
    }

    #[Test]
    #[DataProvider('entryNotFoundProvider')]
    public function it_handles_not_found_entries($url, $requestShouldSucceed)
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('pages')->save();
        Facades\Collection::make('articles')->save();

        Facades\Entry::make()->collection('pages')->id('about')->slug('about')->published(true)->save();

        if ($requestShouldSucceed) {
            $this->assertEndpointSuccessful($url);
        } else {
            $this->assertEndpointNotFound($url);
        }
    }

    public static function entryNotFoundProvider()
    {
        return [
            'valid entry id' => ['/api/collections/pages/entries/about', true],
            'invalid entry id' => ['/api/collections/pages/entries/dance', false],
            'valid entry id but wrong collection' => ['/api/collections/articles/entries/about', false],
        ];
    }

    #[Test]
    public function it_resolves_entries_by_slug()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('pages')->save();
        Facades\Entry::make()->collection('pages')->id('123')->slug('about')->published(true)->data(['title' => 'About'])->save();

        $this
            ->get('/api/collections/pages/entries/about')
            ->assertSuccessful()
            ->assertJsonPath('data.id', '123')
            ->assertJsonPath('data.slug', 'about');
    }

    #[Test]
    public function it_prefers_entry_id_over_slug()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('pages')->save();
        Facades\Entry::make()->collection('pages')->id('about')->slug('about-page')->published(true)->data(['title' => 'By ID'])->save();
        Facades\Entry::make()->collection('pages')->id('other')->slug('about')->published(true)->data(['title' => 'By Slug'])->save();

        $this
            ->get('/api/collections/pages/entries/about')
            ->assertSuccessful()
            ->assertJsonPath('data.id', 'about')
            ->assertJsonPath('data.title', 'By ID');
    }

    #[Test]
    public function it_resolves_duplicate_slugs_to_the_first_collection_site()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        $this->setSites([
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => 'http://localhost/'],
            'fr' => ['name' => 'French', 'locale' => 'fr_FR', 'url' => 'http://localhost/fr/'],
        ]);

        Facades\Collection::make('pages')->sites(['en', 'fr'])->save();
        Facades\Entry::make()->collection('pages')->locale('en')->id('about-en')->slug('about')->published(true)->data(['title' => 'About'])->save();
        Facades\Entry::make()->collection('pages')->locale('fr')->id('about-fr')->slug('about')->published(true)->data(['title' => 'A propos'])->save();

        $this
            ->get('/api/collections/pages/entries/about')
            ->assertSuccessful()
            ->assertJsonPath('data.id', 'about-en')
            ->assertJsonPath('data.title', 'About');

        $this
            ->get('/api/collections/pages/entries/about?site=fr')
            ->assertSuccessful()
            ->assertJsonPath('data.id', 'about-fr')
            ->assertJsonPath('data.title', 'A propos');
    }

    public static function exampleFiltersProvider()
    {
        return [['status:is'], ['published:is'], ['title:is']];
    }

    #[Test]
    #[DataProvider('exampleFiltersProvider')]
    public function it_cannot_filter_entries_by_default($filter)
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('pages')->save();

        Facades\Entry::make()->collection('pages')->id('about')->slug('about')->published(true)->save();
        Facades\Entry::make()->collection('pages')->id('dance')->slug('dance')->published(false)->save();
        Facades\Entry::make()->collection('pages')->id('nectar')->slug('nectar')->published(false)->save();

        $field = explode(':', $filter)[0];

        $this
            ->get("/api/collections/pages/entries?filter[{$filter}]=published")
            ->assertJson([
                'message' => "Forbidden filter: {$field}",
            ]);
    }

    #[Test]
    public function it_filters_published_entries_by_default()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('pages')->save();

        Facades\Entry::make()->collection('pages')->id('about')->slug('about')->published(true)->save();
        Facades\Entry::make()->collection('pages')->id('dance')->slug('dance')->published(false)->save();
        Facades\Entry::make()->collection('pages')->id('nectar')->slug('nectar')->published(false)->save();

        $this->assertEndpointDataCount('/api/collections/pages/entries', 1);
        $this->assertEndpointSuccessful('/api/collections/pages/entries/about');
        $this->assertEndpointNotFound('/api/collections/pages/entries/dance');
        $this->assertEndpointNotFound('/api/collections/pages/entries/nectar');
    }

    #[Test]
    public function it_filters_out_future_entries_from_future_private_collection()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('test')->dated(true)
            ->pastDateBehavior('public')
            ->futureDateBehavior('private')
            ->save();

        Facades\Entry::make()->collection('test')->id('a')->published(true)->date(now()->addDay())->save();
        Facades\Entry::make()->collection('test')->id('b')->published(false)->date(now()->addDay())->save();
        Facades\Entry::make()->collection('test')->id('c')->published(true)->date(now()->subDay())->save();
        Facades\Entry::make()->collection('test')->id('d')->published(false)->date(now()->subDay())->save();

        $response = $this->get('/api/collections/test/entries')->assertSuccessful();
        $this->assertCount(1, $response->getData()->data);
        $response->assertJsonPath('data.0.id', 'c');
    }

    #[Test]
    public function it_filters_out_past_entries_from_past_private_collection()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('test')->dated(true)
            ->pastDateBehavior('private')
            ->futureDateBehavior('public')
            ->save();

        Facades\Entry::make()->collection('test')->id('a')->published(true)->date(now()->addDay())->save();
        Facades\Entry::make()->collection('test')->id('b')->published(false)->date(now()->addDay())->save();
        Facades\Entry::make()->collection('test')->id('c')->published(true)->date(now()->subDay())->save();
        Facades\Entry::make()->collection('test')->id('d')->published(false)->date(now()->subDay())->save();

        $response = $this->get('/api/collections/test/entries')->assertSuccessful();
        $this->assertCount(1, $response->getData()->data);
        $response->assertJsonPath('data.0.id', 'a');
    }

    #[Test]
    public function it_can_use_a_query_scope_on_collection_entries_when_configuration_allows_for_it()
    {
        app('statamic.scopes')['test_scope'] = TestScope::class;

        Facades\Config::set('statamic.api.resources.collections.pages', [
            'allowed_query_scopes' => ['test_scope'],
        ]);

        Facades\Collection::make('pages')->save();

        Facades\Entry::make()->collection('pages')->id('about')->slug('about')->published(true)->save();
        Facades\Entry::make()->collection('pages')->id('dance')->slug('dance')->published(true)->save();
        Facades\Entry::make()->collection('pages')->id('nectar')->slug('nectar')->published(true)->save();

        $this->assertEndpointDataCount('/api/collections/pages/entries?query_scope[test_scope][operator]=is&query_scope[test_scope][value]=about', 1);
        $this->assertEndpointDataCount('/api/collections/pages/entries?query_scope[test_scope][operator]=isnt&query_scope[test_scope][value]=about', 2);
    }

    #[Test]
    public function it_can_filter_collection_entries_when_configuration_allows_for_it()
    {
        Facades\Config::set('statamic.api.resources.collections.pages', [
            'allowed_filters' => ['status', 'published'],
        ]);

        Facades\Collection::make('pages')->save();

        Facades\Entry::make()->collection('pages')->id('about')->slug('about')->published(true)->save();
        Facades\Entry::make()->collection('pages')->id('dance')->slug('dance')->published(false)->save();
        Facades\Entry::make()->collection('pages')->id('nectar')->slug('nectar')->published(false)->save();

        $this->assertEndpointDataCount('/api/collections/pages/entries?filter[status:is]=published', 1);
        $this->assertEndpointDataCount('/api/collections/pages/entries?filter[status:is]=draft', 2);
        $this->assertEndpointDataCount('/api/collections/pages/entries?filter[published:is]=true', 1);
        $this->assertEndpointDataCount('/api/collections/pages/entries?filter[published:is]=false', 2);
        $this->assertEndpointDataCount('/api/collections/pages/entries?filter[status:is]=any', 3);
    }

    #[Test]
    public function it_filters_published_entries_in_collection_tree_route_by_default()
    {
        Facades\Config::set('statamic.api.resources.collections.pages', [
            'allowed_filters' => ['status', 'published'],
        ]);

        Facades\Collection::make('pages')->structureContents(['root' => true])->save();

        Facades\Entry::make()->collection('pages')->id('one')->slug('one')->published(true)->save();
        Facades\Entry::make()->collection('pages')->id('two')->slug('two')->published(false)->save();
        Facades\Entry::make()->collection('pages')->id('three')->slug('three')->published(false)->save();

        Facades\Collection::find('pages')->structure()->makeTree('en', [
            ['entry' => 'one'],
            ['entry' => 'two'],
            ['entry' => 'three'],
        ])->save();

        $this->assertEndpointDataCount('/api/collections/pages/tree', 1);
        $this->assertEndpointDataCount('/api/collections/pages/tree?filter[status:is]=published', 1);
        $this->assertEndpointDataCount('/api/collections/pages/tree?filter[status:is]=draft', 2);
        $this->assertEndpointDataCount('/api/collections/pages/tree?filter[published:is]=true', 1);
        $this->assertEndpointDataCount('/api/collections/pages/tree?filter[published:is]=false', 2);
    }

    #[Test]
    public function it_filters_published_entries_on_term_entries_route_by_default()
    {
        Facades\Config::set('statamic.api.resources.taxonomies', true);
        Facades\Config::set('statamic.api.resources.collections.pages', [
            'allowed_filters' => ['status', 'published'],
        ]);

        Facades\Taxonomy::make('topics')->save();

        Facades\Term::make()->taxonomy('topics')->inDefaultLocale()->slug('dance')->data([])->save();

        Facades\Collection::make('pages')->taxonomies(['topics'])->save();

        Facades\Entry::make()->collection('pages')->slug('one')->published(true)->data(['topics' => 'dance'])->save();
        Facades\Entry::make()->collection('pages')->slug('two')->published(false)->data(['topics' => 'dance'])->save();
        Facades\Entry::make()->collection('pages')->slug('three')->published(false)->data(['topics' => 'dance'])->save();

        $this->assertEndpointDataCount('/api/taxonomies/topics/terms/dance/entries', 1);
        $this->assertEndpointDataCount('/api/taxonomies/topics/terms/dance/entries?filter[status:is]=published', 1);
        $this->assertEndpointDataCount('/api/taxonomies/topics/terms/dance/entries?filter[status:is]=draft', 2);
        $this->assertEndpointDataCount('/api/taxonomies/topics/terms/dance/entries?filter[published:is]=true', 1);
        $this->assertEndpointDataCount('/api/taxonomies/topics/terms/dance/entries?filter[published:is]=false', 2);
    }

    #[Test]
    public function it_filters_published_entries_in_nav_route_by_default()
    {
        Facades\Config::set('statamic.api.resources.navs', true);

        Facades\Collection::make('pages')->save();

        $nav = Facades\Nav::make('footer');
        $nav->makeTree('en', [
            ['entry' => 'one'],
            ['entry' => 'two'],
            ['entry' => 'three'],
            ['title' => 'Balki Bartokomous'],
        ])->save();
        $nav->save();

        Facades\Entry::make()->collection('pages')->id('one')->slug('one')->published(true)->save();
        Facades\Entry::make()->collection('pages')->id('two')->slug('two')->published(false)->save();
        Facades\Entry::make()->collection('pages')->id('three')->slug('three')->published(false)->save();

        $this->assertEndpointDataCount('/api/navs/footer/tree', 2);
    }

    #[Test]
    public function it_gets_origin_id_in_nav_route_when_an_item_is_not_linked_to_an_entry()
    {
        Facades\Config::set('statamic.api.resources.navs', true);

        Facades\Collection::make('pages')->save();

        $nav = Facades\Nav::make('footer');
        $nav->makeTree('en', [
            ['entry' => 'one'],
            ['title' => 'Balki Bartokomous', 'url' => 'https://balki.com'],
        ])->save();
        $nav->save();

        Facades\Entry::make()->collection('pages')->id('one')->slug('one')->published(true)->save();

        $this
            ->get('/api/navs/footer/tree?fields=title,origin_id')
            ->assertSuccessful()
            ->assertJsonPath('data.1.page.title', 'Balki Bartokomous')
            ->assertJsonPath('data.1.page.origin_id', null);
    }

    #[Test]
    public function it_filters_by_taxonomy_terms()
    {
        Facades\Config::set('statamic.api.resources.collections.test', [
            'allowed_filters' => ['taxonomy:tags', 'taxonomy:categories'],
        ]);

        $this->makeTaxonomy('tags')->save();
        $this->makeTaxonomy('categories')->save();
        $this->makeCollection('test')->taxonomies(['tags', 'categories'])->save();

        $this->makeEntry('test', '1')->data(['tags' => ['rad'], 'categories' => ['news']])->save();
        $this->makeEntry('test', '2')->data(['tags' => ['awesome'], 'categories' => ['events']])->save();
        $this->makeEntry('test', '3')->data(['tags' => ['rad', 'awesome']])->save();
        $this->makeEntry('test', '4')->data(['tags' => ['meh']])->save();
        $this->makeEntry('test', '5')->data(['tags' => []])->save();

        // Where term in
        $this->assertEquals([1, 3], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:in]=rad'));
        $this->assertEquals([1, 3], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:any]=rad'));
        $this->assertEquals([1, 3], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags]=rad')); // shorthand

        // Where any of these terms in
        $this->assertEquals([1, 3, 4], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:in]=rad,meh'));
        $this->assertEquals([1, 3, 4], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:any]=rad,meh'));
        $this->assertEquals([1, 3, 4], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags]=rad,meh')); // shorthand

        // Where term not in
        $this->assertEquals([2, 4, 5], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:not_in]=rad'));
        $this->assertEquals([2, 4, 5], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:not]=rad'));

        // Where terms not in
        $this->assertEquals([4, 5], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:not_in]=rad,awesome'));
        $this->assertEquals([4, 5], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:not]=rad,awesome'));

        // Where all of these terms in
        $this->assertEquals([3], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:all]=rad,awesome'));

        // Ensure in and not logic intersect properly
        $this->assertEquals([1, 3], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:in]=rad,meh&filter[taxonomy:tags:not]=meh'));

        // Ensure in logic intersects properly across multiple taxonomies
        $this->assertEquals([1], $this->getDataIds('/api/collections/test/entries?filter[taxonomy:tags:in]=rad,meh&filter[taxonomy:categories:in]=news'));
    }

    #[Test]
    public function it_excludes_keys()
    {
        Facades\Config::set('statamic.api.resources.collections', true);
        Facades\Config::set('statamic.api.cache', false);

        Facades\Collection::make('pages')->save();

        Facades\Entry::make()->collection('pages')->id('dance')->slug('dance')->published(true)->save();

        $apiUrl = 'http://localhost/api/collections/pages/entries/dance';
        $editUrl = 'http://localhost/cp/collections/pages/entries/dance';

        $this
            ->get('/api/collections/pages/entries')
            ->assertJsonPath('data.0.api_url', $apiUrl)
            ->assertJsonPath('data.0.edit_url', $editUrl);

        $this
            ->get('/api/collections/pages/entries/dance')
            ->assertJsonPath('data.api_url', $apiUrl)
            ->assertJsonPath('data.edit_url', $editUrl);

        Facades\Config::set('statamic.api.excluded_keys', ['api_url', 'edit_url']);

        $this
            ->get('/api/collections/pages/entries')
            ->assertJsonPath('data.0.api_url', null)
            ->assertJsonPath('data.0.edit_url', null);

        $this
            ->get('/api/collections/pages/entries/dance')
            ->assertJsonPath('data.api_url', null)
            ->assertJsonPath('data.edit_url', null);
    }

    #[Test]
    public function next_prev_link_include_original_query_params()
    {
        Facades\Config::set('statamic.api.cache', false);
        Facades\Config::set('statamic.api.resources.collections.pages', [
            'allowed_filters' => ['published'],
        ]);

        Facades\Collection::make('pages')->save();

        Facades\Entry::make()->collection('pages')->id('dance')->slug('dance')->published(true)->save();
        Facades\Entry::make()->collection('pages')->id('swing')->slug('swing')->published(true)->save();
        Facades\Entry::make()->collection('pages')->id('jazz')->slug('jazz')->published(true)->save();

        $this
            ->get('/api/collections/pages/entries?limit=2&sort=-date&filter[published]=true&fields=id,title&site=en&unknown=param')
            ->assertJsonPath('links.first', 'http://localhost/api/collections/pages/entries?filter%5Bpublished%5D=true&limit=2&sort=-date&fields=id%2Ctitle&site=en&page=1')
            ->assertJsonPath('links.next', 'http://localhost/api/collections/pages/entries?filter%5Bpublished%5D=true&limit=2&sort=-date&fields=id%2Ctitle&site=en&page=2');
    }

    #[Test]
    public function relationships_are_shallow_augmented()
    {
        Facades\Config::set('statamic.api.resources.collections', true);

        // use two collections just so the related entries dont show up in the listing.
        Facades\Collection::make('pages')->save();
        Facades\Collection::make('other')->save();

        $blueprint = Blueprint::makeFromFields([
            'foo' => ['type' => 'text'],
            'bar' => ['type' => 'entries'],
        ]);
        $other = Blueprint::makeFromFields([]);
        BlueprintRepository::shouldReceive('in')->with('collections/pages')->andReturn(collect([
            'page' => $blueprint->setHandle('post'),
        ]));
        BlueprintRepository::shouldReceive('in')->with('collections/other')->andReturn(collect([
            'other' => $other->setHandle('other'),
        ]));

        Facades\Entry::make()->collection('other')->id('two')->slug('two')->published(true)->save();
        Facades\Entry::make()->collection('other')->id('three')->slug('three')->published(true)->save();

        Facades\Entry::make()->collection('pages')->id('about')->slug('about')->published(true)
            ->set('foo', 'foo text value')
            ->set('bar', ['two', 'three'])
            ->save();

        $this->get('/api/collections/pages/entries')->assertJson([
            'data' => [
                [
                    'foo' => 'foo text value',
                    'bar' => [
                        ['id' => 'two'],
                        ['id' => 'three'],
                    ],
                ],
            ],
        ]);

        $this->get('/api/collections/pages/entries/about')->assertJson([
            'data' => [
                'foo' => 'foo text value',
                'bar' => [
                    ['id' => 'two'],
                    ['id' => 'three'],
                ],
            ],
        ]);
    }

    #[Test]
    public function can_view_entries_when_cp_route_is_empty()
    {
        Facades\Config::set('statamic.cp.route', '');
        Facades\Config::set('statamic.api.resources.collections', true);

        Facades\Collection::make('pages')->save();
        Facades\Entry::make()->collection('pages')->id('home')->data(['title' => 'Home'])->save();

        $this->get('/api/collections/pages/entries/home')->assertJson([
            'data' => [
                'title' => 'Home',
            ],
        ]);
    }

    #[Test]
    #[DataProvider('userPasswordFilterProvider')]
    public function it_never_allows_filtering_users_by_password($filter)
    {
        Facades\Config::set('statamic.api.resources.users', [
            'allowed_filters' => ['password', 'password_hash'],
        ]);

        User::make()->id('one')->email('one@domain.com')->passwordHash('abc')->save();
        User::make()->id('two')->email('two@domain.com')->passwordHash('def')->save();

        $field = explode(':', $filter)[0];

        $this
            ->get("/api/users?filter[{$filter}]=abc")
            ->assertJson([
                'message' => "Forbidden filter: {$field}",
            ]);
    }

    #[Test]
    public function it_replaces_entries_using_live_preview_token()
    {
        Facades\Config::set('statamic.api.resources.collections', true);
        Facades\Collection::make('pages')->save();
        Facades\Entry::make()->collection('pages')->id('dance')->set('title', 'Dance')->slug('dance')->save();

        $substitute = Facades\Entry::make()->collection('pages')->id('dance')->set('title', 'Dance modified in live preview')->slug('dance');

        $this->get('/api/collections/pages/entries/dance')->assertJson([
            'data' => [
                'title' => 'Dance',
            ],
        ]);

        LivePreview::tokenize('test-token', $substitute);

        $this->get('/api/collections/pages/entries/dance?token=test-token')->assertJson([
            'data' => [
                'title' => 'Dance modified in live preview',
            ],
        ]);
    }

    #[Test]
    public function live_preview_token_bypasses_entry_status_check()
    {
        Facades\Config::set('statamic.api.resources.collections', true);
        Facades\Collection::make('pages')->save();
        $entry = tap(Facades\Entry::make()->collection('pages')->id('dance')->published(false)->set('title', 'Dance')->slug('dance'))->save();

        $this->get('/api/collections/pages/entries/dance')->assertJson([
            'message' => 'Not found.',
        ]);

        LivePreview::tokenize('test-token', $entry);

        $this->get('/api/collections/pages/entries/dance?token=test-token')->assertJson([
            'data' => [
                'title' => 'Dance',
            ],
        ]);
    }

    #[Test]
    public function non_live_preview_tokens_doesnt_bypass_entry_status_check()
    {
        Facades\Config::set('statamic.api.resources.collections', true);
        Facades\Collection::make('pages')->save();
        $entry = tap(Facades\Entry::make()->collection('pages')->id('dance')->published(false)->set('title', 'Dance')->slug('dance'))->save();

        $this->get('/api/collections/pages/entries/dance')->assertJson([
            'message' => 'Not found.',
        ]);

        Token::make('test-token', FakeTokenHandler::class)->save();

        $this->get('/api/collections/pages/entries/dance?token=test-token')->assertJson([
            'message' => 'Not found.',
        ]);
    }

    #[Test]
    public function live_preview_token_for_different_entry_doesnt_bypass_status_check()
    {
        Facades\Config::set('statamic.api.resources.collections', true);
        Facades\Collection::make('pages')->save();
        tap(Facades\Entry::make()->collection('pages')->id('dance')->published(false)->set('title', 'Dance')->slug('dance'))->save();
        $otherEntry = tap(Facades\Entry::make()->collection('pages')->id('sing')->published(true)->set('title', 'Sing')->slug('sing'))->save();

        LivePreview::tokenize('test-token', $otherEntry);

        $this->get('/api/collections/pages/entries/dance?token=test-token')->assertJson([
            'message' => 'Not found.',
        ]);
    }

    #[Test]
    public function it_replaces_terms_using_live_preview_token()
    {
        Facades\Config::set('statamic.api.resources.taxonomies', true);
        Facades\Taxonomy::make('topics')->save();
        Facades\Term::make()->taxonomy('topics')->inDefaultLocale()->slug('dance')->data(['title' => 'Dance'])->save();

        $substitute = Facades\Term::make()->taxonomy('topics')->inDefaultLocale()->slug('dance')->data(['title' => 'Dance modified in live preview']);

        $this->get('/api/taxonomies/topics/terms/dance')->assertJson([
            'data' => [
                'title' => 'Dance',
            ],
        ]);

        LivePreview::tokenize('test-token', $substitute);

        $this->get('/api/taxonomies/topics/terms/dance?token=test-token')->assertJson([
            'data' => [
                'title' => 'Dance modified in live preview',
            ],
        ]);
    }

    public static function userPasswordFilterProvider()
    {
        return collect([
            'password',
            'password:is',
            'password:regex',
            'password_hash',
            'password_hash:is',
            'password_hash:regex',
        ])->mapWithKeys(fn ($filter) => [$filter => [$filter]])->all();
    }

    #[Test]
    #[DataProvider('termNotFoundProvider')]
    public function it_handles_not_found_terms($url, $requestShouldSucceed)
    {
        Facades\Config::set('statamic.api.resources.taxonomies', true);

        Facades\Taxonomy::make('tags')->save();
        Facades\Taxonomy::make('categories')->save();

        Facades\Term::make('test')->taxonomy('tags')->dataForLocale('en', [])->save();

        if ($requestShouldSucceed) {
            $this->assertEndpointSuccessful($url);
        } else {
            $this->assertEndpointNotFound($url);
        }
    }

    public static function termNotFoundProvider()
    {
        return [
            'valid term id' => ['/api/taxonomies/tags/terms/test', true],
            'invalid term id' => ['/api/taxonomies/tags/terms/missing', false],
            'valid term id but wrong collection' => ['/api/taxonomies/categories/terms/test', false],
        ];
    }

    #[Test]
    public function can_view_terms_when_cp_route_is_empty()
    {
        Facades\Config::set('statamic.cp.route', '');
        Facades\Config::set('statamic.api.resources.taxonomies', true);

        Facades\Taxonomy::make('topics')->save();
        Facades\Term::make()->taxonomy('topics')->inDefaultLocale()->slug('dance')->data(['title' => 'Dance'])->save();

        $this->get('/api/taxonomies/topics/terms/dance')->assertJson([
            'data' => [
                'title' => 'Dance',
            ],
        ]);
    }

    #[Test]
    public function it_never_allows_filtering_collection_entries_by_collection()
    {
        Facades\Config::set('statamic.api.resources.collections', [
            'blog' => ['enabled' => true, 'allowed_filters' => ['collection']],
            'secret' => false,
        ]);

        $this->makeCollection('blog')->save();
        $this->makeCollection('secret')->save();
        $this->makeEntry('blog', 'one')->save();
        $this->makeEntry('secret', 'two')->save();

        $this
            ->get('/api/collections/blog/entries?filter[collection]=secret')
            ->assertJson([
                'message' => 'Forbidden filter: collection',
            ]);
    }

    #[Test]
    public function it_never_allows_filtering_collection_entries_by_collections()
    {
        Facades\Config::set('statamic.api.resources.collections', [
            'blog' => ['enabled' => true, 'allowed_filters' => ['collections']],
            'secret' => false,
        ]);

        $this->makeCollection('blog')->save();
        $this->makeCollection('secret')->save();
        $this->makeEntry('blog', 'one')->save();
        $this->makeEntry('secret', 'two')->save();

        $this
            ->get('/api/collections/blog/entries?filter[collections:in]=secret')
            ->assertJson([
                'message' => 'Forbidden filter: collections',
            ]);
    }

    #[Test]
    public function it_never_allows_filtering_term_entries_by_collection()
    {
        Facades\Config::set('statamic.api.resources.taxonomies', true);
        Facades\Config::set('statamic.api.resources.collections', [
            'blog' => ['enabled' => true, 'allowed_filters' => ['collection']],
            'secret' => false,
        ]);

        $this->makeTaxonomy('topics')->save();
        $this->makeTerm('topics', 'dance')->save();
        $this->makeCollection('blog')->taxonomies(['topics'])->save();
        $this->makeCollection('secret')->taxonomies(['topics'])->save();
        $this->makeEntry('blog', 'one')->data(['topics' => 'dance'])->save();
        $this->makeEntry('secret', 'two')->data(['topics' => 'dance'])->save();

        $this
            ->get('/api/taxonomies/topics/terms/dance/entries?filter[collection]=secret')
            ->assertJson([
                'message' => 'Forbidden filter: collection',
            ]);
    }

    #[Test]
    public function it_never_allows_filtering_terms_by_taxonomy()
    {
        Facades\Config::set('statamic.api.resources.taxonomies', [
            'tags' => ['enabled' => true, 'allowed_filters' => ['taxonomy:is']],
            'secret' => false,
        ]);

        $this->makeTaxonomy('tags')->save();
        $this->makeTaxonomy('secret')->save();
        $this->makeTerm('tags', 'one')->save();
        $this->makeTerm('secret', 'two')->save();

        $this
            ->get('/api/taxonomies/tags/terms?filter[taxonomy:is]=secret')
            ->assertJson([
                'message' => 'Forbidden filter: taxonomy:is',
            ]);
    }

    private function makeCollection($handle)
    {
        return Facades\Collection::make($handle);
    }

    private function makeEntry($collection, $slug)
    {
        return Facades\Entry::make()->collection($collection)->id($slug)->slug($slug);
    }

    private function makeTaxonomy($handle)
    {
        return Facades\Taxonomy::make($handle);
    }

    private function makeTerm($taxonomy, $slug, $data = [])
    {
        return Facades\Term::make()->taxonomy($taxonomy)->inDefaultLocale()->slug($slug)->data($data);
    }

    private function getDataIds($endpoint)
    {
        $response = $this
            ->get($endpoint)
            ->assertSuccessful()
            ->assertJson(['data' => []]);

        return collect($response->getData()->data)->pluck('id')->all();
    }

    private function assertEndpointDataCount($endpoint, $count)
    {
        $response = $this
            ->get($endpoint)
            ->assertSuccessful()
            ->assertJson(['data' => []]);

        $this->assertCount($count, $response->getData()->data);
    }

    private function assertEndpointSuccessful($endpoint)
    {
        $this
            ->get($endpoint)
            ->assertSuccessful()
            ->assertJson(['data' => []]);
    }

    private function assertEndpointNotFound($endpoint)
    {
        $this
            ->get($endpoint)
            ->assertNotFound()
            ->assertJson(['message' => 'Not found.']);
    }
}

class FakeTokenHandler
{
    public function handle(\Statamic\Contracts\Tokens\Token $token, \Illuminate\Http\Request $request, \Closure $next)
    {
        return $next($request);
    }
}

class TestScope extends Scope
{
    public function apply($query, $values)
    {
        $query->where('id', $values['operator'] == 'is' ? '=' : '!=', $values['value']);
    }
}
