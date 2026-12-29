<?php

namespace Tests\Fieldtypes;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Assets\Asset;
use Statamic\Contracts\Assets\QueryBuilder;
use Statamic\Data\AugmentedCollection;
use Statamic\Facades\AssetContainer;
use Statamic\Fields\Field;
use Statamic\Fieldtypes\Assets\Assets;
use Statamic\Fieldtypes\Assets\DimensionsRule;
use Statamic\Fieldtypes\Assets\ImageRule;
use Statamic\Fieldtypes\Assets\MaxRule;
use Statamic\Fieldtypes\Assets\MimesRule;
use Statamic\Fieldtypes\Assets\MimetypesRule;
use Statamic\Fieldtypes\Assets\MinRule;
use Tests\Fieldtypes\Concerns\TestsQueryableValueWithMaxItems;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class AssetsTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;
    use \Tests\FakesRoles;
    use TestsQueryableValueWithMaxItems;

    public function setUp(): void
    {
        parent::setUp();

        Storage::fake('test', ['url' => '/assets']);
        Storage::disk('test')->put('foo/one.txt', '');
        Storage::disk('test')->put('bar/two.txt', '');

        AssetContainer::make('test')->disk('test')->save();
    }

    #[Test]
    public function it_augments_to_a_query_builder()
    {
        $augmented = $this->fieldtype()->augment(['foo/one.txt', 'bar/two.txt', 'unknown.txt']);

        $this->assertInstanceOf(QueryBuilder::class, $augmented);
        $this->assertEveryItemIsInstanceOf(Asset::class, $augmented->get());
        $this->assertEquals(['foo/one.txt', 'bar/two.txt'], $augmented->get()->map->path()->all());
        $this->assertEquals(['one.txt', 'two.txt'], $augmented->get()->map->basename()->all());
    }

    #[Test]
    public function it_augments_to_a_query_builder_when_theres_no_value()
    {
        $augmented = $this->fieldtype()->augment(null);

        $this->assertInstanceOf(QueryBuilder::class, $augmented);
        $this->assertCount(0, $augmented->get());
    }

    #[Test]
    public function it_augments_to_a_single_asset_when_max_files_is_one()
    {
        $augmented = $this->fieldtype(['max_files' => 1])->augment(['foo/one.txt']);

        $this->assertInstanceOf(Asset::class, $augmented);
        $this->assertEquals('foo/one.txt', $augmented->path());
        $this->assertEquals('one.txt', $augmented->basename());
    }

    #[Test]
    public function it_shallow_augments_to_a_collection_of_assets()
    {
        AssetContainer::find('test')
            ->queryAssets()
            ->where('path', 'foo/one.txt')
            ->first()
            ->set('alt', 'Alt text for one')
            ->save();

        AssetContainer::find('test')
            ->queryAssets()
            ->where('path', 'bar/two.txt')
            ->first()
            ->set('alt', 'Alt text for two')
            ->save();

        $augmented = $this->fieldtype()->shallowAugment(['foo/one.txt', 'bar/two.txt', 'unknown.txt']);

        $this->assertInstanceOf(Collection::class, $augmented);
        $this->assertEveryItemIsInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertEquals([
            [
                'id' => 'test::foo/one.txt',
                'url' => '/assets/foo/one.txt',
                'permalink' => 'http://localhost/assets/foo/one.txt',
                'api_url' => 'http://localhost/api/assets/test/foo/one.txt',
                'alt' => 'Alt text for one',
            ],
            [
                'id' => 'test::bar/two.txt',
                'url' => '/assets/bar/two.txt',
                'permalink' => 'http://localhost/assets/bar/two.txt',
                'api_url' => 'http://localhost/api/assets/test/bar/two.txt',
                'alt' => 'Alt text for two',
            ],
        ], $augmented->toArray());
    }

    #[Test]
    public function it_shallow_augments_to_a_single_asset_when_max_files_is_one()
    {
        AssetContainer::find('test')
            ->queryAssets()
            ->where('path', 'foo/one.txt')
            ->first()
            ->set('alt', 'Alt text for one')
            ->save();

        $augmented = $this->fieldtype(['max_files' => 1])->shallowAugment(['foo/one.txt']);

        $this->assertInstanceOf(AugmentedCollection::class, $augmented);
        $this->assertEquals([
            'id' => 'test::foo/one.txt',
            'url' => '/assets/foo/one.txt',
            'permalink' => 'http://localhost/assets/foo/one.txt',
            'api_url' => 'http://localhost/api/assets/test/foo/one.txt',
            'alt' => 'Alt text for one',
        ], $augmented->toArray());
    }

    #[Test]
    public function it_pre_processes_for_index()
    {
        $preProcessed = $this->fieldtype()->preProcessIndex(['foo/one.txt', 'bar/two.txt']);

        $this->assertEquals(2, $preProcessed['total']);
        $this->assertEquals(['test::foo/one.txt', 'test::bar/two.txt'], $preProcessed['assets']->map(fn ($asset) => $asset['id'])->all());
    }

    #[Test]
    public function it_pre_processes_for_index_when_max_files_is_one()
    {
        $preProcessed = $this->fieldtype(['max_files' => 1])->preProcessIndex('foo/one.txt');

        $this->assertEquals(1, $preProcessed['total']);
        $this->assertEquals(['test::foo/one.txt'], $preProcessed['assets']->map(fn ($asset) => $asset['id'])->all());
    }

    /**
     * @see https://github.com/statamic/cms/issues/15469
     */
    #[Test]
    public function it_pre_processes_a_single_value_for_index_when_max_files_is_no_longer_one()
    {
        $preProcessed = $this->fieldtype()->preProcessIndex('foo/one.txt');

        $this->assertEquals(1, $preProcessed['total']);
        $this->assertEquals(['test::foo/one.txt'], $preProcessed['assets']->map(fn ($asset) => $asset['id'])->all());
    }

    #[Test]
    public function it_pre_processes_for_index_when_the_value_is_null()
    {
        $preProcessed = $this->fieldtype()->preProcessIndex(null);

        $this->assertEquals(0, $preProcessed['total']);
        $this->assertEquals([], $preProcessed['assets']->all());
    }

    #[Test]
    public function it_replaces_dimensions_rule()
    {
        config()->set('statamic.cp.route', '/');

        $replaced = $this->fieldtype(['validate' => ['dimensions:width=180,height=180']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(DimensionsRule::class, $replaced[0]);
        $this->assertEquals(__('statamic::validation.dimensions'), $replaced[0]->message());
    }

    #[Test]
    public function it_replaces_image_rule()
    {
        config()->set('statamic.cp.route', '/');

        $replaced = $this->fieldtype(['validate' => ['image']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(ImageRule::class, $replaced[0]);
        $this->assertEquals(__('statamic::validation.image'), $replaced[0]->message());
    }

    #[Test]
    public function it_replaces_mimes_rule()
    {
        config()->set('statamic.cp.route', '/');

        $replaced = $this->fieldtype(['validate' => ['mimes:jpg,png']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(MimesRule::class, $replaced[0]);
        $this->assertEquals(__('statamic::validation.mimes', ['values' => 'jpg, png, jpeg']), $replaced[0]->message());
    }

    #[Test]
    public function it_replaces_mimestypes_rule()
    {
        config()->set('statamic.cp.route', '/');

        $replaced = $this->fieldtype(['validate' => ['mimetypes:image/jpg,image/png']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(MimetypesRule::class, $replaced[0]);
        $this->assertEquals(__('statamic::validation.mimetypes', ['values' => 'image/jpg, image/png']), $replaced[0]->message());
    }

    #[Test]
    public function it_replaces_min_filesize_rule()
    {
        config()->set('statamic.cp.route', '/');

        $replaced = $this->fieldtype(['validate' => ['min_filesize:100']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(MinRule::class, $replaced[0]);
        $this->assertEquals(__('statamic::validation.min.file', ['min' => '100']), $replaced[0]->message());
    }

    #[Test]
    public function it_replaces_max_filesize_rule()
    {
        config()->set('statamic.cp.route', '/');

        $replaced = $this->fieldtype(['validate' => ['max_filesize:100']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(MaxRule::class, $replaced[0]);
        $this->assertEquals(__('statamic::validation.max.file', ['max' => '100']), $replaced[0]->message());
    }

    #[Test]
    public function it_keeps_rules_that_are_not_strings()
    {
        $closure = fn ($attribute, $value, $fail) => null;

        $replaced = $this->fieldtype(['validate' => ['required', $closure]])->fieldRules();

        $this->assertEquals(['required', $closure], $replaced);
    }

    #[Test]
    public function it_doesnt_replace_non_image_related_rule()
    {
        config()->set('statamic.cp.route', '/');

        $replaced = $this->fieldtype(['validate' => ['file']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertEquals('file', $replaced[0]);
    }

    /**
     * @see https://github.com/statamic/cms/issues/10925
     */
    #[Test]
    #[DataProvider('dynamicFolderRequiredRuleProvider')]
    public function it_only_requires_assets_once_the_dynamic_folder_can_exist($dynamic, $parent, $shouldBeRequired)
    {
        $fieldtype = $this->fieldtype(['dynamic' => $dynamic, 'validate' => ['required']]);

        $fieldtype->field()->setParent($parent());

        $this->assertEquals($shouldBeRequired, in_array('required', $fieldtype->fieldRules()));
    }

    public static function dynamicFolderRequiredRuleProvider()
    {
        return [
            'id folder, new entry' => ['id', fn () => \Statamic\Facades\Collection::make('blog'), false],
            'id folder, existing entry' => ['id', fn () => \Statamic\Facades\Entry::make()->id('123'), true],
            'slug folder, new entry' => ['slug', fn () => \Statamic\Facades\Collection::make('blog'), true],
            'id folder, new term' => ['id', fn () => \Statamic\Facades\Taxonomy::make('tags'), false],
            'id folder, existing term' => ['id', fn () => \Statamic\Facades\Term::make('foo')->taxonomy('tags'), true],
            'id folder, new user' => ['id', fn () => \Statamic\Facades\User::make(), false],
            'id folder, existing user' => ['id', fn () => \Statamic\Facades\User::make()->id('123'), true],
            'id folder, no parent' => ['id', fn () => null, true],
        ];
    }

    #[Test]
    public function what_it_preloads_about_a_container_is_worked_out_once_however_many_fields_use_it()
    {
        $this->setTestRoles(['test' => ['access cp', 'view test assets']]);
        $this->actingAs(tap(\Statamic\Facades\User::make()->assignRole('test'))->save());

        $checks = 0;
        \Illuminate\Support\Facades\Gate::after(function () use (&$checks) {
            $checks++;
        });

        $first = $this->fieldtype(['container' => 'test'])->preload();
        $checksForOne = $checks;
        $second = $this->fieldtype(['container' => 'test'])->preload();

        $this->assertGreaterThan(0, $checksForOne);
        $this->assertSame($checksForOne, $checks);
        $this->assertSame($first['container'], $second['container']);
        $this->assertTrue($first['container']['can_view']);
        $this->assertFalse($first['container']['can_delete']);
        $this->assertEquals($first['columns']->map->toArray()->all(), $second['columns']->map->toArray()->all());
    }

    #[Test]
    public function each_field_gets_columns_of_its_own()
    {
        $this->actingAs(tap(\Statamic\Facades\User::make()->makeSuper())->save());

        $first = $this->fieldtype(['container' => 'test'])->preload()['columns'];
        $first->first()->label('Changed');
        $second = $this->fieldtype(['container' => 'test'])->preload()['columns'];

        $this->assertNotSame($first->first(), $second->first());
        $this->assertSame('Alt Text', $second->first()->label());
    }

    #[Test]
    public function what_it_preloads_about_a_container_is_each_users_own()
    {
        $this->setTestRoles(['test' => ['access cp', 'view test assets']]);

        $this->actingAs(tap(\Statamic\Facades\User::make()->id('one')->assignRole('test'))->save());
        $this->assertFalse($this->fieldtype(['container' => 'test'])->preload()['container']['can_edit']);

        $this->actingAs(tap(\Statamic\Facades\User::make()->id('two')->makeSuper())->save());
        $this->assertTrue($this->fieldtype(['container' => 'test'])->preload()['container']['can_edit']);
    }

    public function fieldtype($config = [])
    {
        return (new Assets)->setField(new Field('test', array_merge([
            'type' => 'assets',
        ], $config)));
    }

    private function maxItemsConfigKey()
    {
        return 'max_files';
    }
}
