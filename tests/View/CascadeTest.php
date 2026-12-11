<?php

namespace Tests\View;

use Facades\Tests\Factories\EntryFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Auth\User as UserContract;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Site;
use Statamic\Facades\URL;
use Statamic\Facades\User;
use Statamic\Fields\Value;
use Statamic\Sites\Site as SiteInstance;
use Statamic\Support\Arr;
use Statamic\View\Cascade;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class CascadeTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    private $cascade;
    private $siteConfig;

    public function setUp(): void
    {
        parent::setUp();
        $this->fakeSiteConfig();
    }

    public function tearDown(): void
    {
        URL::enforceTrailingSlashes(false);
        URL::clearUrlCache();

        parent::tearDown();
    }

    private function cascade()
    {
        if ($this->cascade) {
            return $this->cascade;
        }

        return $this->cascade = new Cascade(request(), new \Statamic\Sites\Site('en', $this->siteConfig['en']));
    }

    #[Test]
    public function it_gets_the_instance()
    {
        $this->assertEquals($this->cascade(), $this->cascade()->instance());
    }

    #[Test]
    public function it_sets_and_gets_the_entire_cascade()
    {
        $this->assertEquals([], $this->cascade()->toArray());

        $this->cascade()->data(['foo' => 'bar']);

        $this->assertEquals(['foo' => 'bar'], $this->cascade()->toArray());
    }

    #[Test]
    public function it_gets_values()
    {
        $this->cascade()->data(['foo' => 'bar']);

        $this->assertEquals('bar', $this->cascade()->get('foo'));
    }

    #[Test]
    public function it_sets_values()
    {
        $this->assertEquals([], $this->cascade()->toArray());

        $this->cascade()->set('foo', 'bar');

        $this->assertEquals(
            ['foo' => 'bar'],
            $this->cascade()->toArray()
        );
    }

    #[Test]
    public function it_hydrates_constants()
    {
        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals(app()->environment(), $cascade['environment']);
            $this->assertEquals('<?xml version="1.0" encoding="utf-8" ?>', $cascade['xml_header']);
            $this->assertEquals(csrf_token(), $cascade['csrf_token']);
            $this->assertEquals(csrf_field(), $cascade['csrf_field']);
            $this->assertEquals(Cascade::config(), $cascade['config']);

            // Response code is constant. It gets manually overridden on errors.
            $this->assertEquals(200, $cascade['response_code']);
        });
    }

    #[Test]
    public function it_only_hydrates_allowlisted_config_values()
    {
        config([
            'app.foo' => 'bar',
            'statamic.system.view_config_allowlist' => ['app.name'],
        ]);

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertTrue(Arr::has($cascade['config'], 'app.name'));
            $this->assertFalse(Arr::has($cascade['config'], 'app.foo'));
        });
    }

    #[Test]
    public function overriding_the_allowlist_changes_the_config_subset()
    {
        config(['statamic.system.view_config_allowlist' => ['app.name']]);

        $nameOnly = Cascade::config();

        config(['statamic.system.view_config_allowlist' => ['app.env']]);

        $envOnly = Cascade::config();

        $this->assertTrue(Arr::has($nameOnly, 'app.name'));
        $this->assertFalse(Arr::has($nameOnly, 'app.env'));
        $this->assertTrue(Arr::has($envOnly, 'app.env'));
        $this->assertFalse(Arr::has($envOnly, 'app.name'));
    }

    #[Test]
    public function default_allowlist_can_be_extended_with_default_spread_syntax()
    {
        config([
            'app.foo' => 'bar',
            'statamic.system.license_key' => 'test-license-key',
            'statamic.system.view_config_allowlist' => ['@default', 'app.foo'],
        ]);

        $config = Cascade::config();

        $this->assertTrue(Arr::has($config, 'app.name'));
        $this->assertTrue(Arr::has($config, 'app.foo'));
        $this->assertFalse(Arr::has($config, 'statamic.system.license_key'));
    }

    #[Test]
    public function it_hydrates_auth_when_logged_in()
    {
        $user = User::make();

        $this->actingAs($user)->get('/');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) use ($user) {
            $this->assertTrue($cascade['logged_in']);
            $this->assertFalse($cascade['logged_out']);
            $this->assertSame($user, $cascade['current_user']);
        });
    }

    #[Test]
    public function it_hydrates_auth_when_logged_out()
    {
        $this->get('/');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertFalse($cascade['logged_in']);
            $this->assertTrue($cascade['logged_out']);
            $this->assertNull($cascade['current_user']);
        });
    }

    #[Test]
    public function it_hydrates_current_user()
    {
        $this->actingAs(User::make())->get('/');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertInstanceOf(UserContract::class, $cascade['current_user']);
        });
    }

    #[Test]
    public function it_hydrates_dates()
    {
        Carbon::setTestNow($now = Carbon::create(2018, 2, 3, 19));

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) use ($now) {
            $this->assertEquals($now, $cascade['current_date']);
            $this->assertEquals($now, $cascade['now']);
            $this->assertEquals($now, $cascade['today']);
        });
    }

    #[Test]
    public function it_hydrates_request_variables()
    {
        $this->get('/test?test=test');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('http://test.com/test', $cascade['current_url']);
            $this->assertEquals('http://test.com/test?test=test', $cascade['current_full_url']);
            $this->assertEquals('/test', $cascade['current_uri']);
            $this->assertFalse($cascade['is_homepage']);
        });
    }

    #[Test]
    public function it_hydrates_request_is_homepage_when_request_is_homepage()
    {
        $this->get('http://test.com/');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertTrue($cascade['is_homepage']);
        });
    }

    #[Test]
    public function it_hydrates_request_is_homepage_when_request_is_homepage_with_relative_site_url()
    {
        Arr::set($this->siteConfig, 'sites.en.url', '/');

        $this->get('http://test.com/');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertTrue($cascade['is_homepage']);
        });
    }

    #[Test]
    public function it_hydrates_request_is_homepage_when_request_is_homepage_with_enforced_trailing_slashes()
    {
        URL::enforceTrailingSlashes();

        $this->get('http://test.com/');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertTrue($cascade['is_homepage']);
        });
    }

    #[Test]
    public function it_hydrates_request_is_homepage_when_request_is_not_homepage_with_enforced_trailing_slashes()
    {
        URL::enforceTrailingSlashes();

        $this->get('http://test.com/test/');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertFalse($cascade['is_homepage']);
        });
    }

    #[Test]
    public function it_hydrates_current_site_variables()
    {
        $cascade = $this->cascade()->withSite(Site::get('en'));

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('http://test.com', $cascade['homepage']);

            $site = $cascade['site'];
            $this->assertInstanceOf(SiteInstance::class, $site);
            $site = $site->augmentedArrayData();
            $this->assertEquals('en', $site['handle']);
            $this->assertEquals('English', $site['name']);
            $this->assertEquals('en_US', $site['locale']);
            $this->assertEquals('en', $site['short_locale']);
            $this->assertEquals('http://test.com', $site['url']);
        });
    }

    #[Test]
    public function it_hydrates_current_site_variables_for_subdomain()
    {
        $cascade = $this->cascade()->withSite(Site::get('fr'));

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('http://fr.test.com', $cascade['homepage']);

            $site = $cascade['site'];
            $this->assertInstanceOf(SiteInstance::class, $site);
            $site = $site->augmentedArrayData();
            $this->assertEquals('fr', $site['handle']);
            $this->assertEquals('French', $site['name']);
            $this->assertEquals('fr_FR', $site['locale']);
            $this->assertEquals('fr', $site['short_locale']);
            $this->assertEquals('http://fr.test.com', $site['url']);
        });
    }

    #[Test]
    public function it_hydrates_current_site_variables_for_subdirectory()
    {
        $cascade = $this->cascade()->withSite(Site::get('de'));

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('http://test.com/de', $cascade['homepage']);

            $site = $cascade['site'];
            $this->assertInstanceOf(SiteInstance::class, $site);
            $site = $site->augmentedArrayData();
            $this->assertEquals('de', $site['handle']);
            $this->assertEquals('German', $site['name']);
            $this->assertEquals('de_DE', $site['locale']);
            $this->assertEquals('de', $site['short_locale']);
            $this->assertEquals('http://test.com/de', $site['url']);
        });
    }

    #[Test]
    public function it_hydrates_sanitized_post_values()
    {
        $this->post('/', [
            'foo' => 'bar',
            'script' => '<script>',
            'tag' => '{{ foo }}',
        ]);

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $expectedPost = ['foo' => 'bar', 'script' => '&lt;script&gt;', 'tag' => '&lbrace;&lbrace; foo &rbrace;&rbrace;'];
            $this->assertEquals($expectedPost, $cascade['post']);
            $this->assertEquals([], $cascade['get']);
            $this->assertEquals($expectedPost, $cascade['get_post']);
        });
    }

    #[Test]
    public function it_hydrates_sanitized_get_values()
    {
        $this->get('/?foo=bar&script=<script>&tag={{ foo }}');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $expectedGet = ['foo' => 'bar', 'script' => '&lt;script&gt;', 'tag' => '&lbrace;&lbrace; foo &rbrace;&rbrace;'];
            $this->assertEquals($expectedGet, $cascade['get']);
            $this->assertEquals([], $cascade['post']);
            $this->assertEquals($expectedGet, $cascade['get_post']);
        });
    }

    #[Test]
    public function it_hydrates_sanitized_get_and_post_values()
    {
        $this->post('/?getfoo=bar&getscript=<script>&gettag={{ foo }}', [
            'postfoo' => 'bar',
            'postscript' => '<script>',
            'posttag' => '{{ foo }}',
        ]);

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $expectedGet = ['getfoo' => 'bar', 'getscript' => '&lt;script&gt;', 'gettag' => '&lbrace;&lbrace; foo &rbrace;&rbrace;'];
            $expectedPost = ['postfoo' => 'bar', 'postscript' => '&lt;script&gt;', 'posttag' => '&lbrace;&lbrace; foo &rbrace;&rbrace;'];
            $this->assertEquals($expectedGet, $cascade['get']);
            $this->assertEquals($expectedPost, $cascade['post']);
            $this->assertEquals(array_merge($expectedPost, $expectedGet), $cascade['get_post']);
        });
    }

    #[Test]
    public function it_hydrates_sanitized_old_values()
    {
        session()->put('_old_input', [
            'foo' => 'bar',
            'script' => '<script>',
            'tag' => '{{ foo }}',
        ]);

        $this->get('/');

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) {
            $expected = ['foo' => 'bar', 'script' => '&lt;script&gt;', 'tag' => '&lbrace;&lbrace; foo &rbrace;&rbrace;'];
            $this->assertEquals($expected, $cascade['old']);
        });
    }

    #[Test]
    public function it_hydrates_segments()
    {
        $this->get('/one/two/three/four/five');

        $cascade = $this->cascade()->withSite(Site::get('en'));

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('one', $cascade['segment_1']);
            $this->assertEquals('two', $cascade['segment_2']);
            $this->assertEquals('three', $cascade['segment_3']);
            $this->assertEquals('four', $cascade['segment_4']);
            $this->assertEquals('five', $cascade['segment_5']);
            $this->assertArrayNotHasKey('segment_6', $cascade);
            $this->assertEquals('five', $cascade['last_segment']);
        });
    }

    #[Test]
    public function it_hydrates_segments_in_subdirectory_site()
    {
        $this->get('/de/one/two/three/four/five');

        $cascade = $this->cascade()->withSite(Site::get('de'));

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('one', $cascade['segment_1']);
            $this->assertEquals('two', $cascade['segment_2']);
            $this->assertEquals('three', $cascade['segment_3']);
            $this->assertEquals('four', $cascade['segment_4']);
            $this->assertEquals('five', $cascade['segment_5']);
            $this->assertArrayNotHasKey('segment_6', $cascade);
            $this->assertEquals('five', $cascade['last_segment']);
        });
    }

    #[Test]
    public function it_hydrates_segments_on_the_home_page()
    {
        $this->get('/');

        $cascade = $this->cascade()->withSite(Site::get('en'));

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertArrayNotHasKey('segment_1', $cascade);
            $this->assertArrayNotHasKey('last_segment', $cascade);
        });
    }

    #[Test]
    public function it_hydrates_segments_on_the_home_page_in_subdirectory_site()
    {
        $this->get('de');

        $cascade = $this->cascade()->withSite(Site::get('de'));

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertArrayNotHasKey('segment_1', $cascade);
            $this->assertArrayNotHasKey('last_segment', $cascade);
        });
    }

    #[Test]
    public function last_segment_doesnt_contain_query_params()
    {
        $this->get('/foo?bar=baz');

        $cascade = $this->cascade()->withSite(Site::get('en'));

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('foo', $cascade['segment_1']);
            $this->assertEquals('foo', $cascade['last_segment']);
        });
    }

    #[Test]
    public function last_segment_doesnt_contain_query_params_in_subdirectory_site()
    {
        $this->get('/de/foo?bar=baz');

        $cascade = $this->cascade()->withSite(Site::get('de'));

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('foo', $cascade['segment_1']);
            $this->assertEquals('foo', $cascade['last_segment']);
        });
    }

    #[Test]
    public function it_hydrates_page_data()
    {
        $vars = ['foo' => 'bar', 'baz' => 'qux'];
        $page = EntryFactory::id('test')
            ->collection('example')
            ->data($vars)
            ->make();
        $cascade = $this->cascade()->withContent($page);

        $this->assertEquals($page, $cascade->content());

        tap($cascade->hydrate()->toArray(), function ($cascade) use ($page) {
            $this->assertArrayHasKey('page', $cascade);
            $this->assertEquals($page, $cascade['page']);

            // The 'page' values should also be at the top level.
            // They'll be Value classes so Antlers can lazily augment them.
            // Blade can prefer {{ $globalhandle->field }} over just {{ $field }}
            $this->assertEquals('bar', $cascade['foo']);
            $this->assertEquals('qux', $cascade['baz']);
            $this->assertInstanceOf(Value::class, $cascade['foo']);
            $this->assertInstanceOf(Value::class, $cascade['baz']);
        });
    }

    #[Test]
    public function it_hydrates_page_data_by_closure()
    {
        $vars = ['foo' => 'bar', 'baz' => 'qux'];
        $page = EntryFactory::id('test')
            ->collection('example')
            ->data($vars)
            ->make();
        $cascade = $this->cascade()->withContent(fn () => $page);

        $this->assertEquals($page, call_user_func($cascade->content()));

        tap($cascade->hydrate()->toArray(), function ($cascade) use ($page) {
            $this->assertArrayHasKey('page', $cascade);
            $this->assertEquals($page, $cascade['page']);

            // The 'page' values should also be at the top level.
            // They'll be Value classes so Antlers can lazily augment them.
            // Blade can prefer {{ $globalhandle->field }} over just {{ $field }}
            $this->assertEquals('bar', $cascade['foo']);
            $this->assertEquals('qux', $cascade['baz']);
            $this->assertInstanceOf(Value::class, $cascade['foo']);
            $this->assertInstanceOf(Value::class, $cascade['baz']);
        });
    }

    #[Test]
    public function it_hydrates_globals()
    {
        $globals = $this->createGlobal('global', ['foo' => 'bar', 'hello' => 'world']);
        $scopedGlobals = $this->createGlobal('scoped_globals', ['baz' => 'qux']);

        tap($this->cascade()->hydrate()->toArray(), function ($cascade) use ($globals, $scopedGlobals) {
            $this->assertArrayHasKey('global', $cascade);
            $this->assertEquals($globals, $cascade['global']);

            $this->assertArrayHasKey('scoped_globals', $cascade);
            $this->assertEquals($scopedGlobals, $cascade['scoped_globals']);

            // Everything inside the 'global' array should also be in the top level.
            // They'll be Value classes so Antlers can lazily augment them.
            // Blade can prefer {{ $globalhandle->field }} over just {{ $field }}
            $this->assertEquals('bar', $cascade['foo']);
            $this->assertEquals('world', $cascade['hello']);
            $this->assertInstanceOf(Value::class, $cascade['foo']);
            $this->assertInstanceOf(Value::class, $cascade['hello']);
        });
    }

    #[Test]
    public function the_cascade_can_be_manipulated_after_hydration()
    {
        $cascade = $this->cascade();

        $cascade->hydrated(function ($cascade) {
            $cascade->set('foo', 'bar');
            $cascade->set('xml_header', 'not the xml header');
        });

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('bar', $cascade['foo']);

            // a var that would normally be there to show the callbacks are run at the end
            $this->assertEquals('not the xml header', $cascade['xml_header']);
        });
    }

    #[Test]
    public function a_hydrated_once_callback_only_runs_on_the_next_hydration()
    {
        $cascade = $this->cascade();

        $cascade->hydratedOnce(function ($cascade) {
            $cascade->set('response_code', 404);
        });

        // The callback runs during this hydration...
        $this->assertEquals(404, $cascade->hydrate()->toArray()['response_code']);

        // ...but not on subsequent ones, so the value falls back to its default.
        $this->assertEquals(200, $cascade->hydrate()->toArray()['response_code']);
    }

    #[Test]
    public function hydrated_once_callbacks_do_not_accumulate_across_hydrations()
    {
        $cascade = $this->cascade();

        $runs = 0;
        $register = function () use ($cascade, &$runs) {
            $cascade->hydratedOnce(function () use (&$runs) {
                $runs++;
            });
        };

        // Simulate two error renders on the same long-lived process.
        $register();
        $cascade->hydrate();
        $register();
        $cascade->hydrate();

        // Two registrations, two runs — not three (which is what accumulation would cause).
        $this->assertEquals(2, $runs);
    }

    #[Test]
    public function persistent_hydrated_callbacks_still_run_every_hydration()
    {
        $cascade = $this->cascade();

        $runs = 0;
        $cascade->hydrated(function () use (&$runs) {
            $runs++;
        });

        $cascade->hydrate();
        $cascade->hydrate();

        $this->assertEquals(2, $runs);
    }

    #[Test]
    public function page_data_overrides_globals()
    {
        Event::fake(); // prevents taxonomy term tracker from kicking in.

        $page = EntryFactory::id('test')
            ->collection('example')
            ->data(['foo' => 'foo defined in page'])
            ->make();

        $this->createGlobal('global', ['foo' => 'foo defined in global']);

        $cascade = $this->cascade()->withContent($page);

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('foo defined in page', $cascade['foo']);
            $this->assertEquals('foo defined in page', $cascade['page']['foo']);
            $this->assertEquals('foo defined in global', $cascade['global']['foo']);
        });
    }

    #[Test]
    public function it_merges_view_model_data()
    {
        $page = EntryFactory::id('test')
            ->collection('example')
            ->data([
                'foo' => 'foo defined in page',
                'view_model' => 'Tests\View\FakeViewModel',
            ])
            ->make();

        $cascade = $this->cascade()->withContent($page);

        tap($cascade->hydrate()->toArray(), function ($cascade) {
            $this->assertEquals('foo defined in view model', $cascade['foo']);
            $this->assertEquals('foo defined in page', $cascade['page']['foo']);
        });
    }

    #[Test]
    public function it_resets_the_request_state_but_keeps_hydrated_callbacks()
    {
        $cascade = $this->cascade();

        $hydrated = 0;
        $hydratedOnce = 0;
        $cascade->hydrated(function () use (&$hydrated) {
            $hydrated++;
        });
        $cascade->hydratedOnce(function () use (&$hydratedOnce) {
            $hydratedOnce++;
        });

        $cascade->withContent('previous content')->set('foo', 'bar');
        $cascade->sections()->put('main', 'previous section');

        $request = Request::create('http://test.com/de/one/two?baz=qux');
        $site = Site::get('de');

        $this->assertSame($cascade, $cascade->reset($request, $site));

        $this->assertNull($cascade->content());
        $this->assertEquals([], $cascade->toArray());
        $this->assertCount(0, $cascade->sections());

        tap($cascade->hydrate()->toArray(), function ($data) use ($site) {
            $this->assertEquals('http://test.com/de/one/two', $data['current_url']);
            $this->assertEquals('/de/one/two', $data['current_uri']);
            $this->assertEquals(['baz' => 'qux'], $data['get']);
            $this->assertEquals('one', $data['segment_1']);
            $this->assertEquals('two', $data['segment_2']);
            $this->assertSame($site, $data['site']);
        });

        $this->assertEquals(1, $hydrated);
        $this->assertEquals(0, $hydratedOnce);
    }

    #[Test]
    public function the_shared_cascade_is_reset_when_octane_receives_a_request()
    {
        $this->get('/previous?foo=bar');

        $cascade = app(Cascade::class);

        $hydrated = 0;
        $cascade->hydrated(function () use (&$hydrated) {
            $hydrated++;
        });

        $cascade->withRequest(request())->hydrate();
        $cascade->withContent('previous content');
        $this->assertEquals('/previous', $cascade->get('current_uri'));
        $this->assertEquals(1, $hydrated);

        // Octane isn't a dependency, so its event is fired by name, as the listener is registered.
        $request = Request::create('http://test.com/next');
        Event::dispatch('Laravel\Octane\Events\RequestReceived', [(object) [
            'app' => app(),
            'sandbox' => app(),
            'request' => $request,
        ]]);

        $this->assertSame($cascade, app(Cascade::class));
        $this->assertNull($cascade->content());
        $this->assertEquals([], $cascade->toArray());

        tap($cascade->hydrate()->toArray(), function ($data) {
            $this->assertEquals('/next', $data['current_uri']);
            $this->assertEquals([], $data['get']);
        });

        $this->assertEquals(2, $hydrated);
    }

    private function fakeSiteConfig()
    {
        config(['app.url' => 'http://test.com']);
        url()->forceRootUrl(config('app.url'));
        $this->setSites($this->siteConfig = [
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => 'http://test.com/'],
            'fr' => ['name' => 'French', 'locale' => 'fr_FR', 'url' => 'http://fr.test.com/'],
            'de' => ['name' => 'German', 'locale' => 'de_DE', 'url' => 'http://test.com/de/'],
        ]);
    }

    private function createGlobal($handle, $data)
    {
        $global = GlobalSet::make()->handle($handle)->save();
        $global->in('en')->data($data)->save();

        return $global->in('en');
    }
}

class FakeViewModel extends \Statamic\View\ViewModel
{
    public function data(): array
    {
        return [
            'foo' => 'foo defined in view model',
        ];
    }
}
