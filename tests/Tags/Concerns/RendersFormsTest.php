<?php

namespace Tests\Tags\Concerns;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Antlers;
use Statamic\Forms\Fields\FormField;
use Statamic\Forms\RenderableField;
use Statamic\Support\Arr;
use Statamic\Tags\Concerns;
use Statamic\Tags\Tags;
use Tests\FakesViews;
use Tests\TestCase;

class RendersFormsTest extends TestCase
{
    use FakesViews;

    const MISSING = 'field is missing from request';

    private $tag;

    public function setUp(): void
    {
        parent::setUp();

        $this->tag = new FakeTagWithRendersForms;
    }

    #[Test]
    public function it_renders_form_open_tags()
    {
        $output = $this->tag->formOpen('http://localhost:8000/submit');

        $this->assertStringStartsWith('<form method="POST" action="http://localhost:8000/submit">', $output);
        $this->assertStringContainsString(csrf_field(), $output);
        $this->assertStringNotContainsString('<input type="hidden" name="_method"', $output);
    }

    #[Test]
    public function it_renders_form_open_tags_with_custom_method()
    {
        $output = $this->tag->formOpen('http://localhost:8000/submit', 'DELETE');

        $this->assertStringStartsWith('<form method="POST" action="http://localhost:8000/submit">', $output);
        $this->assertStringContainsString(csrf_field(), $output);
        $this->assertStringContainsString('<input type="hidden" name="_method" value="DELETE">', $output);
    }

    #[Test]
    public function it_renders_form_open_tags_with_custom_attributes()
    {
        $output = $this->tag
            ->setParameters([
                'class' => 'mb-2',
                'attr:id' => 'form',
                'method' => 'this should not render',
                'action' => 'this should not render',
            ])
            ->formOpen('http://localhost:8000/submit', 'DELETE');

        $this->assertStringStartsWith('<form method="POST" action="http://localhost:8000/submit" class="mb-2" id="form">', $output);
        $this->assertStringContainsString(csrf_field(), $output);
        $this->assertStringContainsString('<input type="hidden" name="_method" value="DELETE">', $output);
    }

    #[Test]
    public function it_renders_form_close_tag()
    {
        $this->assertEquals('</form>', $this->tag->formClose());
    }

    #[Test]
    public function renderable_fields_minify_space_between_field_html_elements_when_casting_to_string()
    {
        $html = <<<'HTML'
            <select>
                <option>One</option>
                <option>
                    Two
                </option>
            </select>
            <label>
                <input type="checkbox">
                Option <a href="/link">with link</a> text or <span class="tailwind">style</span> class
            </label>
            <label>
                <input type="radio">
                Intentionally<a href="/link">tight</a>link or<span class="tailwind">style</span>class
            </label>
            <textarea>
                Some <a href="/link">link</a> or <span class="tailwind">styled text
            </textarea>
            <textarea>
                <a href="/link">Start with</a> and end with a <a href="/link">link</a>
            </textarea>
HTML;

        $this->withFakeViews();
        $this->viewShouldReturnRaw('statamic::forms.fields.short_answer', $html);

        $expected = '<select><option>One</option><option>Two</option></select><label><input type="checkbox">Option <a href="/link">with link</a> text or <span class="tailwind">style</span> class</label><label><input type="radio">Intentionally<a href="/link">tight</a>link or<span class="tailwind">style</span>class</label><textarea>Some <a href="/link">link</a> or <span class="tailwind">styled text</textarea><textarea><a href="/link">Start with</a> and end with a <a href="/link">link</a></textarea>';

        $field = $this->createFormField('short_answer')['field'];

        $this->assertInstanceOf(RenderableField::class, $field);
        $this->assertEquals($expected, (string) $field);
    }

