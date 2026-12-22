<?php

namespace Tests\Feature\Fieldtypes;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Assets\AssetContainer;
use Statamic\Assets\FileUploader;
use Statamic\Facades\User;
use Statamic\Fields\Field;
use Statamic\Fieldtypes\Assets\DimensionsRule;
use Statamic\Fieldtypes\Assets\ImageRule;
use Statamic\Fieldtypes\Assets\MaxRule;
use Statamic\Fieldtypes\Assets\MimesRule;
use Statamic\Fieldtypes\Assets\MimetypesRule;
use Statamic\Fieldtypes\Assets\MinRule;
use Statamic\Fieldtypes\Files;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;
use Tests\WindowsHelpers;

class FilesTest extends TestCase
{
    use PreventSavingStacheItemsToDisk, WindowsHelpers;

    public function setUp(): void
    {
        parent::setUp();

        config(['statamic.assets.image_manipulation.presets.upload' => [
            'w' => '15',
            'h' => '20',
            'fit' => 'crop',
        ]]);

        Storage::fake('with_preset');
        Storage::fake('without_preset');

        AssetContainer::make('without_preset')->disk('without_preset')->save();
        AssetContainer::make('with_preset')->disk('with_preset')->sourcePreset('upload')->save();
    }

    #[Test]
    #[DataProvider('uploadProvider')]
    public function it_uploads_a_file($container, $isImage, $expectedPath, $expectedWidth, $expectedHeight)
    {
        Str::createRandomStringsUsing(fn () => 'random');

        $glideDir = storage_path('statamic/glide/tmp');
        app('files')->deleteDirectory($glideDir);

        $file = $isImage
            ? UploadedFile::fake()->image('test.jpg', 50, 75)
            : UploadedFile::fake()->create('test.txt');

        Date::setTestNow(Date::createFromTimestamp(1671484636, config('app.timezone')));

        $disk = Storage::fake('local');

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->post('/cp/fieldtypes/files/upload', [
                'file' => $file,
                'container' => $container,
            ])
            ->assertOk()
            ->assertJson([
                'data' => [
                    'id' => $path = $expectedPath,
                ],
            ]);

        $disk->assertExists('statamic/file-uploads/'.$path);

        if ($expectedWidth) {
            [$width, $height] = getimagesize($disk->path('statamic/file-uploads/'.$path));
            $this->assertEquals($expectedWidth, $width);
            $this->assertEquals($expectedHeight, $height);
        }

        // When a container with a preset is used, and the file is an image, make sure it's cleaned up.
        if ($container === 'with_preset' && $isImage) {
            $this->assertDirectoryExists($glideDir);
            $this->assertEmpty(app('files')->allFiles($glideDir)); // no temp files
        }
    }

    #[Test]
    #[DataProvider('unnormalizedSvgExtensionProvider')]
    public function it_sanitizes_svgs_on_upload_regardless_of_how_the_extension_is_written($extension)
    {
        Str::createRandomStringsUsing(fn () => 'random');

        if (trim($extension) !== $extension) {
            $this->markTestSkippedInWindows('Windows does not allow filenames with trailing whitespace.');
        }

        Date::setTestNow(Date::createFromTimestamp(1671484636, config('app.timezone')));

        $disk = Storage::fake('local');

        $file = UploadedFile::fake()->createWithContent("test.{$extension}", '<?xml version="1.0" encoding="UTF-8" standalone="no"?><svg xmlns="http://www.w3.org/2000/svg" width="500" height="500"><script type="text/javascript">alert(`Bad stuff could go in here.`);</script></svg>');

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->post('/cp/fieldtypes/files/upload', ['file' => $file])
            ->assertOk()
            ->assertJson([
                'data' => [
                    'id' => $path = "random/1671484636/test.{$extension}",
                ],
            ]);

        $contents = $disk->get('statamic/file-uploads/'.$path);

        // Ensure the inline scripts were stripped out.
        $this->assertStringNotContainsString('<script', $contents);
        $this->assertStringNotContainsString('Bad stuff could go in here.', $contents);
        $this->assertStringNotContainsString('</script>', $contents);
    }

