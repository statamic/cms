<?php

namespace Tests\Listeners;

use Illuminate\Events\CallQueuedListener;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\LazyCollection;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Assets\AssetFolder;
use Statamic\Events\AssetReferencesUpdated;
use Statamic\Events\AssetSaved;
use Statamic\Events\EntrySaving;
use Statamic\Facades;
use Statamic\Jobs\UpdateBatchedAssetReferences;
use Statamic\Listeners\UpdateAssetReferences;
use Statamic\Support\Arr;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class UpdateAssetReferencesTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    private $container;
    private $assetHoff;
    private $assetNorris;

    public function setUp(): void
    {
        parent::setUp();

        config(['cache.default' => 'file']); // Doesn't work when they're arrays since the object is stored in memory.
        Cache::clear();

        config(['filesystems.disks.test' => [
            'driver' => 'local',
            'root' => __DIR__.'/tmp',
        ]]);

        $this->setSites([
            'en' => ['name' => 'English', 'locale' => 'en_US', 'url' => 'http://test.com/'],
            'fr' => ['name' => 'French', 'locale' => 'fr_FR', 'url' => 'http://fr.test.com/'],
        ]);

        $this->container = tap(Facades\AssetContainer::make()->handle('test_container')->disk('test'))->save();
        $this->assetHoff = tap(Facades\Asset::make()->container('test_container')->path('hoff.jpg'))->save();
        $this->assetNorris = tap(Facades\Asset::make()->container('test_container')->path('norris.jpg'))->save();

        Storage::fake('test');
    }

    public function tearDown(): void
    {
        app('files')->deleteDirectory(__DIR__.'/tmp');

        parent::tearDown();
    }

    protected function disableUpdateReferences($app)
    {
        $app['config']->set('statamic.system.update_references', false);
    }

    #[Test]
    public function it_updates_references_when_saving_a_new_path_to_an_asset()
    {
        $entry = $this->createEntryWithHoffHeroImage();

        $this->assertEquals('hoff.jpg', $entry->get('hero'));

        $this->assetHoff->path('destination/hoff.jpg')->save();

        $this->assertEquals('destination/hoff.jpg', $entry->fresh()->get('hero'));
    }

    #[Test]
    public function it_updates_references_when_moving_an_asset()
    {
        $entry = $this->createEntryWithHoffHeroImage();

        $this->assertEquals('hoff.jpg', $entry->get('hero'));

        $this->assetHoff->move('destination');

        $this->assertEquals('destination/hoff.jpg', $entry->fresh()->get('hero'));
    }

    #[Test]
    public function it_updates_references_when_moving_an_asset_with_new_filename()
    {
        $entry = $this->createEntryWithHoffHeroImage();

        $this->assertEquals('hoff.jpg', $entry->get('hero'));

        $this->assetHoff->move('destination', 'new-hoff');

        $this->assertEquals('destination/new-hoff.jpg', $entry->fresh()->get('hero'));
    }

    #[Test]
    public function it_updates_references_when_renaming_an_asset()
    {
        $entry = $this->createEntryWithHoffHeroImage();

        $this->assertEquals('hoff.jpg', $entry->get('hero'));

        $this->assetHoff->rename('new-hoff');

        $this->assertEquals('new-hoff.jpg', $entry->fresh()->get('hero'));
    }

    #[Test]
    public function it_updates_references_when_renaming_an_asset_with_unique_filename_handling()
    {
        $entry = $this->createEntryWithHoffHeroImage();

        $this->container->disk()->filesystem()->put($this->assetNorris->path(), '');

        $this->assertEquals('hoff.jpg', $entry->get('hero'));

        $this->assetHoff->rename('norris', true);

        $this->assertEquals('norris-1.jpg', $entry->fresh()->get('hero'));
    }

    #[Test]
    public function it_updates_references_when_replacing_an_asset()
    {
        $entry = $this->createEntryWithHoffHeroImage();

        $this->assertEquals('hoff.jpg', $entry->get('hero'));

        $this->assetNorris->replace($this->assetHoff);

        $this->assertEquals('norris.jpg', $entry->fresh()->get('hero'));
    }

    #[Test]
    public function it_updates_references_when_deleting_an_asset()
    {
        $entry = $this->createEntryWithHoffHeroImage();

        $this->assertEquals('hoff.jpg', $entry->get('hero'));

        $this->assetHoff->delete();

        $this->assertFalse($entry->fresh()->has('hero'));
    }

    #[Test]
    public function it_updates_references_when_moving_an_asset_folder()
    {
        $entry = $this->createEntryWithHoffHeroImage('folder/hoff.jpg');

        $folder = (new AssetFolder)
            ->container($this->container)
            ->path('folder');

        $this->assertEquals('folder/hoff.jpg', $entry->get('hero'));

        $folder->move('destination');

        $this->assertEquals('destination/folder/hoff.jpg', $entry->fresh()->get('hero'));
    }

    #[Test]
    public function it_updates_references_when_renaming_an_asset_folder()
    {
        $entry = $this->createEntryWithHoffHeroImage('folder/hoff.jpg');

        $folder = (new AssetFolder)
            ->container($this->container)
            ->path('folder');

        $this->assertEquals('folder/hoff.jpg', $entry->get('hero'));

        $folder->rename('folder-new');

        $this->assertEquals('folder-new/hoff.jpg', $entry->fresh()->get('hero'));
    }

    #[Test]
    public function it_updates_references_for_every_asset_in_a_moved_folder_in_a_single_pass()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                ['handle' => 'hero', 'field' => ['type' => 'assets', 'container' => 'test_container', 'max_files' => 1]],
                ['handle' => 'gallery', 'field' => ['type' => 'assets', 'container' => 'test_container']],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'hero' => 'folder/hoff.jpg',
            'gallery' => ['folder/norris.jpg', 'folder/sub/hoff.jpg', 'elsewhere/hoff.jpg'],
        ]))->save();

        foreach (['folder/hoff.jpg', 'folder/norris.jpg', 'folder/sub/hoff.jpg'] as $path) {
            Storage::disk('test')->put($path, '');
            Facades\Asset::make()->container('test_container')->path($path)->save();
        }

        $scans = 0;

        UpdateAssetReferences::hook('additional', function () use (&$scans) {
            $scans++;

            return LazyCollection::make();
        });

        Event::fake([AssetReferencesUpdated::class]);

        $this->container->assetFolder('folder')->rename('renamed');

        $this->assertEquals(1, $scans);
        $this->assertEquals('renamed/hoff.jpg', $entry->fresh()->get('hero'));
        $this->assertEquals(['renamed/norris.jpg', 'renamed/sub/hoff.jpg', 'elsewhere/hoff.jpg'], $entry->fresh()->get('gallery'));

        Event::assertDispatchedTimes(AssetReferencesUpdated::class, 3);
        foreach (['renamed/hoff.jpg', 'renamed/norris.jpg', 'renamed/sub/hoff.jpg'] as $path) {
            Event::assertDispatched(AssetReferencesUpdated::class, fn ($event) => $event->asset->path() === $path);
        }
    }

    #[Test]
    public function it_still_updates_references_when_moving_a_single_asset_after_moving_a_folder()
    {
        $this->container->assetFolder('folder')->rename('renamed');

        $entry = $this->createEntryWithHoffHeroImage();

        $this->assetHoff->move('destination');

        $this->assertEquals('destination/hoff.jpg', $entry->fresh()->get('hero'));
    }

    #[Test]
    public function it_removes_references_for_every_asset_in_a_deleted_folder_in_a_single_pass()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                ['handle' => 'hero', 'field' => ['type' => 'assets', 'container' => 'test_container', 'max_files' => 1]],
                ['handle' => 'gallery', 'field' => ['type' => 'assets', 'container' => 'test_container']],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'hero' => 'folder/hoff.jpg',
            'gallery' => ['folder/norris.jpg', 'folder/sub/hoff.jpg', 'elsewhere/hoff.jpg'],
        ]))->save();

        foreach (['folder/hoff.jpg', 'folder/norris.jpg', 'folder/sub/hoff.jpg'] as $path) {
            Storage::disk('test')->put($path, '');
            Facades\Asset::make()->container('test_container')->path($path)->save();
        }

        $scans = 0;

        UpdateAssetReferences::hook('additional', function () use (&$scans) {
            $scans++;

            return LazyCollection::make();
        });

        Event::fake([AssetReferencesUpdated::class]);

        $this->container->assetFolder('folder')->delete();

        $this->assertEquals(1, $scans);
        $this->assertFalse($entry->fresh()->has('hero'));
        $this->assertEquals(['elsewhere/hoff.jpg'], $entry->fresh()->get('gallery'));

        Event::assertDispatchedTimes(AssetReferencesUpdated::class, 3);
        foreach (['folder/hoff.jpg', 'folder/norris.jpg', 'folder/sub/hoff.jpg'] as $path) {
            Event::assertDispatched(AssetReferencesUpdated::class, fn ($event) => $event->asset->path() === $path);
        }
    }

    #[Test]
    public function it_still_updates_references_when_deleting_a_single_asset_after_deleting_a_folder()
    {
        $this->container->assetFolder('folder')->delete();

        $entry = $this->createEntryWithHoffHeroImage();

        $this->assetHoff->delete();

        $this->assertFalse($entry->fresh()->has('hero'));
    }

    #[Test]
    public function it_updates_references_for_assets_moved_by_the_bulk_move_action_in_a_single_pass()
    {
        $entry = $this->createEntryWithGallery(['hoff.jpg', 'norris.jpg']);
        $scans = $this->countScans();

        (new \Statamic\Actions\MoveAsset)->run(collect([$this->assetHoff, $this->assetNorris]), ['folder' => 'destination']);

        $this->assertEquals(1, $scans());
        $this->assertEquals(['destination/hoff.jpg', 'destination/norris.jpg'], $entry->fresh()->get('gallery'));
    }

    #[Test]
    public function it_removes_references_for_assets_deleted_by_the_bulk_delete_action_in_a_single_pass()
    {
        $entry = $this->createEntryWithGallery(['hoff.jpg', 'norris.jpg', 'other.jpg']);
        $scans = $this->countScans();

        (new \Statamic\Actions\Delete)->run(collect([$this->assetHoff, $this->assetNorris]), []);

        $this->assertEquals(1, $scans());
        $this->assertEquals(['other.jpg'], $entry->fresh()->get('gallery'));
    }

    #[Test]
    public function it_updates_references_for_folders_moved_by_the_bulk_move_folder_action_in_a_single_pass()
    {
        $entry = $this->createEntryWithGallery(['one/hoff.jpg', 'two/norris.jpg']);

        foreach (['one/hoff.jpg', 'two/norris.jpg'] as $path) {
            Storage::disk('test')->put($path, '');
            Facades\Asset::make()->container('test_container')->path($path)->save();
        }

        $scans = $this->countScans();

        (new \Statamic\Actions\MoveAssetFolder)->run(collect([
            $this->container->assetFolder('one'),
            $this->container->assetFolder('two'),
        ]), ['folder' => 'destination']);

        $this->assertEquals(1, $scans());
        $this->assertEquals(['destination/one/hoff.jpg', 'destination/two/norris.jpg'], $entry->fresh()->get('gallery'));
    }

    #[Test]
    public function it_applies_batched_moves_in_the_order_they_happened()
    {
        $entry = $this->createEntryWithGallery(['hoff.jpg', 'norris.jpg']);

        // Swap the two assets' paths by way of a temporary path.
        UpdateAssetReferences::batch(function () {
            $this->assetHoff->path('temp.jpg')->save();
            $this->assetNorris->path('hoff.jpg')->save();
            $this->assetHoff->path('norris.jpg')->save();
        });

        $this->assertEquals(['norris.jpg', 'hoff.jpg'], $entry->fresh()->get('gallery'));
    }

    #[Test]
    public function nested_batches_are_handled_by_the_outermost_batch()
    {
        $entry = $this->createEntryWithGallery(['hoff.jpg', 'norris.jpg']);
        $scans = $this->countScans();

        UpdateAssetReferences::batch(function () use ($scans, $entry) {
            UpdateAssetReferences::batch(fn () => $this->assetHoff->move('destination'));

            $this->assertEquals(0, $scans());
            $this->assertEquals(['hoff.jpg', 'norris.jpg'], $entry->fresh()->get('gallery'));

            $this->assetNorris->move('destination');
        });

        $this->assertEquals(1, $scans());
        $this->assertEquals(['destination/hoff.jpg', 'destination/norris.jpg'], $entry->fresh()->get('gallery'));
    }

    #[Test]
    public function it_splits_large_batches_into_chunks()
    {
        $entry = $this->createEntryWithGallery(['hoff.jpg', 'norris.jpg', 'other.jpg']);
        $other = tap(Facades\Asset::make()->container('test_container')->path('other.jpg'))->save();
        $scans = $this->countScans();

        UpdateAssetReferences::$batchChunkSize = 2;

        try {
            UpdateAssetReferences::batch(fn () => collect([$this->assetHoff, $this->assetNorris, $other])->each->move('destination'));
        } finally {
            UpdateAssetReferences::$batchChunkSize = 500;
        }

        $this->assertEquals(2, $scans());
        $this->assertEquals(['destination/hoff.jpg', 'destination/norris.jpg', 'destination/other.jpg'], $entry->fresh()->get('gallery'));
    }

    #[Test]
    public function an_item_that_fails_to_update_does_not_stop_the_rest_of_the_batch()
    {
        Exceptions::fake();

        $failing = $this->createEntryWithGallery(['hoff.jpg', 'norris.jpg']);
        $entry = tap(Facades\Entry::make()->collection('articles')->data(['gallery' => ['hoff.jpg', 'norris.jpg']]))->save();

        Event::listen(EntrySaving::class, function ($event) use ($failing) {
            if ($event->entry->id() === $failing->id()) {
                throw new \Exception('Something went wrong');
            }
        });

        UpdateAssetReferences::$batchChunkSize = 1;

        try {
            UpdateAssetReferences::batch(fn () => collect([$this->assetHoff, $this->assetNorris])->each->move('destination'));
        } finally {
            UpdateAssetReferences::$batchChunkSize = 500;
        }

        $this->assertEquals(['hoff.jpg', 'norris.jpg'], $failing->fresh()->get('gallery'));
        $this->assertEquals(['destination/hoff.jpg', 'destination/norris.jpg'], $entry->fresh()->get('gallery'));

        Exceptions::assertReportedCount(2);
        Exceptions::assertReported(fn (\Exception $e) => $e->getMessage() === 'Something went wrong');
    }

    #[Test]
    public function it_updates_references_for_the_assets_moved_before_a_batch_fails()
    {
        $entry = $this->createEntryWithGallery(['hoff.jpg', 'norris.jpg']);

        try {
            UpdateAssetReferences::batch(function () {
                $this->assetHoff->move('destination');

                throw new \Exception('Something went wrong');
            });
        } catch (\Exception $e) {
            $this->assertEquals('Something went wrong', $e->getMessage());
        }

        $this->assertEquals(['destination/hoff.jpg', 'norris.jpg'], $entry->fresh()->get('gallery'));

        // The batch is over, so the next move is handled on its own.
        $this->assetNorris->move('destination');

        $this->assertEquals(['destination/hoff.jpg', 'destination/norris.jpg'], $entry->fresh()->get('gallery'));
    }

    #[Test]
    public function moving_a_folder_does_not_turn_the_reference_updater_back_on()
    {
        $entry = $this->createEntryWithGallery(['folder/hoff.jpg', 'norris.jpg']);
        Storage::disk('test')->put('folder/hoff.jpg', '');
        Facades\Asset::make()->container('test_container')->path('folder/hoff.jpg')->save();

        UpdateAssetReferences::disable();

        try {
            $this->container->assetFolder('folder')->rename('renamed');
            $this->assetNorris->move('destination');
        } finally {
            UpdateAssetReferences::enable();
        }

        $this->assertEquals(['folder/hoff.jpg', 'norris.jpg'], $entry->fresh()->get('gallery'));
    }

    #[Test]
    public function batches_are_queued_on_the_same_connection_and_queue_as_single_updates()
    {
        app()->bind(UpdateAssetReferences::class, UpdateAssetReferencesOnCustomQueue::class);
        Event::forget(AssetSaved::class);
        (new UpdateAssetReferencesOnCustomQueue)->subscribe(app('events'));

        Queue::fake();

        $this->assetHoff->move('single');

        Queue::assertPushedOn('asset-references', CallQueuedListener::class, fn ($job) => $job->class === UpdateAssetReferencesOnCustomQueue::class);

        UpdateAssetReferences::batch(fn () => $this->assetNorris->move('destination'));

        Queue::assertPushed(UpdateBatchedAssetReferences::class, fn ($job) => $job->connection === 'sync-references' && $job->queue === 'asset-references');
    }

    #[Test]
    public function the_items_to_scan_can_be_narrowed_down_for_single_and_batched_moves()
    {
        $entry = $this->createEntryWithGallery(['hoff.jpg', 'norris.jpg']);
        $skipped = tap(Facades\Entry::make()->collection('articles')->data(['gallery' => ['hoff.jpg', 'norris.jpg']]))->save();

        $calls = [];
        app()->instance(UpdateAssetReferences::class, new class($entry->id(), $calls) extends UpdateAssetReferences
        {
            public function __construct(private $id, private array &$calls)
            {
            }

            protected function getItemsContainingReferences(string $container, array $moves)
            {
                $this->calls[] = [$container, array_values($moves)];

                return collect([Facades\Entry::find($this->id)]);
            }
        });

        $this->assetHoff->move('single');
        UpdateAssetReferences::batch(fn () => $this->assetNorris->move('destination'));

        $this->assertEquals([
            ['test_container', [['hoff.jpg', 'single/hoff.jpg']]],
            ['test_container', [['norris.jpg', 'destination/norris.jpg']]],
        ], $calls);
        $this->assertEquals(['single/hoff.jpg', 'destination/norris.jpg'], $entry->fresh()->get('gallery'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], $skipped->fresh()->get('gallery'));
    }

    private function createEntryWithGallery(array $paths)
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                ['handle' => 'gallery', 'field' => ['type' => 'assets', 'container' => 'test_container']],
            ],
        ]);

        return tap(Facades\Entry::make()->collection($collection)->data(['gallery' => $paths]))->save();
    }

    /**
     * Count the passes over the content made by reference updates from here on.
     */
    private function countScans(): \Closure
    {
        $scans = 0;

        UpdateAssetReferences::hook('additional', function () use (&$scans) {
            $scans++;

            return LazyCollection::make();
        });

        return function () use (&$scans) {
            return $scans;
        };
    }

    #[Test]
    public function it_updates_references_when_deleting_an_asset_folder()
    {
        $entry = $this->createEntryWithHoffHeroImage('folder/hoff.jpg');

        $folder = (new AssetFolder)
            ->container($this->container)
            ->path('folder');

        $this->assertEquals('folder/hoff.jpg', $entry->get('hero'));

        $folder->delete();

        $this->assertFalse($entry->fresh()->has('hero'));
    }

    #[Test]
    public function it_updates_single_assets_fields()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'avatar',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
                [
                    'handle' => 'product',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'avatar' => 'hoff.jpg',
            'product' => 'surfboard.jpg',
        ]))->save();

        $this->assertEquals('hoff.jpg', $entry->get('avatar'));
        $this->assertEquals('surfboard.jpg', $entry->get('product'));

        $this->assetHoff->path('hoff-new.jpg')->save();

        $this->assertEquals('hoff-new.jpg', $entry->fresh()->get('avatar'));
        $this->assertEquals('surfboard.jpg', $entry->fresh()->get('product'));
    }

    #[Test]
    public function it_updates_multi_assets_fields()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'pics',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'pics' => ['hoff.jpg', 'norris.jpg'],
        ]))->save();

        $this->assertEquals(['hoff.jpg', 'norris.jpg'], $entry->get('pics'));

        $this->assetNorris->path('content/norris.jpg')->save();

        $this->assertEquals(['hoff.jpg', 'content/norris.jpg'], $entry->fresh()->get('pics'));
    }

    #[Test]
    public function it_updates_assets_fields_regardless_of_max_files_setting()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'avatar',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
                [
                    'handle' => 'products',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'avatar' => ['hoff.jpg'], // assuming it was previously `max_files` > 1
            'products' => 'surfboard.jpg', // assuming it was previously `max_files` == 1
        ]))->save();

        $this->assertEquals(['hoff.jpg'], $entry->get('avatar'));
        $this->assertEquals('surfboard.jpg', $entry->get('products'));

        $this->assetHoff->path('hoff-new.jpg')->save();

        $this->assertEquals(['hoff-new.jpg'], $entry->fresh()->get('avatar'));
        $this->assertEquals('surfboard.jpg', $entry->fresh()->get('products'));
    }

    #[Test]
    public function it_updates_multi_assets_fields_even_when_existing_field_value_is_null()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'pics',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'pics' => null,
        ]))->save();

        $this->assertNull($entry->get('pics'));

        $this->assetNorris->path('content/norris.jpg')->save();

        $this->assertNull($entry->fresh()->get('pics'));
    }

    #[Test]
    public function it_nullifies_references_when_deleting_an_asset()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'avatar',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
                [
                    'handle' => 'products',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'featured',
                    'field' => [
                        'type' => 'link',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'avatar' => 'hoff.jpg',
            'products' => ['norris.jpg', 'hoff.jpg'],
            'featured' => 'asset::test_container::norris.jpg',
        ]))->save();

        $this->assertEquals('hoff.jpg', $entry->get('avatar'));
        $this->assertEquals(['norris.jpg', 'hoff.jpg'], $entry->get('products'));
        $this->assertEquals('asset::test_container::norris.jpg', $entry->get('featured'));

        $this->assetHoff->delete();

        $this->assertFalse($entry->fresh()->has('avatar'));
        $this->assertEquals(['norris.jpg'], $entry->fresh()->get('products'));
        $this->assertEquals('asset::test_container::norris.jpg', $entry->fresh()->get('featured'));

        $this->assetNorris->delete();

        $this->assertFalse($entry->fresh()->has('products'));
        $this->assertFalse($entry->fresh()->has('featured'));
    }

    #[Test]
    #[DefineEnvironment('disableUpdateReferences')]
    public function it_can_be_disabled()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'avatar',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
                [
                    'handle' => 'products',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'featured',
                    'field' => [
                        'type' => 'link',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'avatar' => 'hoff.jpg',
            'products' => ['norris.jpg', 'hoff.jpg'],
            'featured' => 'asset::test_container::norris.jpg',
        ]))->save();

        $this->assertEquals('hoff.jpg', $entry->get('avatar'));
        $this->assertEquals(['norris.jpg', 'hoff.jpg'], $entry->get('products'));
        $this->assertEquals('asset::test_container::norris.jpg', $entry->get('featured'));

        $this->assetNorris->path('content/norris.jpg')->save();
        $this->assetHoff->delete();

        $this->assertEquals('hoff.jpg', $entry->fresh()->get('avatar'));
        $this->assertEquals(['norris.jpg', 'hoff.jpg'], $entry->fresh()->get('products'));
        $this->assertEquals('asset::test_container::norris.jpg', $entry->fresh()->get('featured'));
    }

    #[Test]
    public function it_updates_link_fields()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'avatar',
                    'field' => [
                        'type' => 'link',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'product',
                    'field' => [
                        'type' => 'link',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'featured',
                    'field' => [
                        'type' => 'link',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'avatar' => 'asset::test_container::hoff.jpg',
            'product' => 'asset::test_container::norris.jpg',
            'featured' => 'asset::test_container::surfboard.jpg',
        ]))->save();

        $this->assertEquals('asset::test_container::hoff.jpg', $entry->get('avatar'));
        $this->assertEquals('asset::test_container::norris.jpg', $entry->get('product'));
        $this->assertEquals('asset::test_container::surfboard.jpg', $entry->get('featured'));

        $this->assetHoff->path('hoff-new.jpg')->save();
        $this->assetNorris->delete();

        $this->assertEquals('asset::test_container::hoff-new.jpg', $entry->fresh()->get('avatar'));
        $this->assertFalse($entry->fresh()->has('product'));
        $this->assertEquals('asset::test_container::surfboard.jpg', $entry->fresh()->get('featured'));
    }

    #[Test]
    public function it_updates_nested_asset_fields_within_replicator_fields()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'reppy',
                    'field' => [
                        'type' => 'replicator',
                        'sets' => [
                            'group_one' => [
                                'sets' => [
                                    'set_one' => [
                                        'fields' => [
                                            [
                                                'handle' => 'product',
                                                'field' => [
                                                    'type' => 'assets',
                                                    'container' => 'test_container',
                                                    'max_files' => 1,
                                                ],
                                            ],
                                            [
                                                'handle' => 'pics',
                                                'field' => [
                                                    'type' => 'assets',
                                                    'container' => 'test_container',
                                                ],
                                            ],
                                        ],
                                    ],
                                    'set_two' => [
                                        'fields' => [
                                            [
                                                'handle' => 'not_asset',
                                                'field' => [
                                                    'type' => 'text',
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'reppy' => [
                [
                    'type' => 'set_one',
                    'product' => 'norris.jpg',
                    'pics' => ['hoff.jpg', 'norris.jpg'],
                ],
                [
                    'type' => 'set_two',
                    'not_asset' => 'not an asset',
                ],
                [
                    'type' => 'set_one',
                    'product' => 'hoff.jpg',
                    'pics' => ['hoff.jpg', 'norris.jpg', 'lee.jpg'],
                ],
            ],
        ]))->save();

        $this->assertEquals('norris.jpg', Arr::get($entry->data(), 'reppy.0.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], Arr::get($entry->data(), 'reppy.0.pics'));
        $this->assertEquals('not an asset', Arr::get($entry->data(), 'reppy.1.not_asset'));
        $this->assertEquals('hoff.jpg', Arr::get($entry->data(), 'reppy.2.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg', 'lee.jpg'], Arr::get($entry->data(), 'reppy.2.pics'));

        $this->assetNorris->path('content/norris.jpg')->save();
        $this->assetHoff->delete();

        $this->assertEquals('content/norris.jpg', Arr::get($entry->fresh()->data(), 'reppy.0.product'));
        $this->assertEquals(['content/norris.jpg'], Arr::get($entry->fresh()->data(), 'reppy.0.pics'));
        $this->assertEquals('not an asset', Arr::get($entry->fresh()->data(), 'reppy.1.not_asset'));
        $this->assertFalse(Arr::has($entry->fresh()->data(), 'reppy.2.product'));
        $this->assertEquals(['content/norris.jpg', 'lee.jpg'], Arr::get($entry->fresh()->data(), 'reppy.2.pics'));
    }

    #[Test]
    public function it_updates_nested_asset_fields_within_legacy_replicator_configs()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'reppy',
                    'field' => [
                        'type' => 'replicator',
                        'sets' => [
                            'set_one' => [
                                'fields' => [
                                    [
                                        'handle' => 'product',
                                        'field' => [
                                            'type' => 'assets',
                                            'container' => 'test_container',
                                            'max_files' => 1,
                                        ],
                                    ],
                                    [
                                        'handle' => 'pics',
                                        'field' => [
                                            'type' => 'assets',
                                            'container' => 'test_container',
                                        ],
                                    ],
                                ],
                            ],
                            'set_two' => [
                                'fields' => [
                                    [
                                        'handle' => 'not_asset',
                                        'field' => [
                                            'type' => 'text',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'reppy' => [
                [
                    'type' => 'set_one',
                    'product' => 'norris.jpg',
                    'pics' => ['hoff.jpg', 'norris.jpg'],
                ],
                [
                    'type' => 'set_two',
                    'not_asset' => 'not an asset',
                ],
                [
                    'type' => 'set_one',
                    'product' => 'hoff.jpg',
                    'pics' => ['hoff.jpg', 'norris.jpg', 'lee.jpg'],
                ],
            ],
        ]))->save();

        $this->assertEquals('norris.jpg', Arr::get($entry->data(), 'reppy.0.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], Arr::get($entry->data(), 'reppy.0.pics'));
        $this->assertEquals('not an asset', Arr::get($entry->data(), 'reppy.1.not_asset'));
        $this->assertEquals('hoff.jpg', Arr::get($entry->data(), 'reppy.2.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg', 'lee.jpg'], Arr::get($entry->data(), 'reppy.2.pics'));

        $this->assetNorris->path('content/norris.jpg')->save();
        $this->assetHoff->delete();

        $this->assertEquals('content/norris.jpg', Arr::get($entry->fresh()->data(), 'reppy.0.product'));
        $this->assertEquals(['content/norris.jpg'], Arr::get($entry->fresh()->data(), 'reppy.0.pics'));
        $this->assertEquals('not an asset', Arr::get($entry->fresh()->data(), 'reppy.1.not_asset'));
        $this->assertFalse(Arr::has($entry->fresh()->data(), 'reppy.2.product'));
        $this->assertEquals(['content/norris.jpg', 'lee.jpg'], Arr::get($entry->fresh()->data(), 'reppy.2.pics'));
    }

    #[Test]
    public function it_updates_nested_asset_fields_within_grid_fields()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'griddy',
                    'field' => [
                        'type' => 'grid',
                        'fields' => [
                            [
                                'handle' => 'product',
                                'field' => [
                                    'type' => 'assets',
                                    'container' => 'test_container',
                                    'max_files' => 1,
                                ],
                            ],
                            [
                                'handle' => 'pics',
                                'field' => [
                                    'type' => 'assets',
                                    'container' => 'test_container',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'griddy' => [
                [
                    'product' => 'norris.jpg',
                    'pics' => ['hoff.jpg', 'norris.jpg'],
                ],
                [
                    'product' => 'hoff.jpg',
                    'pics' => ['hoff.jpg', 'norris.jpg', 'lee.jpg'],
                ],
            ],
        ]))->save();

        $this->assertEquals('norris.jpg', Arr::get($entry->data(), 'griddy.0.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], Arr::get($entry->data(), 'griddy.0.pics'));
        $this->assertEquals('hoff.jpg', Arr::get($entry->data(), 'griddy.1.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg', 'lee.jpg'], Arr::get($entry->data(), 'griddy.1.pics'));

        $this->assetNorris->path('content/norris.jpg')->save();
        $this->assetHoff->delete();

        $this->assertEquals('content/norris.jpg', Arr::get($entry->fresh()->data(), 'griddy.0.product'));
        $this->assertEquals(['content/norris.jpg'], Arr::get($entry->fresh()->data(), 'griddy.0.pics'));
        $this->assertFalse(Arr::has($entry->fresh()->data(), 'griddy.1.product'));
        $this->assertEquals(['content/norris.jpg', 'lee.jpg'], Arr::get($entry->fresh()->data(), 'griddy.1.pics'));
    }

    #[Test]
    public function it_updates_nested_asset_fields_within_group_fields()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'group_field',
                    'field' => [
                        'type' => 'group',
                        'fields' => [
                            [
                                'handle' => 'product',
                                'field' => [
                                    'type' => 'assets',
                                    'container' => 'test_container',
                                    'max_files' => 1,
                                ],
                            ],
                            [
                                'handle' => 'pics',
                                'field' => [
                                    'type' => 'assets',
                                    'container' => 'test_container',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'group_field' => [
                'product' => 'hoff.jpg',
                'pics' => ['hoff.jpg', 'norris.jpg', 'lee.jpg'],
            ],
        ]))->save();

        $this->assertEquals('hoff.jpg', Arr::get($entry->data(), 'group_field.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg', 'lee.jpg'], Arr::get($entry->data(), 'group_field.pics'));

        $this->assetNorris->path('content/norris.jpg')->save();
        $this->assetHoff->delete();

        $this->assertFalse(Arr::has($entry->fresh()->data(), 'group_field.product'));
        $this->assertEquals(['content/norris.jpg', 'lee.jpg'], Arr::get($entry->fresh()->data(), 'group_field.pics'));
    }

    #[Test]
    public function it_updates_nested_asset_fields_within_bard_fields()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'bardo',
                    'field' => [
                        'type' => 'bard',
                        'sets' => [
                            'group_one' => [
                                'sets' => [
                                    'set_one' => [
                                        'fields' => [
                                            [
                                                'handle' => 'product',
                                                'field' => [
                                                    'type' => 'assets',
                                                    'container' => 'test_container',
                                                    'max_files' => 1,
                                                ],
                                            ],
                                            [
                                                'handle' => 'pics',
                                                'field' => [
                                                    'type' => 'assets',
                                                    'container' => 'test_container',
                                                ],
                                            ],
                                        ],
                                    ],
                                    'set_two' => [
                                        'fields' => [
                                            [
                                                'handle' => 'not_asset',
                                                'field' => [
                                                    'type' => 'text',
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'bardo' => [
                [
                    'type' => 'set',
                    'attrs' => [
                        'values' => [
                            'type' => 'set_one',
                            'product' => 'norris.jpg',
                            'pics' => ['hoff.jpg', 'norris.jpg'],
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'not_asset' => 'not an asset',
                ],
                [
                    'type' => 'set',
                    'attrs' => [
                        'values' => [
                            'type' => 'set_one',
                            'product' => 'hoff.jpg',
                            'pics' => ['hoff.jpg', 'norris.jpg', 'lee.jpg'],
                        ],
                    ],
                ],
            ],
        ]))->save();

        $this->assertEquals('norris.jpg', Arr::get($entry->data(), 'bardo.0.attrs.values.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], Arr::get($entry->data(), 'bardo.0.attrs.values.pics'));
        $this->assertEquals('not an asset', Arr::get($entry->data(), 'bardo.1.not_asset'));
        $this->assertEquals('hoff.jpg', Arr::get($entry->data(), 'bardo.2.attrs.values.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg', 'lee.jpg'], Arr::get($entry->data(), 'bardo.2.attrs.values.pics'));

        $this->assetNorris->path('content/norris.jpg')->save();
        $this->assetHoff->delete();

        $this->assertEquals('content/norris.jpg', Arr::get($entry->fresh()->data(), 'bardo.0.attrs.values.product'));
        $this->assertEquals(['content/norris.jpg'], Arr::get($entry->fresh()->data(), 'bardo.0.attrs.values.pics'));
        $this->assertEquals('not an asset', Arr::get($entry->fresh()->data(), 'bardo.1.not_asset'));
        $this->assertFalse(Arr::has($entry->fresh()->data(), 'bardo.2.attrs.values.product'));
        $this->assertEquals(['content/norris.jpg', 'lee.jpg'], Arr::get($entry->fresh()->data(), 'bardo.2.attrs.values.pics'));
    }

    #[Test]
    public function it_updates_nested_asset_fields_within_legacy_bard_config()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'bardo',
                    'field' => [
                        'type' => 'bard',
                        'sets' => [
                            'set_one' => [
                                'fields' => [
                                    [
                                        'handle' => 'product',
                                        'field' => [
                                            'type' => 'assets',
                                            'container' => 'test_container',
                                            'max_files' => 1,
                                        ],
                                    ],
                                    [
                                        'handle' => 'pics',
                                        'field' => [
                                            'type' => 'assets',
                                            'container' => 'test_container',
                                        ],
                                    ],
                                ],
                            ],
                            'set_two' => [
                                'fields' => [
                                    [
                                        'handle' => 'not_asset',
                                        'field' => [
                                            'type' => 'text',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'bardo' => [
                [
                    'type' => 'set',
                    'attrs' => [
                        'values' => [
                            'type' => 'set_one',
                            'product' => 'norris.jpg',
                            'pics' => ['hoff.jpg', 'norris.jpg'],
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'not_asset' => 'not an asset',
                ],
                [
                    'type' => 'set',
                    'attrs' => [
                        'values' => [
                            'type' => 'set_one',
                            'product' => 'hoff.jpg',
                            'pics' => ['hoff.jpg', 'norris.jpg', 'lee.jpg'],
                        ],
                    ],
                ],
            ],
        ]))->save();

        $this->assertEquals('norris.jpg', Arr::get($entry->data(), 'bardo.0.attrs.values.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], Arr::get($entry->data(), 'bardo.0.attrs.values.pics'));
        $this->assertEquals('not an asset', Arr::get($entry->data(), 'bardo.1.not_asset'));
        $this->assertEquals('hoff.jpg', Arr::get($entry->data(), 'bardo.2.attrs.values.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg', 'lee.jpg'], Arr::get($entry->data(), 'bardo.2.attrs.values.pics'));

        $this->assetNorris->path('content/norris.jpg')->save();
        $this->assetHoff->delete();

        $this->assertEquals('content/norris.jpg', Arr::get($entry->fresh()->data(), 'bardo.0.attrs.values.product'));
        $this->assertEquals(['content/norris.jpg'], Arr::get($entry->fresh()->data(), 'bardo.0.attrs.values.pics'));
        $this->assertEquals('not an asset', Arr::get($entry->fresh()->data(), 'bardo.1.not_asset'));
        $this->assertFalse(Arr::has($entry->fresh()->data(), 'bardo.2.attrs.values.product'));
        $this->assertEquals(['content/norris.jpg', 'lee.jpg'], Arr::get($entry->fresh()->data(), 'bardo.2.attrs.values.pics'));
    }

    #[Test]
    public function it_updates_asset_references_in_bard_field()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'bardo',
                    'field' => [
                        'type' => 'bard',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'bardo' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'image',
                            'attrs' => [
                                'src' => 'asset::test_container::surfboard.jpg',
                                'alt' => 'surfboard',
                            ],
                        ],
                        [
                            'type' => 'link',
                            'attrs' => [
                                'href' => 'statamic://asset::test_container::surfboard.jpg',
                            ],
                        ],
                        [
                            'type' => 'paragraph',
                            'content' => 'unrelated',
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'image',
                            'attrs' => [
                                'src' => 'asset::test_container::hoff.jpg',
                                'alt' => 'hoff',
                            ],
                        ],
                        [
                            'type' => 'link',
                            'attrs' => [
                                'href' => 'statamic://asset::test_container::hoff.jpg',
                            ],
                        ],
                        [
                            'type' => 'paragraph',
                            'content' => 'unrelated',
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'image',
                            'attrs' => [
                                'src' => 'asset::test_container::norris.jpg',
                                'alt' => 'norris',
                            ],
                        ],
                        [
                            'type' => 'link',
                            'attrs' => [
                                'href' => 'statamic://asset::test_container::norris.jpg',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'content' => 'unrelated',
                ],
            ],
        ]))->save();

        $this->assertEquals('asset::test_container::surfboard.jpg', Arr::get($entry->data(), 'bardo.0.content.0.attrs.src'));
        $this->assertEquals('surfboard', Arr::get($entry->data(), 'bardo.0.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::surfboard.jpg', Arr::get($entry->data(), 'bardo.0.content.1.attrs.href'));

        $this->assertEquals('asset::test_container::hoff.jpg', Arr::get($entry->data(), 'bardo.1.content.0.attrs.src'));
        $this->assertEquals('hoff', Arr::get($entry->data(), 'bardo.1.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::hoff.jpg', Arr::get($entry->data(), 'bardo.1.content.1.attrs.href'));

        $this->assertEquals('asset::test_container::norris.jpg', Arr::get($entry->data(), 'bardo.2.content.0.attrs.src'));
        $this->assertEquals('norris', Arr::get($entry->data(), 'bardo.2.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::norris.jpg', Arr::get($entry->data(), 'bardo.2.content.1.attrs.href'));

        $this->assetHoff->delete();
        $this->assetNorris->path('content/norris-new.jpg')->save();

        $this->assertEquals('asset::test_container::surfboard.jpg', Arr::get($entry->fresh()->data(), 'bardo.0.content.0.attrs.src'));
        $this->assertEquals('surfboard', Arr::get($entry->fresh()->data(), 'bardo.0.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::surfboard.jpg', Arr::get($entry->fresh()->data(), 'bardo.0.content.1.attrs.href'));

        $this->assertEquals('', Arr::get($entry->fresh()->data(), 'bardo.1.content.0.attrs.src'));
        $this->assertEquals('hoff', Arr::get($entry->fresh()->data(), 'bardo.1.content.0.attrs.alt'));
        $this->assertEquals('', Arr::get($entry->fresh()->data(), 'bardo.1.content.1.attrs.href'));

        $this->assertEquals('asset::test_container::content/norris-new.jpg', Arr::get($entry->fresh()->data(), 'bardo.2.content.0.attrs.src'));
        $this->assertEquals('norris', Arr::get($entry->fresh()->data(), 'bardo.2.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::content/norris-new.jpg', Arr::get($entry->fresh()->data(), 'bardo.2.content.1.attrs.href'));
    }

    #[Test]
    public function it_fails_gracefully_when_bard_value_is_null()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'bardo',
                    'field' => [
                        'type' => 'bard',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        // Though nulls are normally filtered out, they may not be in multisite and/or eloquent situations...
        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'bardo' => null,
        ]))->save();

        $this->assertNull($entry->fresh()->get('bardo'));

        $this->assetHoff->delete();
        $this->assetNorris->path('content/norris-new.jpg')->save();

        $this->assertNull($entry->fresh()->get('bardo'));
    }

    #[Test]
    public function it_updates_asset_references_in_bard_field_when_saved_as_html()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'bardo',
                    'field' => [
                        'type' => 'bard',
                        'container' => 'test_container',
                        'save_html' => true,
                    ],
                ],
            ],
        ]);

        $content = <<<'EOT'
<p>Some text.</p>
<img src="statamic://asset::test_container::hoff.jpg">
<img src="statamic://asset::test_container::hoff.jpg" alt="test">
</p>More text.</p>
<p><a href="statamic://asset::test_container::hoff.jpg">Link</a></p>
<img src="statamic://asset::test_container::norris.jpg">
<p><a href="statamic://asset::test_container::norris.jpg">Link</a></p>
<img src="statamic://asset::test_container::surfboard.jpg">
<p><a href="statamic://asset::test_container::surfboard.jpg">Link</a></p>
EOT;

        $entry = tap(Facades\Entry::make()->collection($collection)->data(['bardo' => $content]))->save();

        $this->assertEquals($content, $entry->get('bardo'));

        $this->assetHoff->path('content/hoff-new.jpg')->save();
        $this->assetNorris->delete();

        $expected = <<<'EOT'
<p>Some text.</p>
<img src="statamic://asset::test_container::content/hoff-new.jpg">
<img src="statamic://asset::test_container::content/hoff-new.jpg" alt="test">
</p>More text.</p>
<p><a href="statamic://asset::test_container::content/hoff-new.jpg">Link</a></p>
<img src="">
<p><a href="">Link</a></p>
<img src="statamic://asset::test_container::surfboard.jpg">
<p><a href="statamic://asset::test_container::surfboard.jpg">Link</a></p>
EOT;

        $this->assertEquals($expected, $entry->fresh()->get('bardo'));
    }

    #[Test]
    public function it_updates_asset_references_in_bard_field_regardless_of_save_html_setting()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'pretend_array_value',
                    'field' => [
                        'type' => 'bard',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'pretend_html_value',
                    'field' => [
                        'type' => 'bard',
                        'container' => 'test_container',
                        'save_html' => true,
                    ],
                ],
            ],
        ]);

        $html = <<<'EOT'
<p>Some text.</p>
<img src="statamic://asset::test_container::hoff.jpg">
<img src="statamic://asset::test_container::hoff.jpg" alt="test">
</p>More text.</p>
<p><a href="statamic://asset::test_container::hoff.jpg">Link</a></p>
<img src="statamic://asset::test_container::norris.jpg">
<p><a href="statamic://asset::test_container::norris.jpg">Link</a></p>
<img src="statamic://asset::test_container::surfboard.jpg">
<p><a href="statamic://asset::test_container::surfboard.jpg">Link</a></p>
EOT;

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'pretend_array_value' => $html,
            'pretend_html_value' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'image',
                            'attrs' => [
                                'src' => 'asset::test_container::surfboard.jpg',
                                'alt' => 'surfboard',
                            ],
                        ],
                        [
                            'type' => 'link',
                            'attrs' => [
                                'href' => 'statamic://asset::test_container::surfboard.jpg',
                            ],
                        ],
                        [
                            'type' => 'paragraph',
                            'content' => 'unrelated',
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'image',
                            'attrs' => [
                                'src' => 'asset::test_container::hoff.jpg',
                                'alt' => 'hoff',
                            ],
                        ],
                        [
                            'type' => 'link',
                            'attrs' => [
                                'href' => 'statamic://asset::test_container::hoff.jpg',
                            ],
                        ],
                        [
                            'type' => 'paragraph',
                            'content' => 'unrelated',
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'image',
                            'attrs' => [
                                'src' => 'asset::test_container::norris.jpg',
                                'alt' => 'norris',
                            ],
                        ],
                        [
                            'type' => 'link',
                            'attrs' => [
                                'href' => 'statamic://asset::test_container::norris.jpg',
                            ],
                        ],
                    ],
                ],
                [
                    'type' => 'paragraph',
                    'content' => 'unrelated',
                ],
            ],
        ]))->save();

        $this->assertEquals($html, $entry->fresh()->get('pretend_array_value'));

        $this->assertEquals('asset::test_container::surfboard.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.0.content.0.attrs.src'));
        $this->assertEquals('surfboard', Arr::get($entry->fresh()->data(), 'pretend_html_value.0.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::surfboard.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.0.content.1.attrs.href'));

        $this->assertEquals('asset::test_container::hoff.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.1.content.0.attrs.src'));
        $this->assertEquals('hoff', Arr::get($entry->fresh()->data(), 'pretend_html_value.1.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::hoff.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.1.content.1.attrs.href'));

        $this->assertEquals('asset::test_container::norris.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.2.content.0.attrs.src'));
        $this->assertEquals('norris', Arr::get($entry->fresh()->data(), 'pretend_html_value.2.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::norris.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.2.content.1.attrs.href'));

        $this->assetHoff->path('content/hoff-new.jpg')->save();
        $this->assetNorris->delete();

        $expectedHtml = <<<'EOT'
<p>Some text.</p>
<img src="statamic://asset::test_container::content/hoff-new.jpg">
<img src="statamic://asset::test_container::content/hoff-new.jpg" alt="test">
</p>More text.</p>
<p><a href="statamic://asset::test_container::content/hoff-new.jpg">Link</a></p>
<img src="">
<p><a href="">Link</a></p>
<img src="statamic://asset::test_container::surfboard.jpg">
<p><a href="statamic://asset::test_container::surfboard.jpg">Link</a></p>
EOT;

        $this->assertEquals($expectedHtml, $entry->fresh()->get('pretend_array_value'));

        $this->assertEquals('asset::test_container::surfboard.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.0.content.0.attrs.src'));
        $this->assertEquals('surfboard', Arr::get($entry->fresh()->data(), 'pretend_html_value.0.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::surfboard.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.0.content.1.attrs.href'));

        $this->assertEquals('asset::test_container::content/hoff-new.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.1.content.0.attrs.src'));
        $this->assertEquals('hoff', Arr::get($entry->fresh()->data(), 'pretend_html_value.1.content.0.attrs.alt'));
        $this->assertEquals('statamic://asset::test_container::content/hoff-new.jpg', Arr::get($entry->fresh()->data(), 'pretend_html_value.1.content.1.attrs.href'));

        $this->assertEquals('', Arr::get($entry->fresh()->data(), 'pretend_html_value.2.content.0.attrs.src'));
        $this->assertEquals('norris', Arr::get($entry->fresh()->data(), 'pretend_html_value.2.content.0.attrs.alt'));
        $this->assertEquals('', Arr::get($entry->fresh()->data(), 'pretend_html_value.2.content.1.attrs.href'));
    }

    #[Test]
    public function it_updates_asset_references_in_markdown_fields()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'content',
                    'field' => [
                        'type' => 'markdown',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        $content = <<<'EOT'
Some text.
![](statamic://asset::test_container::hoff.jpg)
More text.
![First link](statamic://asset::test_container::norris.jpg)
![Second link](statamic://asset::test_container::surfboard.jpg)
EOT;

        $entry = tap(Facades\Entry::make()->collection($collection)->data(['content' => $content]))->save();

        $this->assertEquals($content, $entry->get('content'));

        $this->assetHoff->path('content/hoff-new.jpg')->save();
        $this->assetNorris->delete();

        $expected = <<<'EOT'
Some text.
![](statamic://asset::test_container::content/hoff-new.jpg)
More text.
![First link]()
![Second link](statamic://asset::test_container::surfboard.jpg)
EOT;

        $this->assertEquals($expected, $entry->fresh()->get('content'));
    }

    #[Test]
    public function it_recursively_updates_nested_asset_fields()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'avatar',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
                [
                    'handle' => 'reppy',
                    'field' => [
                        'type' => 'replicator',
                        'sets' => [
                            'set_one' => [
                                'fields' => [
                                    [
                                        'handle' => 'bard_within_reppy',
                                        'field' => [
                                            'type' => 'bard',
                                            'sets' => [
                                                'set_two' => [
                                                    'fields' => [
                                                        [
                                                            'handle' => 'product',
                                                            'field' => [
                                                                'type' => 'assets',
                                                                'container' => 'test_container',
                                                                'max_files' => 1,
                                                            ],
                                                        ],
                                                        [
                                                            'handle' => 'pics',
                                                            'field' => [
                                                                'type' => 'assets',
                                                                'container' => 'test_container',
                                                            ],
                                                        ],
                                                        [
                                                            'handle' => 'bio',
                                                            'field' => [
                                                                'type' => 'markdown',
                                                                'container' => 'test_container',
                                                            ],
                                                        ],
                                                        [
                                                            'handle' => 'griddy',
                                                            'field' => [
                                                                'type' => 'grid',
                                                                'fields' => [
                                                                    [
                                                                        'handle' => 'product',
                                                                        'field' => [
                                                                            'type' => 'assets',
                                                                            'container' => 'test_container',
                                                                            'max_files' => 1,
                                                                        ],
                                                                    ],
                                                                    [
                                                                        'handle' => 'pics',
                                                                        'field' => [
                                                                            'type' => 'assets',
                                                                            'container' => 'test_container',
                                                                        ],
                                                                    ],
                                                                ],
                                                            ],
                                                        ],
                                                    ],
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'avatar' => 'norris.jpg',
            'reppy' => [
                [
                    'type' => 'huh',
                    'not_asset' => 'not an asset',
                ],
                [
                    'type' => 'set_one',
                    'bard_within_reppy' => [
                        [
                            'type' => 'set',
                            'attrs' => [
                                'values' => [
                                    'type' => 'set_two',
                                    'product' => 'norris.jpg',
                                    'pics' => ['hoff.jpg', 'norris.jpg', 'surfboard.jpg'],
                                    'bio' => '# Markdown: ![Norris](statamic://asset::test_container::norris.jpg) ![Hoff](statamic://asset::test_container::hoff.jpg)',
                                    'griddy' => [
                                        [
                                            'product' => 'norris.jpg',
                                            'pics' => ['hoff.jpg', 'norris.jpg', 'surfboard.jpg'],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ]))->save();

        $this->assertEquals('norris.jpg', Arr::get($entry->data(), 'avatar'));
        $this->assertEquals('not an asset', Arr::get($entry->data(), 'reppy.0.not_asset'));
        $this->assertEquals('norris.jpg', Arr::get($entry->data(), 'reppy.1.bard_within_reppy.0.attrs.values.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg', 'surfboard.jpg'], Arr::get($entry->data(), 'reppy.1.bard_within_reppy.0.attrs.values.pics'));
        $this->assertEquals('# Markdown: ![Norris](statamic://asset::test_container::norris.jpg) ![Hoff](statamic://asset::test_container::hoff.jpg)', Arr::get($entry->data(), 'reppy.1.bard_within_reppy.0.attrs.values.bio'));
        $this->assertEquals('norris.jpg', Arr::get($entry->data(), 'reppy.1.bard_within_reppy.0.attrs.values.griddy.0.product'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg', 'surfboard.jpg'], Arr::get($entry->data(), 'reppy.1.bard_within_reppy.0.attrs.values.griddy.0.pics'));

        $this->assetHoff->delete();
        $this->assetNorris->path('content/norris.jpg')->save();

        $this->assertEquals('content/norris.jpg', Arr::get($entry->fresh()->data(), 'avatar'));
        $this->assertEquals('not an asset', Arr::get($entry->fresh()->data(), 'reppy.0.not_asset'));
        $this->assertEquals('content/norris.jpg', Arr::get($entry->fresh()->data(), 'reppy.1.bard_within_reppy.0.attrs.values.product'));
        $this->assertEquals(['content/norris.jpg', 'surfboard.jpg'], Arr::get($entry->fresh()->data(), 'reppy.1.bard_within_reppy.0.attrs.values.pics'));
        $this->assertEquals('# Markdown: ![Norris](statamic://asset::test_container::content/norris.jpg) ![Hoff]()', Arr::get($entry->fresh()->data(), 'reppy.1.bard_within_reppy.0.attrs.values.bio'));
        $this->assertEquals('content/norris.jpg', Arr::get($entry->fresh()->data(), 'reppy.1.bard_within_reppy.0.attrs.values.griddy.0.product'));
        $this->assertEquals(['content/norris.jpg', 'surfboard.jpg'], Arr::get($entry->fresh()->data(), 'reppy.1.bard_within_reppy.0.attrs.values.griddy.0.pics'));
    }

    #[Test]
    public function it_doesnt_update_assets_from_another_container()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'avatar',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
                [
                    'handle' => 'wrong_avatar',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'wrong_container',
                        'max_files' => 1,
                    ],
                ],
                [
                    'handle' => 'pics',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'wrong_pics',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'wrong_container',
                    ],
                ],
                [
                    'handle' => 'marky',
                    'field' => [
                        'type' => 'markdown',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'wrong_marky',
                    'field' => [
                        'type' => 'markdown',
                        'container' => 'wrong_container',
                    ],
                ],
                [
                    'handle' => 'bardo',
                    'field' => [
                        'type' => 'bard',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'wrong_bardo',
                    'field' => [
                        'type' => 'bard',
                        'container' => 'wrong_container',
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'avatar' => 'hoff.jpg',
            'wrong_avatar' => 'hoff.jpg',
            'pics' => ['hoff.jpg', 'norris.jpg'],
            'wrong_pics' => ['hoff.jpg', 'norris.jpg'],
            'marky' => '# Markdown ![](statamic://asset::test_container::hoff.jpg)',
            'wrong_marky' => '# Markdown ![](statamic://asset::test_container::hoff.jpg)',
            'bardo' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'image',
                            'attrs' => [
                                'src' => 'asset::test_container::hoff.jpg',
                                'alt' => 'norris',
                            ],
                        ],
                    ],
                ],
            ],
            'wrong_bardo' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'image',
                            'attrs' => [
                                'src' => 'asset::test_container::hoff.jpg',
                                'alt' => 'norris',
                            ],
                        ],
                    ],
                ],
            ],
        ]))->save();

        $this->assertEquals('hoff.jpg', $entry->get('avatar'));
        $this->assertEquals('hoff.jpg', $entry->get('wrong_avatar'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], $entry->get('pics'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], $entry->get('wrong_pics'));
        $this->assertEquals('# Markdown ![](statamic://asset::test_container::hoff.jpg)', $entry->get('marky'));
        $this->assertEquals('# Markdown ![](statamic://asset::test_container::hoff.jpg)', $entry->get('wrong_marky'));
        $this->assertEquals('asset::test_container::hoff.jpg', Arr::get($entry->data(), 'bardo.0.content.0.attrs.src'));
        $this->assertEquals('asset::test_container::hoff.jpg', Arr::get($entry->data(), 'wrong_bardo.0.content.0.attrs.src'));

        $this->assetHoff->path('hoff-new.jpg')->save();

        $this->assertEquals('hoff-new.jpg', $entry->fresh()->get('avatar'));
        $this->assertEquals('hoff.jpg', $entry->fresh()->get('wrong_avatar'));
        $this->assertEquals(['hoff-new.jpg', 'norris.jpg'], $entry->fresh()->get('pics'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], $entry->fresh()->get('wrong_pics'));
        $this->assertEquals('# Markdown ![](statamic://asset::test_container::hoff-new.jpg)', $entry->fresh()->get('marky'));
        $this->assertEquals('# Markdown ![](statamic://asset::test_container::hoff.jpg)', $entry->fresh()->get('wrong_marky'));
        $this->assertEquals('asset::test_container::hoff-new.jpg', Arr::get($entry->fresh()->data(), 'bardo.0.content.0.attrs.src'));
        $this->assertEquals('asset::test_container::hoff.jpg', Arr::get($entry->fresh()->data(), 'wrong_bardo.0.content.0.attrs.src'));
    }

    #[Test]
    public function it_updates_assets_when_the_container_is_implied()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'avatar',
                    'field' => [
                        'type' => 'assets',
                        // 'container' => 'test_container', // Not required when there is only one container!
                        'max_files' => 1,
                    ],
                ],
                [
                    'handle' => 'pics',
                    'field' => [
                        'type' => 'assets',
                        // 'container' => 'test_container', // Not required when there is only one container!
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'avatar' => 'hoff.jpg',
            'pics' => ['hoff.jpg', 'norris.jpg'],
        ]))->save();

        $this->assertEquals('hoff.jpg', $entry->get('avatar'));
        $this->assertEquals(['hoff.jpg', 'norris.jpg'], $entry->get('pics'));

        $this->assetHoff->path('hoff-new.jpg')->save();

        $this->assertEquals('hoff-new.jpg', $entry->fresh()->get('avatar'));
        $this->assertEquals(['hoff-new.jpg', 'norris.jpg'], $entry->fresh()->get('pics'));
    }

    #[Test]
    public function it_updates_entries()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'pic',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'pic' => 'hoff.jpg',
        ]))->save();

        $this->assertEquals('hoff.jpg', $entry->get('pic'));

        $this->assetHoff->path('hoff-new.jpg')->save();

        $this->assertEquals('hoff-new.jpg', $entry->fresh()->get('pic'));
    }

    #[Test]
    public function it_updates_terms()
    {
        $taxonomy = tap(Facades\Taxonomy::make('tags')->sites(['en', 'fr']))->save();

        $this->setInBlueprints('taxonomies/tags', [
            'fields' => [
                [
                    'handle' => 'pic',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
            ],
        ]);

        $term = Facades\Term::make('test')->taxonomy($taxonomy);

        $term->in('en')->data([
            'pic' => 'norris.jpg',
        ]);

        $term->in('fr')->data([
            'pic' => 'hoff.jpg',
        ]);

        $term->save();

        $this->assertEquals('norris.jpg', $term->in('en')->get('pic'));
        $this->assertEquals('hoff.jpg', $term->in('fr')->get('pic'));

        $this->assetNorris->path('norris-new.jpg')->save();
        $this->assetHoff->path('hoff-new.jpg')->save();

        $this->assertEquals('norris-new.jpg', $term->in('en')->fresh()->get('pic'));
        $this->assertEquals('hoff-new.jpg', $term->in('fr')->fresh()->get('pic'));
    }

    #[Test]
    public function it_updates_global_sets()
    {
        $set = Facades\GlobalSet::make('default')->sites(['en', 'fr'])->save();

        $set->in('en')->data(['pic' => 'norris.jpg'])->save();
        $set->in('fr')->data(['pic' => 'hoff.jpg'])->save();

        $this->setSingleBlueprint('globals.default', [
            'fields' => [
                [
                    'handle' => 'pic',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
            ],
        ]);

        $this->assertEquals('norris.jpg', $set->in('en')->get('pic'));
        $this->assertEquals('hoff.jpg', $set->in('fr')->get('pic'));

        $this->assetNorris->path('norris-new.jpg')->save();
        $this->assetHoff->path('hoff-new.jpg')->save();

        $this->assertEquals('norris-new.jpg', $set->in('en')->fresh()->get('pic'));
        $this->assertEquals('hoff-new.jpg', $set->in('fr')->fresh()->get('pic'));
    }

    #[Test]
    public function it_updates_users()
    {
        $user = tap(Facades\User::make()->email('hoff@example.com')->data(['avatar' => 'hoff.jpg']))->save();

        $this->setSingleBlueprint('user', [
            'fields' => [
                [
                    'handle' => 'avatar',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
            ],
        ]);

        $this->assertEquals('hoff.jpg', $user->get('avatar'));

        $this->assetHoff->path('hoff-new.jpg')->save();

        $this->assertEquals('hoff-new.jpg', $user->fresh()->get('avatar'));
    }

    #[Test]
    public function it_only_saves_items_when_there_is_something_to_update()
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'pic',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
                [
                    'handle' => 'pics',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'marky',
                    'field' => [
                        'type' => 'markdown',
                        'container' => 'test_container',
                    ],
                ],
                [
                    'handle' => 'bardo',
                    'field' => [
                        'type' => 'bard',
                        'container' => 'test_container',
                    ],
                ],
            ],
        ]);

        $entryOne = tap(Facades\Entry::make()->collection($collection)->data([
            'pic' => 'hoff.jpg',
        ]))->save();

        $entryTwo = tap(Facades\Entry::make()->collection($collection)->data([
            'pic' => 'unrelated.jpg',
            'pics' => ['unrelated.jpg'],
            'marky' => '# Markdown ![](statamic://asset::test_container::unrelated.jpg)',
            'bardo' => [
                [
                    'type' => 'paragraph',
                    'content' => [
                        [
                            'type' => 'image',
                            'attrs' => [
                                'src' => 'asset::test_container::unrelated.jpg',
                                'alt' => 'norris',
                            ],
                        ],
                    ],
                ],
            ],
        ]))->save();

        $entryThree = tap(Facades\Entry::make()->collection($collection)->data([]))->save();

        Facades\Entry::shouldReceive('save')->withArgs(function ($arg) use ($entryOne) {
            return $arg->id() === $entryOne->id();
        })->once();

        Facades\Entry::shouldReceive('save')->withArgs(function ($arg) use ($entryTwo) {
            return $arg->id() === $entryTwo->id();
        })->never();

        Facades\Entry::shouldReceive('save')->withArgs(function ($arg) use ($entryThree) {
            return $arg->id() === $entryThree->id();
        })->never();

        Facades\Entry::makePartial();

        $this->assetHoff->path('hoff-new.jpg')->save();
    }

    #[Test]
    public function it_gets_items_from_a_hook()
    {
        UpdateAssetReferences::hook('additional', function () {
            return LazyCollection::make(['additional-1', 'additional-2']);
        });

        $items = ((new UpdateAssetReferences)->getItemsContainingData())->all();

        $this->assertContains('additional-1', $items);
        $this->assertContains('additional-2', $items);
    }

    #[Test]
    public function it_updates_asset_references_in_working_copy()
    {
        config(['statamic.revisions.enabled' => true]);

        $collection = tap(Facades\Collection::make('articles')->revisionsEnabled(true))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'hero',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
            ],
        ]);

        $entry = tap(Facades\Entry::make()->collection($collection)->data([
            'hero' => 'hoff.jpg',
        ]))->save();

        $this->assertEquals('hoff.jpg', $entry->get('hero'));
        $this->assertFalse($entry->hasWorkingCopy());

        tap($entry->makeWorkingCopy(), function ($workingCopy) {
            $workingCopy->save();
        });

        $this->assertTrue($entry->fresh()->hasWorkingCopy());
        $this->assertEquals('hoff.jpg', $entry->fresh()->workingCopy()->attributes()['data']['hero'] ?? null);

        $this->assetHoff->path('hoff-new.jpg')->save();

        $this->assertEquals('hoff-new.jpg', $entry->fresh()->get('hero'));
        $this->assertEquals('hoff-new.jpg', $entry->fresh()->workingCopy()->attributes()['data']['hero'] ?? null);
    }

    protected function setSingleBlueprint($namespace, $blueprintContents)
    {
        $blueprint = tap(Facades\Blueprint::make('single-blueprint')->setContents($blueprintContents))->save();

        Facades\Blueprint::shouldReceive('find')->with($namespace)->andReturn($blueprint);
    }

    protected function setInBlueprints($namespace, $blueprintContents)
    {
        $blueprint = tap(Facades\Blueprint::make('set-in-blueprints')->setContents($blueprintContents))->save();

        Facades\Blueprint::shouldReceive('in')->with($namespace)->andReturn(collect([$blueprint]));
    }

    protected function createEntryWithHoffHeroImage($assetPath = null)
    {
        $collection = tap(Facades\Collection::make('articles'))->save();

        $this->setInBlueprints('collections/articles', [
            'fields' => [
                [
                    'handle' => 'hero',
                    'field' => [
                        'type' => 'assets',
                        'container' => 'test_container',
                        'max_files' => 1,
                    ],
                ],
            ],
        ]);

        if ($assetPath) {
            $this->assetHoff->path($assetPath)->save();
        }

        return tap(Facades\Entry::make()->collection($collection)->data([
            'hero' => $this->assetHoff->path(),
        ]))->save();
    }
}

class UpdateAssetReferencesOnCustomQueue extends UpdateAssetReferences
{
    public $connection = 'sync-references';

    public $queue = 'asset-references';
}