    #[Test]
    public function renderable_fields_keep_space_around_inline_formatting_elements()
    {
        $html = <<<'HTML'
            <p>
                Some <strong>strong</strong> and <em>emphasised</em> text with <code>code</code>, <b>bold</b> and <i>italic</i>.
            </p>
            <p>
                <abbr title="Abbreviation">Abbr</abbr> and <mark>marked</mark> or <s>struck</s> text.
            </p>
            <label>
                <input type="checkbox">
                <small>Small</small> print
            </label>
            <aside>
                <br>
                <button>Go</button>
            </aside>
HTML;

        $this->withFakeViews();
        $this->viewShouldReturnRaw('statamic::forms.fields.short_answer', $html);

        $expected = '<p>Some <strong>strong</strong> and <em>emphasised</em> text with <code>code</code>, <b>bold</b> and <i>italic</i>.</p><p><abbr title="Abbreviation">Abbr</abbr> and <mark>marked</mark> or <s>struck</s> text.</p><label><input type="checkbox"><small>Small</small> print</label><aside><br><button>Go</button></aside>';

        $field = $this->createFormField('short_answer')['field'];

        $this->assertEquals($expected, (string) $field);
    }

    #[Test]
    public function banner_markdown_keeps_space_around_inline_formatting()
    {
        $field = $this->createFormField('banner', config: ['content' => 'Some **bold** and _italic_ text'])['field'];

        $this->assertStringContainsString('<p>Some <strong>bold</strong> and <em>italic</em> text</p>', (string) $field);
    }

    #[Test]
    public function renderable_fields_receive_common_field_option_defaults()
    {
        $rendered = $this->createFormField('short_answer', old: self::MISSING);

        $this->assertSame('above', $rendered['instructions_position']);
        $this->assertSame('visible', $rendered['visibility']);
        $this->assertSame(100, $rendered['width']);
    }

    #[Test]
    public function common_field_option_defaults_can_be_overridden_by_the_field_config()
    {
        $rendered = $this->createFormField('short_answer', old: self::MISSING, config: [
            'instructions_position' => 'below',
            'width' => 50,
        ]);

        $this->assertSame('below', $rendered['instructions_position']);
        $this->assertSame(50, $rendered['width']);
    }

    private function createFormField($type, $value = null, $default = null, $old = null, $config = [])
    {
        $config = array_merge($config, ['type' => $type]);

        if ($default) {
            $config['default'] = $default;
        }

        $formField = new FormField('test', $config);
        $field = $formField->toField();
        $field->setHandle('test');
        $field->setFormField($formField);
        $field->setValue($value);

        if ($old !== self::MISSING) {
            session()->flashInput(['test' => $old]);
            $this->get('/'); // create a request so the session works.
        }

        return $this->tag->getRenderableField($field);
    }

    #[Test]
    #[DataProvider('renderTextProvider')]
    public function renders_text_fields($value, $default, $old, $expected)
    {
        $this->shortAnswerFieldtypeTest('short_answer', $value, $default, $old, $expected);
    }

    private function shortAnswerFieldtypeTest($fieldtype, $value, $default, $old, $expected)
    {
        $rendered = $this->createFormField($fieldtype, $value, $default, $old);

        $this->assertSame($expected, $rendered['value']);
        $this->assertStringContainsString('value="'.$rendered['value'].'"', $rendered['field']);
    }

    #[Test]
    #[DataProvider('renderTextProvider')]
    public function renders_fallback_fields_as_text_fields($value, $default, $old, $expected)
    {
        (new class extends \Statamic\Fields\Fieldtype
        {
            protected static $handle = 'testing';
        })::register();

        $this->shortAnswerFieldtypeTest('testing', $value, $default, $old, $expected);
    }

    #[Test]
    #[DataProvider('renderTextProvider')]
    public function renders_textarea_fields($value, $default, $old, $expected)
    {
        $rendered = $this->createFormField('long_answer', $value, $default, $old);

        $this->assertSame($expected, $rendered['value']);
        $this->assertStringContainsString('>'.$rendered['value'].'</textarea', $rendered['field']);
    }