    public function tearDown(): void
    {
        Str::createRandomStringsNormally();

        parent::tearDown();
    }

    #[Test]
    public function it_stores_uploads_under_a_random_namespace_without_overwriting_existing_files()
    {
        Date::setTestNow(Date::createFromTimestamp(1671484636, config('app.timezone')));

        $disk = Storage::fake('local');
        $disk->put('statamic/file-uploads/first/1671484636/test.txt', 'existing');

        Str::createRandomStringsUsingSequence(['first', 'second']);

        $path = FileUploader::container()->upload(UploadedFile::fake()->createWithContent('test.txt', 'new'));

        $this->assertSame('second/1671484636/test.txt', $path);
        $this->assertSame('existing', $disk->get('statamic/file-uploads/first/1671484636/test.txt'));
        $this->assertSame('new', $disk->get('statamic/file-uploads/second/1671484636/test.txt'));
    }

    #[Test]
    public function it_does_not_allow_config_to_add_extensions_outside_the_allowlist()
    {
        $disk = Storage::fake('local');

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->postJson('/cp/fieldtypes/files/upload', [
                'file' => UploadedFile::fake()->createWithContent('probe.html', '<p>test</p>'),
                'config' => $this->encodeConfig(['type' => 'files', 'allowed_extensions' => ['html']]),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertEmpty($disk->allFiles());
    }

    #[Test]
    public function it_allows_config_to_narrow_the_allowlist()
    {
        Str::createRandomStringsUsing(fn () => 'random');

        Date::setTestNow(Date::createFromTimestamp(1671484636, config('app.timezone')));

        $disk = Storage::fake('local');
        $config = $this->encodeConfig(['type' => 'files', 'allowed_extensions' => ['PDF ']]);

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->postJson('/cp/fieldtypes/files/upload', [
                'file' => UploadedFile::fake()->image('test.jpg'),
                'config' => $config,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertEmpty($disk->allFiles());

        $this
            ->postJson('/cp/fieldtypes/files/upload', [
                'file' => UploadedFile::fake()->create('test.pdf'),
                'config' => $config,
            ])
            ->assertOk()
            ->assertJson(['data' => ['id' => 'random/1671484636/test.pdf']]);

        $disk->assertExists('statamic/file-uploads/random/1671484636/test.pdf');
    }

    #[Test]
    public function it_allows_config_to_use_additional_uploadable_extensions()
    {
        Str::createRandomStringsUsing(fn () => 'random');

        config(['statamic.assets.additional_uploadable_extensions' => ['xyz']]);

        Date::setTestNow(Date::createFromTimestamp(1671484636, config('app.timezone')));

        $disk = Storage::fake('local');

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->postJson('/cp/fieldtypes/files/upload', [
                'file' => UploadedFile::fake()->create('test.xyz'),
                'config' => $this->encodeConfig(['type' => 'files', 'allowed_extensions' => ['xyz']]),
            ])
            ->assertOk()
            ->assertJson(['data' => ['id' => 'random/1671484636/test.xyz']]);

        $disk->assertExists('statamic/file-uploads/random/1671484636/test.xyz');
    }

    #[Test]
    public function it_rejects_extensions_outside_the_allowlist_without_config()
    {
        $disk = Storage::fake('local');

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->postJson('/cp/fieldtypes/files/upload', [
                'file' => UploadedFile::fake()->createWithContent('probe.html', '<p>test</p>'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertEmpty($disk->allFiles());
    }

    #[Test]
    public function it_rejects_non_string_extensions_in_config()
    {
        $disk = Storage::fake('local');

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->postJson('/cp/fieldtypes/files/upload', [
                'file' => UploadedFile::fake()->create('test.pdf'),
                'config' => $this->encodeConfig(['type' => 'files', 'allowed_extensions' => [['pdf']]]),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('file');

        $this->assertEmpty($disk->allFiles());
    }

    private function encodeConfig(array $config): string
    {
        return base64_encode(json_encode($config));
    }

    public static function unnormalizedSvgExtensionProvider()
    {
        return [
            'uppercase' => ['SVG'],
            'mixed case' => ['Svg'],
            'trailing whitespace' => ['svg '],
            'uppercase with trailing whitespace' => ['SVG '],
        ];
    }

    public static function uploadProvider()
    {
        return [
            'no container' => [null, true, 'random/1671484636/test.jpg', 50, 75],
            'container with no preset' => ['without_preset', true, 'random/1671484636/test.jpg', 50, 75],
            'container with preset' => ['with_preset', true, 'random/1671484636/test.jpg', 15, 20],
            'non-image with container' => [null, false, 'random/1671484636/test.txt', null, null],
            'non-image with container with no preset' => ['without_preset', false, 'random/1671484636/test.txt', null, null],
            'non-image with container with preset' => ['with_preset', false, 'random/1671484636/test.txt', null, null],
        ];
    }

    #[Test]
    public function it_uploads_a_file_to_the_configured_disk_and_path()
    {
        config([
            'statamic.system.file_uploads_disk' => 'uploads',
            'statamic.system.file_uploads_path' => 'temp-uploads',
        ]);

        $localDisk = Storage::fake('local');
        $uploadsDisk = Storage::fake('uploads');

        $file = UploadedFile::fake()->create('test.txt');

        Date::setTestNow(Date::createFromTimestamp(1671484636, config('app.timezone')));
        Str::createRandomStringsUsing(fn () => 'random');

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->post('/cp/fieldtypes/files/upload', ['file' => $file])
            ->assertOk()
            ->assertJson([
                'data' => [
                    'id' => 'random/1671484636/test.txt',
                ],
            ]);

        $uploadsDisk->assertExists('temp-uploads/random/1671484636/test.txt');
        $localDisk->assertMissing('statamic/file-uploads/random/1671484636/test.txt');
    }

    #[Test]
    public function it_replaces_dimensions_rule()
    {
        $replaced = $this->fieldtype(['validate' => ['dimensions:width=180,height=180']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(DimensionsRule::class, $replaced[0]);
    }

    #[Test]
    public function it_replaces_image_rule()
    {
        $replaced = $this->fieldtype(['validate' => ['image']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(ImageRule::class, $replaced[0]);
    }

    #[Test]
    public function it_replaces_mimes_rule()
    {
        $replaced = $this->fieldtype(['validate' => ['mimes:jpg,png']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(MimesRule::class, $replaced[0]);
    }

    #[Test]
    public function it_replaces_mimetypes_rule()
    {
        $replaced = $this->fieldtype(['validate' => ['mimetypes:image/jpg,image/png']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(MimetypesRule::class, $replaced[0]);
    }

    #[Test]
    public function it_replaces_min_filesize_rule()
    {
        $replaced = $this->fieldtype(['validate' => ['min_filesize:100']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(MinRule::class, $replaced[0]);
    }

    #[Test]
    public function it_replaces_max_filesize_rule()
    {
        $replaced = $this->fieldtype(['validate' => ['max_filesize:100']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertInstanceOf(MaxRule::class, $replaced[0]);
    }

    #[Test]
    public function it_doesnt_replace_non_file_related_rule()
    {
        $replaced = $this->fieldtype(['validate' => ['required']])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertEquals('required', $replaced[0]);
    }

    #[Test]
    public function it_passes_through_closure_rules()
    {
        $closure = function ($attribute, $value, $fail) {
            // custom validation
        };

        $replaced = $this->fieldtype(['validate' => [$closure]])->fieldRules();

        $this->assertIsArray($replaced);
        $this->assertCount(1, $replaced);
        $this->assertSame($closure, $replaced[0]);
    }

    private function fieldtype($config = [])
    {
        return (new Files)->setField(new Field('test', array_merge([
            'type' => 'files',
        ], $config)));
    }
}
