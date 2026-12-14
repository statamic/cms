<?php

namespace Tests\Antlers\Runtime;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Fields\Field;
use Statamic\Fields\Value;
use Statamic\Fieldtypes\Text;
use Statamic\View\Antlers\Language\Runtime\GlobalRuntimeState;
use Tests\Antlers\ParserTestCase;

class GuardedVariablesTest extends ParserTestCase
{
    private $data = [
        'secret' => ['key' => 'SECRET', 'other' => 'visible'],
        'settings' => ['app' => ['key' => 'APP_KEY', 'name' => 'Statamic']],
        'list' => ['first', 'SECRET_ITEM'],
        'k' => 'key',
        'a' => 'app',
        'n' => 'name',
        'o' => 'other',
        'i' => 1,
        'z' => 0,
    ];

    public function tearDown(): void
    {
        GlobalRuntimeState::$bannedVarPaths = [];
        GlobalRuntimeState::$bannedContentVarPaths = [];
        GlobalRuntimeState::$throwErrorOnAccessViolation = false;
        GlobalRuntimeState::$isEvaluatingUserData = false;

        parent::tearDown();
    }

    #[Test]
    #[DataProvider('guardedProvider')]
    public function guarded_variables_cannot_be_accessed($guards, $template)
    {
        GlobalRuntimeState::$bannedVarPaths = $guards;

        $this->assertSame('', $this->renderString($template, $this->data));
    }

    #[Test]
    #[DataProvider('guardedProvider')]
    public function guarded_content_variables_cannot_be_accessed($guards, $template)
    {
        GlobalRuntimeState::$bannedContentVarPaths = $guards;

        $this->assertSame('', $this->renderString('{{ text_field }}', [
            ...$this->data,
            'text_field' => $this->makeAntlersTextValue($template),
        ]));
    }

    public static function guardedProvider()
    {
        return [
            'dot' => [['secret.key'], '{{ secret.key }}'],
            'colon' => [['secret.key'], '{{ secret:key }}'],
            'variable key' => [['secret.key'], '{{ secret[k] }}'],
            'string key' => [['secret.key'], "{{ secret['key'] }}"],
            'nested variable keys' => [['settings.app.key'], '{{ settings[a][k] }}'],
            'nested string keys' => [['settings.app.key'], "{{ settings['app']['key'] }}"],
            'path then variable key' => [['settings.app.key'], '{{ settings.app[k] }}'],
            'path then string key' => [['settings.app.key'], "{{ settings.app['key'] }}"],
            'numeric variable key' => [['list.1'], '{{ list[i] }}'],
            'numeric literal key' => [['list.1'], '{{ list[1] }}'],
            'wildcard with variable key' => [['secret.*'], '{{ secret[k] }}'],
            'wildcard with string key' => [['secret.*'], "{{ secret['key'] }}"],
            'middle wildcard with variable keys' => [['settings.*.key'], '{{ settings[a][k] }}'],
            'middle wildcard with mixed keys' => [['settings.*.key'], '{{ settings.app[k] }}'],
            'prefix wildcard' => [['*.key'], '{{ settings.app[k] }}'],
            'interpolated key' => [['secret.key'], '{{ secret.{k} }}'],
            'nested interpolated keys' => [['settings.app.key'], '{{ settings.{a}.{k} }}'],
            'path then interpolated key' => [['settings.app.key'], '{{ settings.app.{k} }}'],
            'interpolated key then path' => [['settings.app.key'], '{{ settings.{a}.key }}'],
            'numeric interpolated key' => [['list.1'], '{{ list.{i} }}'],
            'wildcard with interpolated key' => [['secret.*'], '{{ secret.{k} }}'],
            'middle wildcard with interpolated keys' => [['settings.*.key'], '{{ settings.{a}.{k} }}'],
        ];
    }

    #[Test]
    #[DataProvider('unguardedProvider')]
    public function unguarded_variables_can_be_accessed($guards, $template, $expected)
    {
        GlobalRuntimeState::$bannedVarPaths = $guards;

        $this->assertSame($expected, $this->renderString($template, $this->data));
    }

    #[Test]
    #[DataProvider('unguardedProvider')]
    public function unguarded_content_variables_can_be_accessed($guards, $template, $expected)
    {
        GlobalRuntimeState::$bannedContentVarPaths = $guards;

        $this->assertSame($expected, $this->renderString('{{ text_field }}', [
            ...$this->data,
            'text_field' => $this->makeAntlersTextValue($template),
        ]));
    }

    public static function unguardedProvider()
    {
        return [
            'sibling via variable key' => [['secret.key'], '{{ secret[o] }}', 'visible'],
            'sibling via string key' => [['secret.key'], "{{ secret['other'] }}", 'visible'],
            'nested sibling via variable keys' => [['settings.app.key'], '{{ settings[a][n] }}', 'Statamic'],
            'nested sibling via mixed keys' => [['settings.app.key'], '{{ settings.app[n] }}', 'Statamic'],
            'other index' => [['list.1'], '{{ list[0] }}', 'first'],
            'key used as variable' => [['secret.key'], '{{ k }}', 'key'],
            'sibling via interpolated key' => [['secret.key'], '{{ secret.{o} }}', 'visible'],
            'nested sibling via interpolated keys' => [['settings.app.key'], '{{ settings.{a}.{n} }}', 'Statamic'],
            'interpolated key then sibling path' => [['settings.app.key'], '{{ settings.{a}.name }}', 'Statamic'],
            'other interpolated index' => [['list.1'], '{{ list.{z} }}', 'first'],
        ];
    }

    #[Test]
    public function guarded_variables_accessed_through_brackets_are_blocked_in_conditions()
    {
        GlobalRuntimeState::$bannedVarPaths = ['secret.key'];

        $this->assertSame('no', $this->renderString('{{ if secret[k] }}yes{{ else }}no{{ /if }}', $this->data));
    }

    #[Test]
    public function guarded_variables_accessed_through_brackets_are_blocked_in_pairs()
    {
        GlobalRuntimeState::$bannedVarPaths = ['settings.app'];

        $this->assertSame('', $this->renderString('{{ settings[a] }}{{ key }}{{ /settings[a] }}', $this->data));
    }

    #[Test]
    public function content_guards_do_not_apply_to_templates()
    {
        GlobalRuntimeState::$bannedContentVarPaths = ['secret.key'];

        $this->assertSame('SECRET', $this->renderString('{{ secret[k] }}', $this->data));
    }

    private function makeAntlersTextValue(string $template): Value
    {
        $textFieldtype = new Text();
        $field = new Field('text_field', [
            'type' => 'text',
            'antlers' => true,
        ]);

        $textFieldtype->setField($field);

        return new Value($template, 'text_field', $textFieldtype);
    }
}