    public static function renderTextProvider()
    {
        return [
            'no value, missing' => ['value' => null, 'default' => null, 'old' => self::MISSING, 'expected' => null],
            'no value, filled' => ['value' => null, 'default' => null, 'old' => 'old', 'expected' => 'old'],
            'no value, empty' => ['value' => null, 'default' => null, 'old' => null, 'expected' => null],

            'value, missing' => ['value' => 'existing', 'default' => null, 'old' => self::MISSING, 'expected' => 'existing'],
            'value, filled' => ['value' => 'existing', 'default' => null, 'old' => 'old', 'expected' => 'old'],
            'value, empty' => ['value' => 'existing', 'default' => null, 'old' => null, 'expected' => null],

            'no value, default, missing' => ['value' => null, 'default' => 'default', 'old' => self::MISSING, 'expected' => 'default'],
            'no value, default, filled' => ['value' => null, 'default' => 'default', 'old' => 'old', 'expected' => 'old'],
            'no value, default, empty' => ['value' => null, 'default' => 'default', 'old' => null, 'expected' => null],

            'value, default, missing' => ['value' => 'existing', 'default' => 'default', 'old' => self::MISSING, 'expected' => 'existing'],
            'value, default, filled' => ['value' => 'existing', 'default' => 'default', 'old' => 'old', 'expected' => 'old'],
            'value, default, empty' => ['value' => 'existing', 'default' => 'default', 'old' => null, 'expected' => null],
        ];
    }

    #[Test]
    #[DataProvider('renderToggleProvider')]
    public function renders_toggles($value, $default, $old, $expected)
    {
        $rendered = $this->createFormField('toggle', $value, $default, $old);

        $this->assertSame($expected, (bool) $rendered['value']);
        $this->assertStringContainsString('<input type="hidden" name="test" value="0">', $rendered['field']);

        if ($expected) {
            $this->assertStringContainsString('checked', $rendered['field']);
        } else {
            $this->assertStringNotContainsString('checked', $rendered['field']);
        }
    }

    public static function renderToggleProvider()
    {
        return [
            'no value, missing' => ['value' => null, 'default' => null, 'old' => self::MISSING, 'expected' => false],
            'no value, checked' => ['value' => null, 'default' => null, 'old' => '1', 'expected' => true],
            'no value, unchecked' => ['value' => null, 'default' => null, 'old' => '0', 'expected' => false],

            'value true, missing' => ['value' => true, 'default' => null, 'old' => self::MISSING, 'expected' => true],
            'value true, checked' => ['value' => true, 'default' => null, 'old' => '1', 'expected' => true],
            'value true, unchecked' => ['value' => true, 'default' => null, 'old' => '0', 'expected' => false],

            'value false, missing' => ['value' => false, 'default' => null, 'old' => self::MISSING, 'expected' => false],
            'value false, checked' => ['value' => false, 'default' => null, 'old' => '1', 'expected' => true],
            'value false, unchecked' => ['value' => false, 'default' => null, 'old' => '0', 'expected' => false],

            'no value, default true, missing' => ['value' => null, 'default' => true, 'old' => self::MISSING, 'expected' => true],
            'no value, default true, checked' => ['value' => null, 'default' => true, 'old' => '1', 'expected' => true],
            'no value, default true, unchecked' => ['value' => null, 'default' => true, 'old' => '0', 'expected' => false],

            'no value, default false, missing' => ['value' => null, 'default' => false, 'old' => self::MISSING, 'expected' => false],
            'no value, default false, checked' => ['value' => null, 'default' => false, 'old' => '1', 'expected' => true],
            'no value, default false, unchecked' => ['value' => null, 'default' => false, 'old' => '0', 'expected' => false],

            'value true, default true, missing' => ['value' => true, 'default' => true, 'old' => self::MISSING, 'expected' => true],
            'value true, default true, checked' => ['value' => true, 'default' => true, 'old' => '1', 'expected' => true],
            'value true, default true, unchecked' => ['value' => true, 'default' => true, 'old' => '0', 'expected' => false],

            'value true, default false, missing' => ['value' => true, 'default' => false, 'old' => self::MISSING, 'expected' => true],
            'value true, default false, checked' => ['value' => true, 'default' => false, 'old' => '1', 'expected' => true],
            'value true, default false, unchecked' => ['value' => true, 'default' => false, 'old' => '0', 'expected' => false],

            'value false, default true, missing' => ['value' => false, 'default' => true, 'old' => self::MISSING, 'expected' => false],
            'value false, default true, checked' => ['value' => false, 'default' => true, 'old' => '1', 'expected' => true],
            'value false, default true, unchecked' => ['value' => false, 'default' => true, 'old' => '0', 'expected' => false],
        ];
    }

