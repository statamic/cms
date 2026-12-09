<?php

namespace Tests\Sites;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Query\QueryableValue;
use Statamic\Data\AugmentedCollection;
use Statamic\Facades\Antlers;
use Statamic\Query\ResolveValue;
use Statamic\Sites\Site;
use Tests\TestCase;

class SiteTest extends TestCase
{
    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        $app['config']->set('app.url', 'http://absolute-url-resolved-from-request.com');
    }

    #[Test]
    public function gets_handle()
    {
        $site = new Site('en', []);

        $this->assertEquals('en', $site->handle());
    }

    #[Test]
    public function gets_name()
    {
        $site = new Site('en', ['name' => 'English']);

        $this->assertEquals('English', $site->name());
    }

    #[Test]
    public function name_falls_back_to_handle()
    {
        $site = new Site('en', []);

        $this->assertEquals('en', $site->name());
    }

    #[Test]
    public function gets_locale()
    {
        $site = new Site('en', ['locale' => 'en_US']);

        $this->assertEquals('en_US', $site->locale());
    }

    #[Test]
    public function resolves_antlers_syntax_in_config_values()
    {
        $site = new Site('en', ['locale' => '{{ config:app.locale }}']);

        $this->assertNotEmpty($site->locale());
        $this->assertStringNotContainsString('{{', $site->locale());
    }

    #[Test]
    public function config_values_come_out_the_same_whether_or_not_antlers_is_needed_for_them()
    {
        config([
            'app.name' => 'A <?php echo 1; ?> & <b>B</b> é',
            'app.other' => 'has {{ config:app.locale }} in it',
            'app.at' => 'me@example.com',
            'app.n' => 5,
            'app.empty' => '',
            'app.locale' => 'en',
        ]);

        $resolved = (new Site('en', []))->resolveAntlers([
            'a' => '{{ config:app.name }}',
            'b' => '{{ config:app.other }}',
            'c' => '{{ config:app.at }}',
            'd' => 'x {{ config:app.n }} y',
            'e' => '{{ config:app.empty }}',
            'f' => '{{ config:app.missing }}',
            'g' => '  {{ config:app:n }}  ',
            'h' => "{{ config:app.n }}\n",
        ]);

        $this->assertSame([
            'a' => 'A &lt;?php echo 1; ?> & <b>B</b> é',
            'b' => 'has en in it',
            'c' => 'me@example.com',
            'd' => 'x 5 y',
            'e' => '',
            'f' => '',
            'g' => '  5  ',
            'h' => "5\n",
        ], $resolved);
    }

    #[Test]
    public function a_config_value_holding_a_component_tag_still_goes_through_antlers()
    {
        config(['app.name' => 'before <s:the_tag /> after']);

        $parser = \Mockery::mock(\Statamic\View\Antlers\Language\Runtime\RuntimeParser::class);
        $parser->shouldReceive('parse')->once()->withArgs(fn ($value) => $value === 'before <s:the_tag /> after')->andReturn('parsed');
        $this->app->instance(\Statamic\View\Antlers\Language\Runtime\RuntimeParser::class, $parser);

        $this->assertSame(['name' => 'parsed'], (new Site('en', []))->resolveAntlers(['name' => '{{ config:app.name }}']));
    }

    #[Test]
    public function a_value_that_is_only_config_is_resolved_without_antlers()
    {
        config(['app.name' => 'My Site', 'app.url' => 'https://example.com']);

        $this->app->bind(\Statamic\View\Antlers\Language\Runtime\RuntimeParser::class, function () {
            $this->fail('Antlers was asked to parse a value with nothing left in it to parse.');
        });

        $resolved = (new Site('en', []))->resolveAntlers([
            'name' => '{{ config:app.name }}',
            'url' => '{{ config:app.url }}/fr/',
        ]);

        $this->assertSame(['name' => 'My Site', 'url' => 'https://example.com/fr/'], $resolved);
    }

    #[Test]
    public function sanitizes_php_tags_in_config_values()
    {
        $site = new Site('en', ['name' => '<?php echo "hacked"; ?>']);

        $this->assertEquals('&lt;?php echo "hacked"; ?>', $site->name());
    }

    #[Test]
    public function gets_short_locale()
    {
        $this->assertEquals('en', (new Site('en', ['locale' => 'en']))->shortLocale());
        $this->assertEquals('en', (new Site('en', ['locale' => 'en_US']))->shortLocale());
        $this->assertEquals('en', (new Site('en', ['locale' => 'en-US']))->shortLocale());
    }

    #[Test]
    public function gets_lang()
    {
        $this->assertEquals('en', (new Site('en', ['locale' => 'en_US']))->lang());
        $this->assertEquals('en_US', (new Site('en', ['locale' => 'en_US', 'lang' => 'en_US']))->lang());

        $this->assertEquals('en', (new Site('en', ['locale' => 'en-US']))->lang());
        $this->assertEquals('en-US', (new Site('en', ['locale' => 'en-US', 'lang' => 'en-US']))->lang());
    }

    #[Test]
    public function gets_group()
    {
        $this->assertNull((new Site('en', []))->group());
        $this->assertNull((new Site('en', ['group' => '']))->group());
        $this->assertEquals('London', (new Site('en', ['group' => 'London']))->group());
    }

    #[Test]
    public function gets_group_handle()
    {
        $this->assertNull((new Site('en', []))->groupHandle());
        $this->assertNull((new Site('en', ['group_handle' => '']))->groupHandle());
        $this->assertEquals('london', (new Site('en', ['group_handle' => 'london']))->groupHandle());
    }

    #[Test]
    public function gets_is_default()
    {
        $withoutDefault = new Site('en', ['locale' => 'en_US']);
        $withDefault = new Site('en', ['locale' => 'en_US'], true);

        $this->assertFalse($withoutDefault->isDefault());
        $this->assertTrue($withDefault->isDefault());
    }

    #[Test]
    public function gets_url_when_given_a_trailing_slash()
    {
        $site = new Site('en', ['url' => 'http://test.com/']);

        $this->assertEquals('http://test.com', $site->url());
    }

    #[Test]
    public function gets_url_when_not_given_a_trailing_slash()
    {
        $site = new Site('en', ['url' => 'http://test.com']);

        $this->assertEquals('http://test.com', $site->url());
    }

    #[Test]
    public function gets_url_given_a_relative_url()
    {
        $site = new Site('en', ['url' => '/']);

        $this->assertEquals('/', $site->url());
    }

    #[Test]
    public function gets_url_given_a_relative_url_and_subdirectory()
    {
        $site = new Site('en', ['url' => '/sub']);

        $this->assertEquals('/sub', $site->url());
    }

    #[Test]
    public function gets_url_given_a_relative_url_and_subdirectory_with_trailing_slash()
    {
        $site = new Site('en', ['url' => '/sub/']);

        $this->assertEquals('/sub', $site->url());
    }

    #[Test]
    public function gets_absolute_url()
    {
        $this->assertEquals(
            'http://a-defined-absolute-url.com',
            (new Site('en', ['url' => 'http://a-defined-absolute-url.com/']))->absoluteUrl()
        );

        $this->assertEquals(
            'http://a-defined-absolute-url.com',
            (new Site('en', ['url' => 'http://a-defined-absolute-url.com']))->absoluteUrl()
        );

        $this->assertEquals(
            'http://absolute-url-resolved-from-request.com',
            (new Site('en', ['url' => '/']))->absoluteUrl()
        );

        $this->assertEquals(
            'http://absolute-url-resolved-from-request.com/fr',
            (new Site('en', ['url' => '/fr/']))->absoluteUrl()
        );

        $this->assertEquals(
            'http://absolute-url-resolved-from-request.com/fr',
            (new Site('en', ['url' => '/fr']))->absoluteUrl()
        );

        $this->get('/something');

        $this->assertEquals(
            'http://absolute-url-resolved-from-request.com',
            (new Site('en', ['url' => '/']))->absoluteUrl()
        );

        $this->assertEquals(
            'http://absolute-url-resolved-from-request.com/fr',
            (new Site('en', ['url' => '/fr/']))->absoluteUrl()
        );

        $this->assertEquals(
            'http://absolute-url-resolved-from-request.com/fr',
            (new Site('en', ['url' => '/fr']))->absoluteUrl()
        );
    }

    #[Test]
    public function gets_path()
    {
        tap(new Site('en', ['url' => 'http://test.com/']), function ($site) {
            $this->assertEquals('/', $site->relativePath('http://test.com'));
            $this->assertEquals('/', $site->relativePath('http://test.com/'));
            $this->assertEquals('/foo', $site->relativePath('http://test.com/foo'));
            $this->assertEquals('/foo', $site->relativePath('http://test.com/foo/'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://test.com/foo/bar'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://test.com/foo/bar/'));
        });

        tap(new Site('en', ['url' => 'http://test.com']), function ($site) {
            $this->assertEquals('/', $site->relativePath('http://test.com'));
            $this->assertEquals('/', $site->relativePath('http://test.com/'));
            $this->assertEquals('/foo', $site->relativePath('http://test.com/foo'));
            $this->assertEquals('/foo', $site->relativePath('http://test.com/foo/'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://test.com/foo/bar'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://test.com/foo/bar/'));
        });

        tap(new Site('fr', ['url' => 'http://test.com/fr/']), function ($site) {
            $this->assertEquals('/', $site->relativePath('http://test.com/fr'));
            $this->assertEquals('/', $site->relativePath('http://test.com/fr/'));
            $this->assertEquals('/foo', $site->relativePath('http://test.com/fr/foo'));
            $this->assertEquals('/foo', $site->relativePath('http://test.com/fr/foo/'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://test.com/fr/foo/bar'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://test.com/fr/foo/bar/'));
        });

        tap(new Site('fr', ['url' => 'http://test.com/fr']), function ($site) {
            $this->assertEquals('/', $site->relativePath('http://test.com/fr'));
            $this->assertEquals('/', $site->relativePath('http://test.com/fr/'));
            $this->assertEquals('/foo', $site->relativePath('http://test.com/fr/foo'));
            $this->assertEquals('/foo', $site->relativePath('http://test.com/fr/foo/'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://test.com/fr/foo/bar'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://test.com/fr/foo/bar/'));
        });

        tap(new Site('sub', ['url' => 'http://subdomain.test.com/']), function ($site) {
            $this->assertEquals('/', $site->relativePath('http://subdomain.test.com'));
            $this->assertEquals('/', $site->relativePath('http://subdomain.test.com/'));
            $this->assertEquals('/foo', $site->relativePath('http://subdomain.test.com/foo'));
            $this->assertEquals('/foo', $site->relativePath('http://subdomain.test.com/foo/'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://subdomain.test.com/foo/bar'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://subdomain.test.com/foo/bar/'));
        });

        tap(new Site('sub', ['url' => 'http://subdomain.test.com']), function ($site) {
            $this->assertEquals('/', $site->relativePath('http://subdomain.test.com'));
            $this->assertEquals('/', $site->relativePath('http://subdomain.test.com/'));
            $this->assertEquals('/foo', $site->relativePath('http://subdomain.test.com/foo'));
            $this->assertEquals('/foo', $site->relativePath('http://subdomain.test.com/foo/'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://subdomain.test.com/foo/bar'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://subdomain.test.com/foo/bar/'));
        });

        tap(new Site('en', ['url' => '/']), function ($site) {
            $this->assertEquals('/', $site->relativePath('http://absolute-url-resolved-from-request.com'));
            $this->assertEquals('/', $site->relativePath('http://absolute-url-resolved-from-request.com/'));
            $this->assertEquals('/foo', $site->relativePath('http://absolute-url-resolved-from-request.com/foo'));
            $this->assertEquals('/foo', $site->relativePath('http://absolute-url-resolved-from-request.com/foo/'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://absolute-url-resolved-from-request.com/foo/bar'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://absolute-url-resolved-from-request.com/foo/bar/'));
        });

        tap(new Site('fr', ['url' => '/fr/']), function ($site) {
            $this->assertEquals('/', $site->relativePath('http://absolute-url-resolved-from-request.com/fr'));
            $this->assertEquals('/', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/'));
            $this->assertEquals('/foo', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/foo'));
            $this->assertEquals('/foo', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/foo/'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/foo/bar'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/foo/bar/'));
        });

        tap(new Site('fr', ['url' => '/fr']), function ($site) {
            $this->assertEquals('/', $site->relativePath('http://absolute-url-resolved-from-request.com/fr'));
            $this->assertEquals('/', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/'));
            $this->assertEquals('/foo', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/foo'));
            $this->assertEquals('/foo', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/foo/'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/foo/bar'));
            $this->assertEquals('/foo/bar', $site->relativePath('http://absolute-url-resolved-from-request.com/fr/foo/bar/'));
        });
    }

    #[Test]
    public function it_augments_group_and_group_handle()
    {
        $site = new Site('en', [
            'name' => 'English',
            'url' => '/',
            'locale' => 'en_US',
            'group' => 'London',
            'group_handle' => 'london',
        ]);

        $values = $site->augmented()->all()->map->value()->all();

        $this->assertEquals('London', $values['group']);
        $this->assertEquals('london', $values['group_handle']);
    }

    #[Test]
    public function it_is_augmentable()
    {
        $site = new Site('test', [
            'name' => 'Test',
            'url' => '/sub',
            'locale' => 'en_US',
        ]);

        $values = $site->augmented()->all();
        $this->assertInstanceOf(AugmentedCollection::class, $values);
        $this->assertEquals([
            'handle' => 'test',
            'name' => 'Test',
            'lang' => 'en',
            'locale' => 'en_US',
            'short_locale' => 'en',
            'url' => '/sub',
            'permalink' => 'http://absolute-url-resolved-from-request.com/sub',
            'direction' => 'ltr',
            'group' => null,
            'group_handle' => null,
            'attributes' => [],
        ], $values->map->value()->all());

        $this->assertEquals(
            'test Test en_US en /sub http://absolute-url-resolved-from-request.com/sub',
            (string) Antlers::parse('{{ site }}{{ handle }} {{ name }} {{ locale }} {{ short_locale }} {{ url }} {{ permalink }}{{ /site }}', ['site' => $site])
        );
        $this->assertEquals(
            'test Test en_US en /sub http://absolute-url-resolved-from-request.com/sub',
            (string) Antlers::parse('{{ site:handle }} {{ site:name }} {{ site:locale }} {{ site:short_locale }} {{ site:url }} {{ site:permalink }}', ['site' => $site])
        );
    }

    #[Test]
    public function it_gets_evaluated_augmented_value_using_magic_property()
    {
        $site = new Site('test', [
            'name' => 'Test',
            'url' => '/sub',
            'locale' => 'en_US',
        ]);

        $site
            ->toAugmentedCollection()
            ->each(fn ($value, $key) => $this->assertEquals($value->value(), $site->{$key}));
    }

    #[Test]
    public function it_casts_the_handle_to_a_string()
    {
        $site = new Site('test', []);

        $this->assertSame('test', (string) $site);
        $this->assertEquals('test', Antlers::parse('{{ site }}', ['site' => $site], true));
    }

    #[Test]
    public function it_gets_direction()
    {
        $this->assertEquals('ltr', (new Site('irrelevant', ['locale' => 'en']))->direction());
        $this->assertEquals('ltr', (new Site('irrelevant', ['locale' => 'en_US']))->direction());
        $this->assertEquals('ltr', (new Site('irrelevant', ['locale' => 'en_IRRELEVANT']))->direction());

        $this->assertEquals('rtl', (new Site('irrelevant', ['locale' => 'ar']))->direction());
        $this->assertEquals('rtl', (new Site('irrelevant', ['locale' => 'ar_SA']))->direction());
        $this->assertEquals('rtl', (new Site('irrelevant', ['locale' => 'ar_IRRELEVANT']))->direction());
    }

    #[Test]
    public function it_gets_direction_from_custom_lang()
    {
        $site = new Site('reverse_elvish', ['locale' => 'en_US', 'lang' => 'ar']); // ar should be rtl lang

        $this->assertEquals('rtl', $site->direction());
    }

    #[Test]
    public function it_gets_attributes()
    {
        $this->assertEquals([], (new Site('test', []))->attributes());

        $site = new Site('test', ['attributes' => [
            'alfa' => 'bravo',
            'charlie' => [
                'delta' => 'echo',
            ],
        ]]);

        $this->assertEquals([
            'alfa' => 'bravo',
            'charlie' => [
                'delta' => 'echo',
            ],
        ], $site->attributes());

        $this->assertEquals('bravo', $site->attribute('alfa'));
        $this->assertEquals(['delta' => 'echo'], $site->attribute('charlie'));
        $this->assertEquals('echo', $site->attribute('charlie.delta'));
        $this->assertNull($site->attribute('unknown'));
        $this->assertNull($site->attribute('charlie.unknown'));
    }

    #[Test]
    public function it_resolves_to_its_handle_when_queried()
    {
        $site = new Site('en', []);

        $this->assertInstanceOf(QueryableValue::class, $site);
        $this->assertSame('en', $site->toQueryableValue());
        $this->assertSame('en', (new ResolveValue)(['site' => $site], 'site'));
    }
}
