<?php

namespace Tests\Facades;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Parse;
use Tests\TestCase;

class ParseTest extends TestCase
{
    #[Test]
    public function it_parses_front_matter()
    {
        $this->assertEquals([
            'data' => ['foo' => 'bar'],
            'content' => 'test',
        ], Parse::frontMatter("---\nfoo: bar\n---\ntest"));
    }

    #[Test]
    public function it_parses_front_matter_with_crlf()
    {
        $this->assertEquals([
            'data' => ['foo' => 'bar'],
            'content' => 'test',
        ], Parse::frontMatter("---\r\nfoo: bar\r\n---\r\ntest"));
    }

    #[Test]
    public function it_parses_front_matter_when_theres_no_fence()
    {
        $this->assertEquals([
            'data' => [],
            'content' => 'test',
        ], Parse::frontMatter('test'));
    }

    #[Test]
    #[DataProvider('configPlaceholdersDataProvider')]
    public function it_parses_config_placeholders_and_passes_through_non_strings($input, $expected)
    {
        config(['app.name' => 'Test']);

        $this->assertSame($expected, Parse::config($input));
    }

    public static function configPlaceholdersDataProvider(): array
    {
        return [
            'colon notation' => ['{{ config:app:name }}', 'Test'],
            'mixed notation' => ['{{ config:app.name }}', 'Test'],
            'dot notation' => ['{{ config.app.name }}', 'Test'],
            'whitespace' => ['{{  config:app:name  }}', 'Test'],
            'multiple placeholders' => [
                '[name:{{ config:app.name }}] [missing:{{ config:missing:key }}]',
                '[name:Test] [missing:]',
            ],
            'non-config antlers' => ['{{ config:app:name }} {{ foo }}', 'Test {{ foo }}'],
            'modifiers passthrough' => ['{{ config:app:name | upper }}', '{{ config:app:name | upper }}'],
            'modifiers passthrough 2' => ['{{ config:app:name|upper }}', '{{ config:app:name|upper }}'],
            'array passthrough' => [
                ['foo' => 'bar'],
                ['foo' => 'bar'],
            ],
            'true passthrough' => [true, true],
            'null passthrough' => [null, null],
        ];
    }

    #[Test]
    public function app_key_is_banned_from_config_parsing()
    {
        config([
            'app.key' => 'secret',
            'foo.bar' => 'baz',
        ]);

        $this->assertSame('', Parse::config('{{ config:app:key }}'));
        $this->assertSame('', Parse::config('{{ config.app.key }}'));
        $this->assertSame('', Parse::config('{{ config.app:key }}'));
        $this->assertSame('prefix  baz suffix', Parse::config('prefix {{ config:app:key }} {{ config:foo:bar }} suffix'));
    }

    #[Test]
    public function previous_app_keys_are_banned_from_config_parsing()
    {
        config(['app.previous_keys' => ['old-secret', 'older-secret']]);

        $this->assertSame('', Parse::config('{{ config:app:previous_keys:0 }}'));
        $this->assertSame('', Parse::config('{{ config.app.previous_keys.1 }}'));
        $this->assertSame('', Parse::config('{{ config:APP:PREVIOUS_KEYS:0 }}'));
        $this->assertSame('', Parse::config('{{ config:app:previous_keys }}'));
    }

    #[Test]
    public function it_parses_env_placeholders()
    {
        $_SERVER['STATAMIC_PARSE_TEST'] = 'bar';

        try {
            $this->assertSame('foo bar baz', Parse::env('foo {env:STATAMIC_PARSE_TEST} baz'));
            $this->assertSame('no placeholder', Parse::env('no placeholder'));
        } finally {
            unset($_SERVER['STATAMIC_PARSE_TEST']);
        }
    }

    #[Test]
    #[DataProvider('bannedEnvKeysDataProvider')]
    public function app_keys_are_banned_from_env_parsing($placeholder, $name)
    {
        $_SERVER[$name] = 'secret';

        try {
            $this->assertSame('prefix  suffix', Parse::env("prefix {$placeholder} suffix"));
        } finally {
            unset($_SERVER[$name]);
        }
    }

    public static function bannedEnvKeysDataProvider(): array
    {
        return [
            'app key' => ['{env:APP_KEY}', 'APP_KEY'],
            'app key lowercase' => ['{env:app_key}', 'app_key'],
            'app key mixed case' => ['{env:App_Key}', 'App_Key'],
            'app key leading whitespace' => ['{env: APP_KEY}', ' APP_KEY'],
            'app key trailing whitespace' => ['{env:APP_KEY }', 'APP_KEY '],
            'previous keys' => ['{env:APP_PREVIOUS_KEYS}', 'APP_PREVIOUS_KEYS'],
            'previous keys lowercase' => ['{env:app_previous_keys}', 'app_previous_keys'],
            'previous keys whitespace' => ['{env: App_Previous_Keys }', ' App_Previous_Keys '],
        ];
    }

    #[Test]
    #[DataProvider('bannedEnvKeysWithEqualsDataProvider')]
    public function app_keys_followed_by_an_equals_sign_are_banned_from_env_parsing($placeholder, $name)
    {
        $original = getenv($name);
        putenv("{$name}=secret");

        try {
            $this->assertSame('prefix  suffix', Parse::env("prefix {$placeholder} suffix"));
        } finally {
            putenv($original === false ? $name : "{$name}={$original}");
        }
    }

    public static function bannedEnvKeysWithEqualsDataProvider(): array
    {
        return [
            'app key' => ['{env:APP_KEY=}', 'APP_KEY'],
            'app key with value' => ['{env:APP_KEY=x}', 'APP_KEY'],
            'previous keys' => ['{env:APP_PREVIOUS_KEYS=}', 'APP_PREVIOUS_KEYS'],
        ];
    }
}