    #[Test]
    #[DataProvider('renderSingleSelectProvider')]
    public function renders_single_select_fields($value, $default, $old, $expected)
    {
        $rendered = $this->createFormField('dropdown', $value, $default, $old, [
            'options' => $options = [
                'alfa' => 'Alfa',
                'bravo' => 'Bravo',
                'charlie' => 'Charlie',
            ],
        ]);

        $this->assertStringContainsString('name="test"', $rendered['field']);
        $this->assertStringNotContainsString('multiple', $rendered['field']);

        if ($expected) {
            $unexpected = array_keys(Arr::except($options, $expected));
            $this->assertStringContainsString('value="'.$expected.'" selected', $rendered['field']);
            foreach ($unexpected as $e) {
                $this->assertStringNotContainsString('value="'.$e.'" selected', $rendered['field']);
            }
        } else {
            $this->assertStringNotContainsString('selected', $rendered['field']);
        }
    }

    #[Test]
    #[DataProvider('renderSingleSelectProvider')]
    public function renders_radio_fields($value, $default, $old, $expected)
    {
        $rendered = $this->createFormField('multi_choice', $value, $default, $old, [
            'options' => $options = [
                'alfa' => 'Alfa',
                'bravo' => 'Bravo',
                'charlie' => 'Charlie',
            ],
        ]);

        if ($expected) {
            $unexpected = array_keys(Arr::except($options, $expected));
            $this->assertTrue(
                (bool) preg_match('/value="'.$expected.'"[^>]*checked/s', $rendered['field']),
                'The "'.$expected.'" radio button was not checked within '.$rendered['field'],
            );
            foreach ($unexpected as $e) {
                $this->assertFalse(
                    (bool) preg_match('/value="'.$e.'"[^>]*checked/s', $rendered['field']),
                    'The "'.$expected.'" radio button was checked within '.$rendered['field'],
                );
            }
        } else {
            $this->assertStringNotContainsString('checked', $rendered['field'], 'No radio button should be checked within '.$rendered['field']);
        }
    }

    public static function renderSingleSelectProvider()
    {
        return [
            'no value, no default, missing' => ['value' => null, 'default' => null, 'old' => self::MISSING, 'expected' => null],
            'no value, no default, selected' => ['value' => null, 'default' => null, 'old' => 'bravo', 'expected' => 'bravo'],

            'value, no default, missing' => ['value' => 'alfa', 'default' => null, 'old' => self::MISSING, 'expected' => 'alfa'],
            'value, no default, selected' => ['value' => 'alfa', 'default' => null, 'old' => 'bravo', 'expected' => 'bravo'],

            'no value, default, missing' => ['value' => null, 'default' => 'alfa', 'old' => self::MISSING, 'expected' => 'alfa'],
            'no value, default, selected' => ['value' => null, 'default' => 'alfa', 'old' => 'bravo', 'expected' => 'bravo'],

            'value, default, missing' => ['value' => 'alfa', 'default' => 'bravo', 'old' => self::MISSING, 'expected' => 'alfa'],
            'value, default, selected' => ['value' => 'alfa', 'default' => 'bravo', 'old' => 'charlie', 'expected' => 'charlie'],
        ];
    }

    #[Test]
    #[DataProvider('renderMultipleSelectProvider')]
    public function renders_multiple_select_fields($value, $default, $old, $expected)
    {
        $rendered = $this->createFormField('dropdown', $value, $default, $old, [
            'multiple' => true,
            'options' => $options = [
                'alfa' => 'Alfa',
                'bravo' => 'Bravo',
                'charlie' => 'Charlie',
                'delta' => 'Delta',
            ],
        ]);

        $this->assertStringContainsString('name="test[]"', $rendered['field']);
        $this->assertStringContainsString('multiple', $rendered['field']);

        if ($expected) {
            $unexpected = array_diff(array_keys($options), $expected);
            foreach ($expected as $e) {
                $this->assertStringContainsString('value="'.$e.'" selected', $rendered['field']);
            }
            foreach ($unexpected as $e) {
                $this->assertStringNotContainsString('value="'.$e.'" selected', $rendered['field']);
            }
        } else {
            $this->assertStringNotContainsString('selected', $rendered['field']);
        }
    }

