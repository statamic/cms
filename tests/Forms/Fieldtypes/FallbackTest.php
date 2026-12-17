<?php

namespace Tests\Forms\Fieldtypes;

use Illuminate\Support\Facades\View;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Fieldtypes\Assets\Assets;
use Statamic\Fieldtypes\Code;
use Statamic\Fieldtypes\Files;
use Statamic\Fieldtypes\Html;
use Statamic\Fieldtypes\Info;
use Statamic\Fieldtypes\Range;
use Statamic\Fieldtypes\Section;
use Statamic\Fieldtypes\Spacer;
use Statamic\Fieldtypes\Text;
use Statamic\Fieldtypes\Textarea;
use Statamic\Forms\Fields\FormField;
use Statamic\Forms\Fieldtypes\Fallback;
use Tests\TestCase;

class FallbackTest extends TestCase
{
    #[Test]
    public function it_resolves_view_using_wrapped_fieldtype_handle()
    {
        View::addNamespace('statamic', __DIR__.'/__fixtures__/views');

        $fallback = (new Fallback)->wrapping(new Text);

        $this->assertEquals('statamic::forms.antlers.fields.text', $fallback->view());
    }

    #[Test]
    public function it_falls_back_to_the_equivalent_form_fieldtype_view()
    {
        // The Textarea fieldtype is wrapped by the LongAnswer form fieldtype.
        // Since there's no textarea view, it falls back to long_answer.
        $fallback = (new Fallback)->wrapping(new Textarea);

        $this->assertEquals('statamic::forms.antlers.fields.long_answer', $fallback->view());
    }

    #[Test]
    public function it_uses_icon_from_the_wrapped_fieldtype()
    {
        $fallback = (new Fallback)->wrapping(new Code);

        $this->assertEquals('fieldtype-code', $fallback->icon());
    }

    #[Test]
    public function it_uses_the_equivalent_form_fieldtype_icon_when_one_exists()
    {
        $fallback = (new Fallback)->wrapping(new Textarea);

        $this->assertEquals('text-long', $fallback->icon());
    }

    #[Test]
    public function it_falls_back_to_the_upload_view_when_wrapping_assets()
    {
        $fallback = (new Fallback)->wrapping(new Assets);

        $this->assertEquals('statamic::forms.antlers.fields.upload', $fallback->view());
    }

    #[Test]
    public function it_falls_back_to_the_upload_view_when_wrapping_files()
    {
        $fallback = (new Fallback)->wrapping(new Files);

        $this->assertEquals('statamic::forms.antlers.fields.upload', $fallback->view());
    }

    #[Test]
    public function it_prefers_a_published_assets_view_over_the_upload_fallback()
    {
        View::addNamespace('statamic', __DIR__.'/__fixtures__/views');

        $fallback = (new Fallback)->wrapping(new Assets);

        $this->assertEquals('statamic::forms.antlers.fields.assets', $fallback->view());
    }

    #[Test]
    public function it_caches_config_fields_and_defaults_separately_for_each_wrapped_fieldtype()
    {
        $range = (new Fallback)->wrapping(new Range)->setField(new FormField('range', ['type' => 'range']));
        $code = (new Fallback)->wrapping(new Code)->setField(new FormField('code', ['type' => 'code']));

        $this->assertTrue($range->configFields()->has('max'));
        $this->assertEquals(100, $range->config('max'));

        $this->assertTrue($code->configFields()->has('mode'));
        $this->assertFalse($code->configFields()->has('max'));
        $this->assertEquals('htmlmixed', $code->config('mode'));
        $this->assertNull($code->config('max'));
    }

    #[Test]
    #[DataProvider('collectsValueProvider')]
    public function it_determines_whether_the_wrapped_fieldtype_collects_a_value($class, $collectsValue)
    {
        $fallback = (new Fallback)->wrapping(new $class);

        $this->assertSame($collectsValue, $fallback->collectsValue());
        $this->assertSame($collectsValue, $fallback->toArray()['collects_value']);
    }

    public static function collectsValueProvider()
    {
        return [
            'text' => [Text::class, true],
            'code' => [Code::class, true],
            'section' => [Section::class, false],
            'html' => [Html::class, false],
            'spacer' => [Spacer::class, false],
            'info' => [Info::class, false],
        ];
    }
}
