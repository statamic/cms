<?php

namespace Tests\Feature\Entries;

use Facades\Statamic\Fields\BlueprintRepository;
use Facades\Tests\Factories\EntryFactory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Events\EntryDeleted;
use Statamic\Events\EntryDeleting;
use Statamic\Events\RevisionDeleted;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Folder;
use Statamic\Facades\Path;
use Statamic\Facades\Revision as Revisions;
use Statamic\Facades\Stache;
use Statamic\Facades\User;
use Statamic\Fields\Blueprint;
use Statamic\Git\CommitJob;
use Statamic\Revisions\Revision;
use Tests\FakesRoles;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class EntryRevisionsTest extends TestCase
{
    use FakesRoles;
    use PreventSavingStacheItemsToDisk;

    private $dir;
    private $collection;

    public function setUp(): void
    {
        parent::setUp();
        $this->dir = __DIR__.'/tmp';
        config(['statamic.revisions.enabled' => true]);
        $this->collection = tap(Collection::make('blog')->revisionsEnabled(true)->dated(true))->save();
    }

    public function tearDown(): void
    {
        Folder::delete($this->dir);
        parent::tearDown();
    }

    #[Test]
    public function it_gets_revisions()
    {
        $now = Carbon::parse('2017-02-03');
        Carbon::setTestNow($now);
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'view blog entries', 'publish blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Original title',
                'foo' => 'bar',
            ])->create();

        tap($entry->makeRevision(), function ($copy) {
            $copy->message('Revision one');
            $copy->date(Carbon::parse('2017-02-01'));
        })->save();

        tap($entry->makeRevision(), function ($copy) {
            $copy->message('Revision two');
            $copy->date(Carbon::parse('2017-02-03'));
        })->save();

        tap($entry->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['title'] = 'Title modified in working copy';
            $attrs['data']['foo'] = 'baz';
            $copy->attributes($attrs);
        })->save();

        $this
            ->actingAs($user)
            ->get($entry->revisionsUrl())
            ->assertOk()
            ->assertJsonPath('0.revisions.0.action', 'revision')
            ->assertJsonPath('0.revisions.0.message', 'Revision one')
            ->assertJsonPath('0.revisions.0.attributes.data.title', 'Original title')
            ->assertJsonPath('0.revisions.0.attributes.item_url', 'http://localhost/cp/collections/blog/entries/1/revisions/'.Carbon::parse('2017-02-01')->timestamp)

            ->assertJsonPath('1.revisions.0.action', 'working')
            ->assertJsonPath('1.revisions.0.message', null)
            ->assertJsonPath('1.revisions.0.attributes.data.title', 'Title modified in working copy')
            ->assertJsonPath('1.revisions.0.attributes.item_url', null)

            ->assertJsonPath('1.revisions.1.action', 'revision')
            ->assertJsonPath('1.revisions.1.message', 'Revision two')
            ->assertJsonPath('1.revisions.1.attributes.data.title', 'Original title')
            ->assertJsonPath('1.revisions.1.attributes.item_url', 'http://localhost/cp/collections/blog/entries/1/revisions/'.Carbon::parse('2017-02-03')->timestamp);
    }

    #[Test]
    public function it_denies_access_to_revisions_without_permission_to_view_entry()
    {
        $now = Carbon::parse('2017-02-03');
        Carbon::setTestNow($now);
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Original title',
                'foo' => 'bar',
            ])->create();

        tap($entry->makeRevision(), function ($copy) {
            $copy->message('Revision one');
            $copy->date(Carbon::parse('2017-02-01'));
        })->save();

        tap($entry->makeRevision(), function ($copy) {
            $copy->message('Revision two');
            $copy->date(Carbon::parse('2017-02-03'));
        })->save();

        tap($entry->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['title'] = 'Title modified in working copy';
            $attrs['data']['foo'] = 'baz';
            $copy->attributes($attrs);
        })->save();

        $this
            ->actingAs($user)
            ->getJson($entry->revisionsUrl())
            ->assertForbidden();
    }

    #[Test]
    public function it_denies_access_to_a_specific_revision_without_permission_to_view_entry()
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Original title',
                'foo' => 'bar',
            ])->create();

        $revision = tap($entry->makeRevision(), function ($copy) {
            $copy->message('Revision one');
            $copy->date(Carbon::parse('2017-02-01'));
        });
        $revision->save();

        $this
            ->actingAs($user)
            ->getJson($entry->revisionsUrl().'/'.$revision->date()->timestamp)
            ->assertForbidden();
    }

    #[Test]
    public function it_views_a_specific_revision()
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'view blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Original title',
                'foo' => 'bar',
            ])->create();

        $revision = tap($entry->makeRevision(), function ($copy) {
            $copy->message('Revision one');
            $copy->date(Carbon::parse('2017-02-01'));
        });
        $revision->save();

        $this
            ->actingAs($user)
            ->getJson($entry->revisionsUrl().'/'.$revision->date()->timestamp)
            ->assertOk();
    }

    #[Test]
    public function it_publishes_an_entry()
    {
        $now = Carbon::parse('2017-02-03');
        Carbon::setTestNow($now);
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'publish blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published(false)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        tap($entry->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['foo'] = 'foo modified in working copy';
            $attrs['date'] = 1482624000; // 2016-12-25
            $copy->attributes($attrs);
        })->save();

        $this->assertFalse($entry->published());
        $this->assertCount(0, $entry->revisions());

        $this
            ->actingAs($user)
            ->publish($entry, ['message' => 'Test!'])
            ->assertOk();

        $entry = Entry::find($entry->id());
        $this->assertEquals([
            'blueprint' => 'test',
            'title' => 'Title',
            'foo' => 'foo modified in working copy',
            'updated_at' => $now->timestamp,
            'updated_by' => $user->id(),
        ], $entry->data()->all());
        $this->assertTrue($entry->published());
        $this->assertCount(1, $entry->revisions());
        $this->assertEquals('2016-12-25', $entry->date()->format('Y-m-d'));
        $revision = $entry->latestRevision();
        $this->assertEquals([
            'published' => true,
            'slug' => 'test',
            'id' => '1',
            'date' => 1482624000,
            'data' => [
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'foo modified in working copy',
            ],
        ], $revision->attributes());
        $this->assertEquals('user-1', $revision->user()->id());
        $this->assertEquals('Test!', $revision->message());
        $this->assertEquals('publish', $revision->action());
        $this->assertFalse($entry->hasWorkingCopy());
    }

    #[Test]
    public function it_unpublishes_an_entry()
    {
        $now = Carbon::parse('2017-02-03');
        Carbon::setTestNow($now);
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'publish blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        $this->assertTrue($entry->published());
        $this->assertCount(0, $entry->revisions());

        $this
            ->actingAs($user)
            ->unpublish($entry, ['message' => 'Test!'])
            ->assertOk();

        $entry = Entry::find($entry->id());
        $this->assertEquals([
            'blueprint' => 'test',
            'title' => 'Title',
            'foo' => 'bar',
            'updated_at' => $now->timestamp,
            'updated_by' => $user->id(),
        ], $entry->data()->all());
        $this->assertFalse($entry->published());
        $this->assertCount(1, $entry->revisions());
        $revision = $entry->latestRevision();
        $this->assertEquals([
            'published' => false,
            'slug' => 'test',
            'id' => '1',
            'date' => 1293235200, // 2010-12-25
            'data' => [
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ],
        ], $revision->attributes());
        $this->assertEquals('user-1', $revision->user()->id());
        $this->assertEquals('Test!', $revision->message());
        $this->assertEquals('unpublish', $revision->action());
    }

    #[Test]
    #[DataProvider('publishActionsProvider')]
    public function meta_matches_the_values_returned_after_publishing_or_unpublishing($action, $published)
    {
        $this->setTestBlueprint('test', [
            'sources' => [
                'type' => 'grid',
                'min_rows' => 1,
                'fields' => [['handle' => 'label', 'field' => ['type' => 'text']]],
            ],
        ]);
        $this->setTestRoles(['test' => ['access cp', 'publish blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published($published)
            ->date('2010-12-25')
            ->data(['blueprint' => 'test', 'title' => 'Title'])
            ->create();

        $response = $this
            ->actingAs($user)
            ->{$action}($entry, ['message' => 'Test!'])
            ->assertOk();

        $this->assertEquals(
            collect($response->json('data.values.sources'))->pluck('_id')->all(),
            array_keys($response->json('data.meta.sources.existing'))
        );
    }

    public static function publishActionsProvider()
    {
        return [
            'publish' => ['publish', false],
            'unpublish' => ['unpublish', true],
        ];
    }

    #[Test]
    #[DataProvider('workingCopyActionsProvider')]
    public function blueprint_fields_point_to_the_new_entry_after_publishing_or_unpublishing_a_working_copy($method)
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published($method === 'unpublishWorkingCopy')
            ->date('2010-12-25')
            ->data(['blueprint' => 'test', 'title' => 'Title', 'foo' => 'bar'])
            ->create();

        $entry->makeWorkingCopy()->save();

        $this->assertSame($entry, $entry->blueprint()->setParent($entry)->field('foo')->parent());

        $published = $entry->{$method}();

        $this->assertNotSame($entry, $published);
        $this->assertSame($published, $published->blueprint()->field('foo')->parent());
        $this->assertSame($published, $published->blueprint()->parent());
    }

    public static function workingCopyActionsProvider()
    {
        return [
            'publish' => ['publishWorkingCopy'],
            'unpublish' => ['unpublishWorkingCopy'],
        ];
    }

    #[Test]
    public function it_denies_creating_a_revision_without_permission_to_edit_entry()
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'view blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published(false)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        tap($entry->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['foo'] = 'foo modified in working copy';
            $copy->attributes($attrs);
        })->save();

        $this
            ->actingAs($user)
            ->postJson($entry->createRevisionUrl(), ['message' => 'Test!'])
            ->assertForbidden();
    }

    #[Test]
    public function it_creates_a_revision()
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'edit blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->published(false)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        tap($entry->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['foo'] = 'foo modified in working copy';
            $copy->attributes($attrs);
        })->save();

        $this->assertFalse($entry->published());
        $this->assertCount(0, $entry->revisions());

        $publishAt = now()->addDay()->startOfMinute();
        $this
            ->actingAs($user)
            ->post($entry->createRevisionUrl(), ['message' => 'Test!', 'publish_at' => $publishAt->toIso8601String()])
            ->assertOk();

        $entry = Entry::find($entry->id());
        $this->assertEquals([
            'blueprint' => 'test',
            'title' => 'Title',
            'foo' => 'bar',
        ], $entry->data()->all());
        $this->assertFalse($entry->published());
        $this->assertCount(1, $entry->revisions());
        $revision = $entry->latestRevision();
        $this->assertEquals([
            'published' => false,
            'slug' => 'test',
            'id' => '1',
            'date' => 1293235200, // 2010-12-25
            'data' => [
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'foo modified in working copy',
            ],
        ], $revision->attributes());
        $this->assertEquals('user-1', $revision->user()->id());
        $this->assertEquals('Test!', $revision->message());
        $this->assertEquals($publishAt->timestamp, $revision->publishAt()->timestamp);
        $this->assertEquals('revision', $revision->action());
        $this->assertTrue($entry->hasWorkingCopy());
    }

    #[Test]
    #[DataProvider('invalidPublishAtProvider')]
    public function it_validates_publish_at_when_creating_a_revision($publishAt)
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'edit blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->data(['blueprint' => 'test', 'title' => 'Title'])
            ->create();

        $this
            ->actingAs($user)
            ->postJson($entry->createRevisionUrl(), ['publish_at' => $publishAt])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('publish_at');

        $this->assertCount(0, $entry->revisions());
    }

    public static function invalidPublishAtProvider()
    {
        return [
            'not a date' => ['nope'],
            'array' => [['2030-01-01']],
            'in the past' => ['2010-12-29T11:00:00Z'],
        ];
    }

    #[Test]
    public function it_denies_restoring_a_revision_without_permission_to_edit_entry()
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'view blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('123')
            ->slug('test')
            ->collection('blog')
            ->published(false)
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        $this
            ->actingAs($user)
            ->postJson($entry->restoreRevisionUrl(), ['revision' => '1553546421'])
            ->assertForbidden();
    }

    #[Test]
    public function it_restores_a_published_entrys_working_copy_to_another_revision()
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'edit blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $revision = tap((new Revision)
            ->key('collections/blog/en/123')
            ->date(Carbon::createFromTimestamp('1553546421', config('app.timezone')))
            ->attributes([
                'published' => false,
                'slug' => 'existing-slug',
                'date' => 1246665600, // 2009-07-04
                'data' => ['foo' => 'existing foo'],
            ]))->save();

        $revision->toWorkingCopy()->save();

        $entry = EntryFactory::id('123')
            ->slug('test')
            ->collection('blog')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        $workingCopy = tap($entry->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['foo'] = 'foo modified in working copy';
            $attrs['date'] = 1482624000; // 2016-12-25
            $copy->attributes($attrs);
        });
        $workingCopy->save();

        $this->assertTrue($entry->published());
        $this->assertCount(1, $entry->revisions());
        $this->assertEquals('bar', $entry->get('foo'));
        $this->assertEquals('foo modified in working copy', $entry->fromWorkingCopy()->get('foo'));
        $this->assertEquals('2010-12-25', $entry->date()->format('Y-m-d'));
        $this->assertEquals('2016-12-25', $entry->fromWorkingCopy()->date()->format('Y-m-d'));

        $this
            ->actingAs($user)
            ->restore($entry, ['revision' => '1553546421'])
            ->assertOk()
            ->assertSessionHas('success');

        $entry = Entry::find($entry->id());
        $this->assertEquals('test', $entry->slug());
        $this->assertEquals('bar', $entry->get('foo'));
        $this->assertEquals('existing foo', $entry->fromWorkingCopy()->get('foo'));
        $this->assertEquals('2010-12-25', $entry->date()->format('Y-m-d'));
        $this->assertEquals('2009-07-04', $entry->fromWorkingCopy()->date()->format('Y-m-d'));
        $this->assertTrue($entry->published());
        $this->assertTrue($entry->hasWorkingCopy());
        $this->assertCount(1, $entry->revisions());
    }

    #[Test]
    public function it_restores_an_unpublished_entrys_contents_to_another_revision()
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'edit blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $revision = tap((new Revision)
            ->key('collections/blog/en/123')
            ->date(Carbon::createFromTimestamp('1553546421', config('app.timezone')))
            ->attributes([
                'published' => true,
                'slug' => 'existing-slug',
                'data' => ['foo' => 'existing foo'],
            ]))->save();

        $revision->toWorkingCopy()->save();

        $entry = EntryFactory::id('123')
            ->slug('test')
            ->collection('blog')
            ->published(false)
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        $this->assertFalse($entry->published());
        $this->assertCount(1, $entry->revisions());
        $this->assertEquals('bar', $entry->get('foo'));

        $this
            ->actingAs($user)
            ->restore($entry, ['revision' => '1553546421'])
            ->assertOk()
            ->assertSessionHas('success');

        $entry = Entry::find($entry->id());
        $this->assertEquals('existing-slug', $entry->slug());
        $this->assertEquals('existing foo', $entry->get('foo'));
        $this->assertFalse($entry->published()); // everything except publish state gets restored
        $this->assertCount(1, $entry->revisions());
    }

    #[Test]
    public function it_cant_restore_a_revision_that_does_not_exist()
    {
        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => ['access cp', 'edit blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $entry = EntryFactory::id('123')
            ->slug('test')
            ->collection('blog')
            ->published(false)
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        $this
            ->actingAs($user)
            ->postJson($entry->restoreRevisionUrl(), ['revision' => '1553546421'])
            ->assertNotFound();
    }

    #[Test]
    public function localized_entry_with_inherited_localizable_date_keeps_following_its_origin_when_reconstructed_from_revision()
    {
        $this->setSites([
            'en' => ['url' => 'http://localhost/', 'locale' => 'en'],
            'fr' => ['url' => 'http://localhost/fr/', 'locale' => 'fr'],
        ]);

        $this->setTestBlueprint('test', [
            'foo' => ['type' => 'text'],
            'date' => ['type' => 'date', 'localizable' => true],
        ]);
        $this->setTestRoles(['test' => ['access cp', 'publish blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $this->collection->sites(['en', 'fr'])->save();

        $origin = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->locale('en')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        $localized = EntryFactory::id('2')
            ->slug('test')
            ->collection('blog')
            ->locale('fr')
            ->origin($origin)
            ->published(true)
            ->data(['blueprint' => 'test'])
            ->create();

        $this->assertFalse($localized->hasExplicitDate());

        tap($localized->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['foo'] = 'foo modified in localized working copy';
            $copy->attributes($attrs);
        })->save();

        $this->assertNull($localized->workingCopy()->attributes()['date']);

        tap($origin->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['date'] = Carbon::parse('2020-06-15')->timestamp;
            $copy->attributes($attrs);
        })->save();

        $this
            ->actingAs($user)
            ->publish($origin, ['message' => 'Publish origin with new date'])
            ->assertOk();

        $localized = Entry::find('2');
        $this->assertFalse($localized->fromWorkingCopy()->hasExplicitDate());
        $this->assertEquals('2020-06-15', $localized->fromWorkingCopy()->date()->format('Y-m-d'));

        $this
            ->actingAs($user)
            ->publish($localized, ['message' => 'Publish localization'])
            ->assertOk();

        $localized = Entry::find('2');
        $this->assertFalse($localized->hasExplicitDate());
        $this->assertEquals('2020-06-15', $localized->date()->format('Y-m-d'));
    }

    #[Test]
    public function localized_entry_reconstructed_from_a_revision_without_a_date_drops_its_own_date()
    {
        $this->setSites([
            'en' => ['url' => 'http://localhost/', 'locale' => 'en'],
            'fr' => ['url' => 'http://localhost/fr/', 'locale' => 'fr'],
        ]);

        $this->setTestBlueprint('test', [
            'foo' => ['type' => 'text'],
            'date' => ['type' => 'date', 'localizable' => true],
        ]);

        $this->collection->sites(['en', 'fr'])->save();

        $origin = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->locale('en')
            ->published(true)
            ->date('2010-12-25')
            ->data(['blueprint' => 'test', 'title' => 'Title', 'foo' => 'bar'])
            ->create();

        $localized = EntryFactory::id('2')
            ->slug('test')
            ->collection('blog')
            ->locale('fr')
            ->origin($origin)
            ->published(true)
            ->date('2015-03-10')
            ->data(['blueprint' => 'test'])
            ->create();

        tap($localized->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['date'] = null;
            $copy->attributes($attrs);
        })->save();

        $this->assertTrue($localized->hasExplicitDate());
        $this->assertFalse($localized->fromWorkingCopy()->hasExplicitDate());
        $this->assertEquals('2010-12-25', $localized->fromWorkingCopy()->date()->format('Y-m-d'));
    }

    private function publish($entry, $payload)
    {
        return $this->post($entry->publishUrl(), $payload);
    }

    private function unpublish($entry, $payload)
    {
        return $this->post($entry->unpublishUrl(), $payload);
    }

    private function restore($entry, $payload)
    {
        return $this->post($entry->restoreRevisionUrl(), $payload);
    }

    #[Test]
    public function localized_entry_with_non_localizable_date_gets_origin_date_when_reconstructed_from_revision()
    {
        $this->setSites([
            'en' => ['url' => 'http://localhost/', 'locale' => 'en'],
            'fr' => ['url' => 'http://localhost/fr/', 'locale' => 'fr'],
        ]);

        $this->setTestBlueprint('test', [
            'foo' => ['type' => 'text'],
            'date' => ['type' => 'date', 'localizable' => false],
        ]);
        $this->setTestRoles(['test' => ['access cp', 'publish blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $this->collection->sites(['en', 'fr'])->save();

        $origin = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->locale('en')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        $localized = EntryFactory::id('2')
            ->slug('test')
            ->collection('blog')
            ->locale('fr')
            ->origin($origin)
            ->published(true)
            ->data(['blueprint' => 'test'])
            ->create();

        $this->assertEquals('2010-12-25', $origin->date()->format('Y-m-d'));
        $this->assertEquals('2010-12-25', $localized->date()->format('Y-m-d'));

        tap($localized->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['foo'] = 'foo modified in localized working copy';
            $copy->attributes($attrs);
        })->save();

        $this->assertTrue($localized->hasWorkingCopy());
        $this->assertEquals('2010-12-25', $localized->fromWorkingCopy()->date()->format('Y-m-d'));

        tap($origin->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['date'] = Carbon::parse('2020-06-15')->timestamp;
            $copy->attributes($attrs);
        })->save();

        $this
            ->actingAs($user)
            ->publish($origin, ['message' => 'Publish origin with new date'])
            ->assertOk();

        $origin = Entry::find('1');
        $this->assertEquals('2020-06-15', $origin->date()->format('Y-m-d'));

        $localized = Entry::find('2');
        $this->assertEquals('2020-06-15', $localized->date()->format('Y-m-d'));

        $this->assertEquals(
            '2020-06-15',
            $localized->fromWorkingCopy()->date()->format('Y-m-d'),
            'Localized entry reconstructed from working copy should use origin\'s current date when date field is not localizable'
        );
    }

    #[Test]
    public function localized_entry_with_localizable_date_keeps_its_own_date_when_reconstructed_from_revision()
    {
        $this->setSites([
            'en' => ['url' => 'http://localhost/', 'locale' => 'en'],
            'fr' => ['url' => 'http://localhost/fr/', 'locale' => 'fr'],
        ]);

        $this->setTestBlueprint('test', [
            'foo' => ['type' => 'text'],
            'date' => ['type' => 'date', 'localizable' => true],
        ]);
        $this->setTestRoles(['test' => ['access cp', 'publish blog entries']]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $this->collection->sites(['en', 'fr'])->save();

        $origin = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->locale('en')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Title',
                'foo' => 'bar',
            ])->create();

        $localized = EntryFactory::id('2')
            ->slug('test')
            ->collection('blog')
            ->locale('fr')
            ->origin($origin)
            ->published(true)
            ->date('2015-03-10')
            ->data(['blueprint' => 'test'])
            ->create();

        $this->assertEquals('2010-12-25', $origin->date()->format('Y-m-d'));
        $this->assertEquals('2015-03-10', $localized->date()->format('Y-m-d'));

        tap($localized->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['data']['foo'] = 'foo modified in localized working copy';
            $copy->attributes($attrs);
        })->save();

        $this->assertTrue($localized->hasWorkingCopy());
        $this->assertEquals('2015-03-10', $localized->fromWorkingCopy()->date()->format('Y-m-d'));

        tap($origin->makeWorkingCopy(), function ($copy) {
            $attrs = $copy->attributes();
            $attrs['date'] = Carbon::parse('2020-06-15')->timestamp;
            $copy->attributes($attrs);
        })->save();

        $this
            ->actingAs($user)
            ->publish($origin, ['message' => 'Publish origin with new date'])
            ->assertOk();

        $origin = Entry::find('1');
        $this->assertEquals('2020-06-15', $origin->date()->format('Y-m-d'));

        $localized = Entry::find('2');
        $this->assertEquals('2015-03-10', $localized->date()->format('Y-m-d'));

        $this->assertEquals(
            '2015-03-10',
            $localized->fromWorkingCopy()->date()->format('Y-m-d'),
            'Localized entry reconstructed from working copy should keep its own date when date field is localizable'
        );
    }

    #[Test]
    public function revision_localizations_only_includes_authorized_sites()
    {
        $this->setSites([
            'en' => ['url' => 'http://localhost/', 'locale' => 'en'],
            'fr' => ['url' => 'http://localhost/fr/', 'locale' => 'fr'],
            'de' => ['url' => 'http://localhost/de/', 'locale' => 'de'],
        ]);

        $this->setTestBlueprint('test', ['foo' => ['type' => 'text']]);
        $this->setTestRoles(['test' => [
            'access cp',
            'view blog entries',
            'access en site',
            'access fr site',
            // Note: no 'access de site' permission
        ]]);
        $user = User::make()->id('user-1')->assignRole('test')->save();

        $this->collection->sites(['en', 'fr', 'de'])->save();

        $entry = EntryFactory::id('1')
            ->slug('test')
            ->collection('blog')
            ->locale('en')
            ->published(true)
            ->date('2010-12-25')
            ->data([
                'blueprint' => 'test',
                'title' => 'Original title',
                'foo' => 'bar',
            ])->create();

        $revision = tap($entry->makeRevision(), function ($copy) {
            $copy->message('Revision one');
            $copy->date(Carbon::parse('2017-02-01'));
        });
        $revision->save();

        $response = $this
            ->actingAs($user)
            ->getJson($entry->revisionsUrl().'/'.$revision->date()->timestamp)
            ->assertOk();

        $localizations = $response->json('localizations');

        // User should only see en and fr sites, not de
        $this->assertCount(2, $localizations);
        $this->assertEquals(['en', 'fr'], array_column($localizations, 'handle'));
    }

    #[Test]
    public function it_deletes_revisions_and_the_working_copy_when_the_entry_is_deleted()
    {
        Event::fake([RevisionDeleted::class]);

        [$entry, $revisions, $workingCopy] = $this->entryWithRevisions('1');

        $this->assertRevisionFilesExist($entry, $revisions, $workingCopy);

        $entry->delete();

        $this->assertRevisionFilesAreGone($entry, $revisions, $workingCopy);
        $this->assertCount(0, $entry->revisions());
        $this->assertNull($entry->workingCopy());
        Event::assertDispatchedTimes(RevisionDeleted::class, 3);
    }

    #[Test]
    public function it_leaves_revisions_belonging_to_other_entries()
    {
        [$entry, $revisions, $workingCopy] = $this->entryWithRevisions('1');
        [$other, $otherRevisions, $otherWorkingCopy] = $this->entryWithRevisions('2');

        $entry->delete();

        $this->assertRevisionFilesAreGone($entry, $revisions, $workingCopy);
        $this->assertRevisionFilesExist($other, $otherRevisions, $otherWorkingCopy);
        $this->assertCount(2, $other->revisions());
        $this->assertNotNull($other->workingCopy());
    }

    #[Test]
    public function it_keeps_revisions_when_entry_deletion_is_cancelled()
    {
        Event::fake([RevisionDeleted::class]);

        Event::listen(EntryDeleting::class, function () {
            return false;
        });

        [$entry, $revisions, $workingCopy] = $this->entryWithRevisions('1');

        $this->assertFalse($entry->delete());

        $this->assertRevisionFilesExist($entry, $revisions, $workingCopy);
        $this->assertCount(2, $entry->revisions());
        $this->assertNotNull($entry->workingCopy());
        Event::assertNotDispatched(RevisionDeleted::class);
    }

    #[Test]
    public function it_deletes_revisions_when_the_entry_is_deleted_quietly()
    {
        Event::fake([EntryDeleted::class, RevisionDeleted::class]);

        [$entry, $revisions, $workingCopy] = $this->entryWithRevisions('1');

        $entry->deleteQuietly();

        $this->assertRevisionFilesAreGone($entry, $revisions, $workingCopy);
        Event::assertNotDispatched(EntryDeleted::class);
        Event::assertNotDispatched(RevisionDeleted::class);
    }

    #[Test]
    public function it_commits_the_entry_deletion_rather_than_its_revisions()
    {
        [$entry] = $this->entryWithRevisions('1');

        config(['statamic.git.enabled' => true, 'statamic.git.automatic' => true]);
        Queue::fake();

        $entry->delete();

        Queue::assertPushed(CommitJob::class, 1);
        Queue::assertPushed(CommitJob::class, fn ($job) => $job->message === 'Entry deleted');
    }

    #[Test]
    public function it_deletes_revisions_from_a_custom_revisions_path()
    {
        $custom = Path::tidy($this->dir.'/revisions');

        config(['statamic.revisions.path' => $custom]);

        Stache::store('revisions')->directory(config('statamic.revisions.path'));

        [$entry, $revisions, $workingCopy] = $this->entryWithRevisions('1');

        $this->assertStringStartsWith($custom, $revisions[0]->path());
        $this->assertRevisionFilesExist($entry, $revisions, $workingCopy);

        $entry->delete();

        $this->assertRevisionFilesAreGone($entry, $revisions, $workingCopy);
        $this->assertFileDoesNotExist($this->fakeStacheDirectory.'/revisions/collections/blog/en/1');
    }

    private function entryWithRevisions(string $id): array
    {
        $entry = EntryFactory::id($id)
            ->slug('entry-'.$id)
            ->collection('blog')
            ->date('2010-12-25')
            ->data(['title' => 'Title '.$id])
            ->create();

        $revisions = collect([
            $entry->makeRevision()->message('Revision one')->date(Carbon::parse('2017-02-01')),
            $entry->makeRevision()->message('Revision two')->date(Carbon::parse('2017-02-03')),
        ]);

        $revisions->each->save();

        $workingCopy = $entry->makeWorkingCopy();
        $workingCopy->save();

        return [$entry, $revisions->all(), $workingCopy];
    }

    private function assertRevisionFilesExist($entry, array $revisions, Revision $workingCopy): void
    {
        foreach ($revisions as $revision) {
            $this->assertFileExists($revision->path());
        }

        $this->assertFileExists($workingCopy->path());
        $this->assertDirectoryExists($this->revisionDirectory($entry));
    }

    private function assertRevisionFilesAreGone($entry, array $revisions, Revision $workingCopy): void
    {
        foreach ($revisions as $revision) {
            $this->assertFileDoesNotExist($revision->path());
        }

        $this->assertFileDoesNotExist($workingCopy->path());
        $this->assertDirectoryDoesNotExist($this->revisionDirectory($entry));
    }

    private function revisionDirectory($entry): string
    {
        return Revisions::directory().'/collections/blog/en/'.$entry->id();
    }

    private function setTestBlueprint($handle, $fields)
    {
        $blueprint = Blueprint::makeFromFields($fields)->setHandle($handle);

        BlueprintRepository::partialMock();
        BlueprintRepository::shouldReceive('find')->with('test')->andReturn($blueprint);
        BlueprintRepository::shouldReceive('in')->with('collections/blog')->andReturn(collect(['test' => $blueprint]));
    }
}