    #[Test]
    #[DataProvider('renderMultipleSelectProvider')]
    public function renders_checkboxes_fields($value, $default, $old, $expected)
    {
        $rendered = $this->createFormField('checkboxes', $value, $default, $old, [
            'options' => $options = [
                'alfa' => 'Alfa',
                'bravo' => 'Bravo',
                'charlie' => 'Charlie',
                'delta' => 'Delta',
            ],
        ]);

        $this->assertStringContainsString('<input type="hidden" name="test[]">', $rendered['field']);

        if ($expected) {
            $unexpected = array_diff(array_keys($options), $expected);
            foreach ($expected as $e) {
                $this->assertTrue(
                    (bool) preg_match('/value="'.$e.'"\s+checked/', $rendered['field']),
                    'The "'.$e.'" box was not checked within '.$rendered['field'],
                );
            }
            foreach ($unexpected as $e) {
                $this->assertFalse(
                    (bool) preg_match('/value="'.$e.'"\s+checked/', $rendered['field']),
                    'The "'.$e.'" box was checked within '.$rendered['field'],
                );
            }
        } else {
            $this->assertStringNotContainsString('checked', $rendered['field'], 'No boxes should be checked within '.$rendered['field']);
        }
    }

    public static function renderMultipleSelectProvider()
    {
        return [
            'no value, no default, missing' => ['value' => null, 'default' => null, 'old' => self::MISSING, 'expected' => null],
            'no value, no default, selected' => ['value' => null, 'default' => null, 'old' => ['alfa'], 'expected' => ['alfa']],
            'no value, no default, selected multiple' => ['value' => null, 'default' => null, 'old' => ['alfa', 'bravo'], 'expected' => ['alfa', 'bravo']],
            'no value, no default, selected none' => ['value' => null, 'default' => null, 'old' => [], 'expected' => []],

            'value, no default, missing' => ['value' => ['alfa'], 'default' => null, 'old' => self::MISSING, 'expected' => ['alfa']],
            'value, no default, selected' => ['value' => ['alfa'], 'default' => null, 'old' => ['bravo'], 'expected' => ['bravo']],
            'value, no default, selected multiple' => ['value' => ['alfa'], 'default' => null, 'old' => ['bravo', 'charlie'], 'expected' => ['bravo', 'charlie']],
            'value, no default, selected none' => ['value' => ['alfa'], 'default' => null, 'old' => [], 'expected' => []],

            'no value, default, missing' => ['value' => null, 'default' => ['alfa'], 'old' => self::MISSING, 'expected' => ['alfa']],
            'no value, default, selected' => ['value' => null, 'default' => ['alfa'], 'old' => ['bravo'], 'expected' => ['bravo']],
            'no value, default, selected multiple' => ['value' => null, 'default' => ['alfa'], 'old' => ['bravo', 'charlie'], 'expected' => ['bravo', 'charlie']],
            'no value, default, selected none' => ['value' => null, 'default' => ['alfa'], 'old' => [], 'expected' => []],

            'value, default, missing' => ['value' => ['alfa'], 'default' => ['bravo'], 'old' => self::MISSING, 'expected' => ['alfa']],
            'value, default, selected' => ['value' => ['alfa'], 'default' => ['bravo'], 'old' => ['charlie'], 'expected' => ['charlie']],
            'value, default, selected multiple' => ['value' => ['alfa'], 'default' => ['bravo'], 'old' => ['charlie', 'delta'], 'expected' => ['charlie', 'delta']],
            'value, default, selected none' => ['value' => ['alfa'], 'default' => ['bravo'], 'old' => [], 'expected' => []],
        ];
    }
}

class FakeTagWithRendersForms extends Tags
{
    use Concerns\RendersForms;

    public function __construct()
    {
        $this
            ->setParser(Antlers::parser())
            ->setContext([])
            ->setParameters([]);
    }

    public function __call($method, $arguments)
    {
        return $this->{$method}(...$arguments);
    }
}
