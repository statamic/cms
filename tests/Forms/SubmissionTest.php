<?php

namespace Tests\Forms;

use Carbon\Carbon;
use Facades\Statamic\Console\Processes\Composer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Events\SubmissionCreated;
use Statamic\Events\SubmissionCreating;
use Statamic\Events\SubmissionDeleted;
use Statamic\Events\SubmissionFinalized;
use Statamic\Events\SubmissionSaved;
use Statamic\Events\SubmissionSaving;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection as CollectionFacade;
use Statamic\Facades\File;
use Statamic\Facades\Form;
use Statamic\Facades\FormSubmission;
use Statamic\Facades\Site;
use Statamic\Facades\YAML;
use Statamic\Forms\Connectors\Webhooks\SendWebhook;
use Statamic\Forms\CreateAssetsFromFileUploads;
use Statamic\Forms\DeleteTemporaryFiles;
use Statamic\Forms\SendEmail;
use Statamic\Forms\SendEmails;
use Tests\Factories\EntryFactory;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    #[Test]
    public function the_id_is_generated_the_first_time_but_can_be_overridden()
    {
        $submission = Form::make('test')->makeSubmission();

        $this->assertNotNull($id = $submission->id());
        $this->assertEquals($id, $submission->id());
        $this->assertEquals($id, $submission->id());

        $submission->id('123');

        $this->assertEquals('123', $submission->id());
    }

    #[Test]
    public function generated_ids_dont_have_commas()
    {
        // this test becomes unnecessary if we ever move away from using microtime for ids.

        // Set the locale and reset it after.
        $originalLocale = setlocale(LC_TIME, 0);
        setlocale(LC_TIME, 'de_DE');

        $submission = Form::make('test')->makeSubmission();

        $this->assertStringNotContainsString(',', $submission->id());

        setlocale(LC_TIME, $originalLocale);
    }

    #[Test]
    #[DataProvider('utcProvider')]
    public function the_date_is_utc($tz)
    {
        config(['app.timezone' => $tz]);

        Carbon::setTestNow(Carbon::parse('2025-03-12 02:13:25', 'UTC'));

        $submission = Form::make('test')->makeSubmission();

        $this->assertEquals(0, $submission->date()->offset);
        $this->assertEquals('2025-03-12T02:13:25+00:00', $submission->date()->toIso8601String());
    }

    public static function utcProvider()
    {
        return [
            'utc' => ['UTC'],
            'not utc' => ['America/New_York'],
        ];
    }

    #[Test]
    public function it_sets_and_gets_data()
    {
        $form = Form::make('test')
            ->formFields([
                'sections' => [
                    [
                        'fields' => [
                            ['handle' => 'foo', 'field' => ['type' => 'short_answer']],
                        ],
                    ],
                ],
            ]);

        $submission = $form->makeSubmission();

        $this->assertInstanceOf(Collection::class, $data = $submission->data());
        $this->assertEquals([], $data->all());
        $this->assertFalse($submission->has('foo'));
        $this->assertNull($submission->get('foo'));
        $this->assertNull($submission->foo);
        $this->assertFalse($submission->has('hello'));
        $this->assertNull($submission->get('hello'));
        $this->assertNull($submission->hello);

        $return = $submission->set('hello', 'world');

        $this->assertInstanceOf(Collection::class, $data = $submission->data());
        $this->assertEquals(['hello' => 'world'], $data->all());
        $this->assertEquals($submission, $return);
        $this->assertFalse($submission->has('foo'));
        $this->assertNull($submission->get('foo'));
        $this->assertNull($submission->foo);
        $this->assertTrue($submission->has('hello'));
        $this->assertEquals('world', $submission->get('hello'));
        $this->assertEquals('world', $submission->hello);

        $return = $submission->data(['foo' => 'bar', 'baz' => 'qux']);

        $this->assertEquals($submission, $return);
        $this->assertInstanceOf(Collection::class, $data = $submission->data());
        $this->assertEquals(['foo' => 'bar', 'baz' => 'qux'], $data->all());
        $this->assertTrue($submission->has('foo'));
        $this->assertEquals('bar', $submission->get('foo'));
        $this->assertEquals('bar', $submission->foo);
        $this->assertFalse($submission->has('hello'));
        $this->assertNull($submission->get('hello'));
        $this->assertNull($submission->hello);
    }

    #[Test]
    public function get_returns_the_fallback_for_null_values()
    {
        $form = tap(Form::make('contact_us'))->save();

        $submission = $form->makeSubmission()->data(['name' => null])->set('_site', null);

        $this->assertEquals('fallback', $submission->get('name', 'fallback'));
        $this->assertEquals('fallback', $submission->get('_site', 'fallback'));
    }

    #[Test]
    public function it_gets_values_without_internal_keys()
    {
        $form = tap(Form::make('contact_us'))->save();

        $submission = $form->makeSubmission()
            ->data(['name' => 'Olaf', 'email' => 'olaf@example.com', '_fake' => true])
            ->asPartial()
            ->site('en');

        $this->assertInstanceOf(Collection::class, $submission->values());
        $this->assertEquals(['name' => 'Olaf', 'email' => 'olaf@example.com'], $submission->values()->all());
        $this->assertEquals(['name' => 'Olaf', 'email' => 'olaf@example.com'], $submission->data()->all());
        $this->assertEquals([
            'name' => 'Olaf',
            'email' => 'olaf@example.com',
            '_fake' => true,
            '_partial' => true,
            '_site' => 'en',
        ], $submission->fileData());
    }

    #[Test]
    public function data_remains_the_live_collection_without_internal_keys()
    {
        $form = tap(Form::make('contact_us'))->save();

        $submission = $form->makeSubmission()->asPartial();
        $submission->data()->put('name', 'Olaf');

        $this->assertEquals(['name' => 'Olaf'], $submission->values()->all());
        $this->assertEquals(['name' => 'Olaf'], $submission->data()->all());
        $this->assertEquals(['name' => 'Olaf', '_partial' => true], $submission->fileData());
        $this->assertTrue($submission->get('_partial'));
        $this->assertTrue($submission->has('_partial'));
    }

    #[Test]
    public function internal_keys_are_stored_but_kept_out_of_the_data_listeners_see()
    {
        $form = tap(Form::make('contact_us'))->save();

        $seen = null;
        Event::listen(SubmissionSaved::class, function ($event) use (&$seen) {
            $seen = $event->submission->data()->all();
        });

        $submission = tap($form->makeSubmission()->data(['name' => 'Olaf'])->asPartial()->site('en')->markAsSpam())->save();

        $this->assertEquals(['name' => 'Olaf'], $seen);

        $stored = YAML::parse(File::get($submission->path()));
        $this->assertEquals('Olaf', $stored['name']);
        $this->assertTrue($stored['_partial']);
        $this->assertEquals('en', $stored['_site']);
        $this->assertArrayHasKey('_marked_spam_at', $stored);

        $fresh = $form->submission($submission->id());
        $this->assertEquals(['name' => 'Olaf'], $fresh->data()->all());
        $this->assertTrue($fresh->isSpam());
        $this->assertEquals('en', $fresh->site()->handle());
    }

    #[Test]
    public function setting_data_preserves_the_partial_spam_site_and_fake_keys()
    {
        $form = tap(Form::make('contact_us'))->save();

        $submission = $form->makeSubmission()->asPartial()->markAsSpam()->site('fr')->set('_fake', true);

        $submission->data(['foo' => 'bar']);

        $this->assertEquals('bar', $submission->get('foo'));
        $this->assertTrue($submission->get('_partial'));
        $this->assertTrue($submission->isSpam());
        $this->assertEquals('fr', $submission->get('_site'));
        $this->assertTrue($submission->get('_fake'));
    }

    #[Test]
    public function marking_as_spam_stores_a_timestamp_once()
    {
        $form = tap(Form::make('contact_us'))->save();
        $submission = $form->makeSubmission();

        Carbon::setTestNow('2025-05-01 12:00:00');
        $submission->markAsSpam();
        $timestamp = Carbon::now()->timestamp;

        $this->assertSame($timestamp, $submission->get('_marked_spam_at'));
        $this->assertTrue($submission->isSpam());

        Carbon::setTestNow('2025-05-05 12:00:00');
        $submission->markAsSpam();
        $submission->data(['foo' => 'bar']);
        $submission->save();

        $this->assertSame($timestamp, $submission->get('_marked_spam_at'));
    }

    #[Test]
    public function marking_as_not_spam_removes_the_timestamp_and_remarking_gets_a_new_one()
    {
        $form = tap(Form::make('contact_us'))->save();

        Carbon::setTestNow('2025-05-01 12:00:00');
        $submission = $form->makeSubmission()->markAsSpam();

        $submission->markAsNotSpam();

        $this->assertFalse($submission->has('_marked_spam_at'));
        $this->assertFalse($submission->isSpam());

        Carbon::setTestNow('2025-05-05 12:00:00');
        $submission->markAsSpam();

        $this->assertSame(Carbon::now()->timestamp, $submission->get('_marked_spam_at'));
    }

    #[Test]
    public function setting_data_with_partial_or_site_in_the_payload_overrides_them()
    {
        $form = tap(Form::make('contact_us'))->save();

        $submission = $form->makeSubmission()->asPartial()->site('fr');

        $submission->data(['foo' => 'bar', '_partial' => false, '_site' => 'de']);

        $this->assertFalse($submission->isPartial());
        $this->assertEquals('de', $submission->get('_site'));
    }

    #[Test]
    public function setting_data_preserves_the_entry_key()
    {
        $form = tap(Form::make('contact_us'))->save();

        $submission = $form->makeSubmission()->set('_entry', 'event-1');

        $submission->data(['foo' => 'bar']);

        $this->assertEquals('bar', $submission->get('foo'));
        $this->assertEquals('event-1', $submission->get('_entry'));
    }

    #[Test]
    public function the_entry_is_included_in_to_array()
    {
        $form = tap(Form::make('contact_us')->formFields([
            'sections' => [['fields' => [
                ['handle' => 'name', 'field' => ['type' => 'text']],
            ]]],
        ]))->save();

        $submission = $form->makeSubmission()->data(['name' => 'San Holo']);

        $this->assertArrayNotHasKey('entry', $submission->toArray());

        $submission->set('_entry', 'event-1');

        $this->assertEquals('event-1', $submission->toArray()['entry']);
    }

    #[Test]
    public function the_entry_is_augmented_to_the_entry_object()
    {
        $entry = (new EntryFactory)->collection('events')->id('event-1')->slug('event-one')->create();

        $form = tap(Form::make('contact_us')->formFields([
            'sections' => [['fields' => [
                ['handle' => 'name', 'field' => ['type' => 'text']],
            ]]],
        ]))->save();

        $submission = $form->makeSubmission()->data(['name' => 'San Holo'])->set('_entry', 'event-1');

        $this->assertEquals($entry->id(), $submission->entry()->id());
        $this->assertEquals($entry->id(), $submission->augmentedArrayData()['entry']->id());
    }

    #[Test]
    public function the_entry_is_augmented_to_the_localization_for_the_submissions_site()
    {
        $this->setSites([
            'en' => ['locale' => 'en_US', 'url' => '/'],
            'fr' => ['locale' => 'fr_FR', 'url' => '/fr/'],
        ]);

        CollectionFacade::make('events')->sites(['en', 'fr'])->routes('/events/{slug}')->save();
        (new EntryFactory)->collection('events')->id('event-1')->locale('en')->slug('event-one')->data(['title' => 'Event One'])->create();
        (new EntryFactory)->collection('events')->id('event-1-fr')->locale('fr')->origin('event-1')->slug('evenement-un')->data(['title' => 'Événement Un'])->create();

        $form = tap(Form::make('contact_us')->formFields(['sections' => []]))->save();

        $submission = $form->makeSubmission()->set('_entry', 'event-1')->site('fr');

        $entry = $submission->augmentedArrayData()['entry'];
        $this->assertEquals('event-1-fr', $entry->id());
        $this->assertEquals('Événement Un', $entry->get('title'));
        $this->assertEquals('/fr/events/evenement-un', $entry->url());
        $this->assertEquals('event-1', $submission->entry()->id());
        $this->assertEquals('event-1', $submission->toArray()['entry']);
    }

    #[Test]
    public function the_entry_is_augmented_to_the_root_when_it_isnt_localized_into_the_submissions_site()
    {
        $this->setSites([
            'en' => ['locale' => 'en_US', 'url' => '/'],
            'fr' => ['locale' => 'fr_FR', 'url' => '/fr/'],
        ]);

        CollectionFacade::make('events')->sites(['en', 'fr'])->routes('/events/{slug}')->save();
        (new EntryFactory)->collection('events')->id('event-1')->locale('en')->slug('event-one')->create();

        $form = tap(Form::make('contact_us')->formFields(['sections' => []]))->save();

        $submission = $form->makeSubmission()->set('_entry', 'event-1')->site('fr');

        $this->assertEquals('event-1', $submission->augmentedArrayData()['entry']->id());
    }

    #[Test]
    public function the_entry_is_only_resolved_when_it_is_used()
    {
        $form = tap(Form::make('contact_us')->formFields([
            'sections' => [['fields' => [
                ['handle' => 'name', 'field' => ['type' => 'text']],
            ]]],
        ]))->save();

        $submission = $form->makeSubmission()->data(['name' => 'San Holo'])->set('_entry', 'event-1');

        $augmented = $submission->augmented();
        $this->assertEquals('San Holo', $augmented->get('name')->value());

        (new EntryFactory)->collection('events')->id('event-1')->slug('event-one')->create();

        $this->assertEquals('event-1', $augmented->get('entry')->value()->id());
    }

    #[Test]
    public function the_attached_entry_replaces_a_form_field_named_entry()
    {
        (new EntryFactory)->collection('events')->id('event-1')->slug('event-one')->create();

        $form = tap(Form::make('contact_us')->formFields([
            'sections' => [['fields' => [
                ['handle' => 'entry', 'field' => ['type' => 'text']],
            ]]],
        ]))->save();

        $submission = $form->makeSubmission()->data(['entry' => 'Raffle ticket'])->set('_entry', 'event-1');

        $this->assertEquals('event-1', $submission->entry()->id());
        $this->assertEquals('event-1', $submission->toArray()['entry']);
        $this->assertEquals('event-1', $submission->augmentedArrayData()['entry']->id());
    }

    #[Test]
    public function a_form_field_named_entry_is_kept_without_an_attached_entry()
    {
        $form = tap(Form::make('contact_us')->formFields([
            'sections' => [['fields' => [
                ['handle' => 'entry', 'field' => ['type' => 'text']],
            ]]],
        ]))->save();

        $submission = $form->makeSubmission()->data(['entry' => 'Raffle ticket']);

        $this->assertEquals('Raffle ticket', $submission->toArray()['entry']);
        $this->assertEquals('Raffle ticket', $submission->augmentedArrayData()['entry']);
    }

    #[Test]
    public function it_saves_a_submission()
    {
        Event::fake();

        $form = Form::make('contact_us');
        $form->save();

        $submission = $form->makeSubmission();
        $submission->save();

        $this->assertEquals('contact_us', $submission->form()->handle());

        Event::assertDispatched(SubmissionSaving::class, function ($event) use ($submission) {
            return $event->submission === $submission;
        });

        Event::assertDispatched(SubmissionCreating::class, function ($event) use ($submission) {
            return $event->submission === $submission;
        });

        Event::assertDispatched(SubmissionCreated::class, function ($event) use ($submission) {
            return $event->submission === $submission;
        });

        Event::assertDispatched(SubmissionSaved::class, function ($event) use ($submission) {
            return $event->submission === $submission;
        });
    }

    #[Test]
    public function it_dispatches_submission_created_only_once()
    {
        Event::fake();

        $form = Form::make('contact_us');
        $form->save();

        $submission = $form->makeSubmission();

        $submission->save();
        $submission->save();
        $submission->save();

        Event::assertDispatched(SubmissionSaving::class, 3);
        Event::assertDispatched(SubmissionCreated::class, 1);
    }

    #[Test]
    public function it_saves_quietly()
    {
        Event::fake();

        $form = Form::make('contact_us');
        $form->save();

        $submission = $form->makeSubmission();
        $submission->saveQuietly();

        Event::assertNotDispatched(SubmissionSaving::class);
        Event::assertNotDispatched(SubmissionSaved::class);
        Event::assertNotDispatched(SubmissionCreated::class);
        Event::assertNotDispatched(SubmissionCreating::class);
    }

    #[Test]
    public function if_creating_event_returns_false_the_submission_doesnt_save()
    {
        Event::fake([SubmissionCreated::class]);

        Event::listen(SubmissionCreating::class, function () {
            return false;
        });

        $form = Form::make('contact_us');
        $form->save();

        $submission = $form->makeSubmission();
        $return = $submission->save();

        $this->assertFalse($return);
        Event::assertNotDispatched(SubmissionCreated::class);
    }

    #[Test]
    public function if_saving_event_returns_false_the_submission_doesnt_save()
    {
        Event::fake([SubmissionSaved::class]);

        Event::listen(SubmissionSaving::class, function () {
            return false;
        });

        $form = Form::make('contact_us');
        $form->save();

        $submission = $form->makeSubmission();
        $submission->save();

        Event::assertNotDispatched(SubmissionSaved::class);
    }

    #[Test]
    public function it_deletes_quietly()
    {
        Event::fake();

        $form = Form::make('contact_us');
        $form->save();

        $submission = $form->makeSubmission();
        $return = $submission->deleteQuietly();

        Event::assertNotDispatched(SubmissionDeleted::class);

        $this->assertTrue($return);
    }

    #[Test]
    public function deleting_dispatches_delete_temporary_files()
    {
        Bus::fake();

        $form = tap(Form::make('contact_us'))->save();
        $submission = tap($form->makeSubmission())->save();

        $submission->delete();

        Bus::assertDispatchedSync(DeleteTemporaryFiles::class);
    }

    #[Test]
    public function deleting_quietly_does_not_dispatch_delete_temporary_files()
    {
        Bus::fake();

        $form = tap(Form::make('contact_us'))->save();
        $submission = tap($form->makeSubmission())->save();

        $submission->deleteQuietly();

        Bus::assertNotDispatched(DeleteTemporaryFiles::class);
    }

    #[Test]
    public function it_determines_its_status()
    {
        $form = tap(Form::make('contact_us'))->save();

        $submitted = $form->makeSubmission();
        $this->assertFalse($submitted->isPartial());
        $this->assertEquals('finalized', $submitted->status());

        $partial = $form->makeSubmission()->asPartial();
        $this->assertTrue($partial->isPartial());
        $this->assertEquals('partial', $partial->status());

        $spam = $form->makeSubmission()->markAsSpam();
        $this->assertTrue($spam->isSpam());
        $this->assertEquals('spam', $spam->status());

        // Submissions caught by spam protection keep their raw partial
        // key, but report as spam rather than partial.
        $partialSpam = $form->makeSubmission()->asPartial()->markAsSpam();
        $this->assertFalse($partialSpam->isPartial());
        $this->assertEquals('spam', $partialSpam->status());

        $notSpam = $spam->markAsNotSpam();
        $this->assertFalse($notSpam->isSpam());
        $this->assertEquals('finalized', $notSpam->status());
    }

    #[Test]
    public function the_status_is_not_queryable()
    {
        $form = tap(Form::make('contact_us'))->save();

        $partial = $form->makeSubmission()->asPartial();
        $finalized = $form->makeSubmission();

        // It's derived and display-only, so it resolves to null for query purposes.
        $this->assertEquals('partial', $partial->status());
        $this->assertNull($partial->getQueryableValue('status'));

        $this->assertEquals('finalized', $finalized->status());
        $this->assertNull($finalized->getQueryableValue('status'));
    }

    #[Test]
    public function it_gets_and_sets_the_site()
    {
        $this->setSites([
            'en' => ['url' => '/'],
            'fr' => ['url' => '/fr'],
        ]);

        $form = tap(Form::make('contact_us'))->save();
        $submission = $form->makeSubmission();

        // A missing site falls back to the default.
        $this->assertEquals('en', $submission->site()->handle());

        // It can be set by handle, storing the handle in the data.
        $return = $submission->site('fr');
        $this->assertSame($submission, $return);
        $this->assertEquals('fr', $submission->get('_site'));
        $this->assertEquals('fr', $submission->site()->handle());

        // It can be set with a Site instance, which also stores the handle.
        $submission->site(Site::get('en'));
        $this->assertEquals('en', $submission->get('_site'));
        $this->assertEquals('en', $submission->site()->handle());

        // An invalid handle falls back to the default.
        $submission->set('_site', 'nonexistent');
        $this->assertEquals('en', $submission->site()->handle());
    }

    #[Test]
    public function saving_a_partial_submission_doesnt_dispatch_the_creation_events()
    {
        Event::fake();

        $form = tap(Form::make('contact_us'))->save();

        $submission = $form->makeSubmission()->asPartial();
        $submission->save();

        // The creation events mean a complete submission arrived, so they wait for finalize.
        Event::assertNotDispatched(SubmissionCreating::class);
        Event::assertNotDispatched(SubmissionCreated::class);
        Event::assertDispatched(SubmissionSaving::class);
        Event::assertDispatched(SubmissionSaved::class);
    }

    #[Test]
    public function created_event_is_not_dispatched_again_when_removing_the_partial_key()
    {
        $form = tap(Form::make('contact_us'))->save();

        $submission = $form->makeSubmission()->asPartial();
        $submission->save();

        Event::fake();

        // The created event only fires on finalize. Removing the partial key and
        // saving again isn't finalizing, and the record exists, so it doesn't fire.
        $submission->remove('_partial');
        $submission->save();

        Event::assertNotDispatched(SubmissionCreating::class);
        Event::assertNotDispatched(SubmissionCreated::class);
        Event::assertDispatched(SubmissionSaved::class);
    }

    #[Test]
    public function finalizing_a_new_submission_dispatches_created_and_finalized_events_once()
    {
        Bus::fake();
        Event::fake([SubmissionCreated::class, SubmissionFinalized::class]);

        $form = tap(Form::make('contact_us'))->save();
        $submission = $form->makeSubmission()->asPartial();

        $submission->finalize();

        Event::assertDispatched(SubmissionCreated::class, 1);
        Event::assertDispatched(SubmissionFinalized::class, 1);
        Bus::assertDispatched(CreateAssetsFromFileUploads::class, 1);

        $this->assertNotNull($form->submission($submission->id()));
    }

    #[Test]
    public function finalizing_dispatches_each_connection_job_independently()
    {
        Bus::fake();

        $form = tap(Form::make('contact_us')->connections([
            'email' => [['to' => 'test@example.com'], ['to' => 'test2@example.com']],
            'webhook' => [['url' => 'https://example.com/webhook'], ['url' => 'https://example.com/webhook2']],
        ])->formFields([
            'fields' => [
                ['handle' => 'document', 'field' => ['type' => 'form_upload', 'store' => false]],
            ],
        ]))->save();

        $form->makeSubmission()->asPartial()->finalize();

        Bus::assertDispatchedSync(CreateAssetsFromFileUploads::class);
        Bus::assertDispatchedTimes(SendEmail::class, 2);
        Bus::assertDispatchedTimes(SendWebhook::class, 2);
        Bus::assertDispatchedWithoutChain(SendEmail::class);
        Bus::assertDispatchedWithoutChain(SendWebhook::class);
        Bus::assertNotDispatched(SendEmails::class);

        // Cleanup waits for the connection jobs to count down.
        Bus::assertNotDispatched(DeleteTemporaryFiles::class);
    }

    #[Test]
    #[DataProvider('connectionOverrideProvider')]
    public function finalizing_resolves_the_entrys_connection_override($formInstances, string $expectedUrl)
    {
        Bus::fake();
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

        $form = tap(Form::make('contact_us')->data(['unique_instances' => true, 'unique_instances_collections' => ['events']])->connections([
            'webhook' => [['url' => 'https://example.com/form-webhook']],
        ]))->save();

        Blueprint::make('event')->setNamespace('collections.events')->setContents(['fields' => [
            ['handle' => 'form_instances', 'field' => ['type' => 'form_instances']],
        ]])->save();

        (new EntryFactory)->collection('events')->id('event-1')->slug('event-1')->data([
            'form_instances' => $formInstances,
        ])->create();

        $form->makeSubmission()->set('_entry', 'event-1')->asPartial()->finalize();

        Bus::assertDispatchedTimes(SendWebhook::class, 1);
        Bus::assertDispatched(SendWebhook::class, fn (SendWebhook $job) => $job->config['url'] === $expectedUrl);
    }

    #[Test]
    public function finalizing_dispatches_no_connections_when_the_entry_overrides_them_to_none()
    {
        Bus::fake();
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

        $form = tap(Form::make('contact_us')->data(['unique_instances' => true, 'unique_instances_collections' => ['events']])->connections([
            'webhook' => [['url' => 'https://example.com/form-webhook']],
        ]))->save();

        Blueprint::make('event')->setNamespace('collections.events')->setContents(['fields' => [
            ['handle' => 'form_instances', 'field' => ['type' => 'form_instances']],
        ]])->save();

        (new EntryFactory)->collection('events')->id('event-1')->slug('event-1')->data([
            'form_instances' => ['contact_us' => ['connections' => []]],
        ])->create();

        $form->makeSubmission()->set('_entry', 'event-1')->asPartial()->finalize();

        Bus::assertNotDispatched(SendWebhook::class);
    }

    public static function connectionOverrideProvider(): array
    {
        return [
            'entry overrides the connection' => [
                ['contact_us' => [
                    'connections' => ['webhook' => [['url' => 'https://example.com/entry-webhook']]],
                ]],
                'https://example.com/entry-webhook',
            ],
            'entry has no override' => [
                ['contact_us' => []],
                'https://example.com/form-webhook',
            ],
        ];
    }

    #[Test]
    public function finalizing_with_uploads_but_no_connection_jobs_dispatches_the_cleanup_immediately()
    {
        Bus::fake();

        $form = tap(Form::make('contact_us')->formFields([
            'fields' => [
                ['handle' => 'document', 'field' => ['type' => 'form_upload', 'store' => false]],
            ],
        ]))->save();

        $form->makeSubmission()->asPartial()->finalize();

        Bus::assertDispatched(DeleteTemporaryFiles::class);
    }

    #[Test]
    public function finalizing_without_connections_or_uploads_doesnt_dispatch_anything()
    {
        Queue::fake();

        $form = tap(Form::make('contact_us'))->save();

        $form->makeSubmission()->asPartial()->finalize();

        Queue::assertNothingPushed();
    }

    #[Test]
    public function finalizing_a_partial_submission_removes_the_status_key_and_dispatches_events()
    {
        Bus::fake();
        Event::fake([SubmissionCreated::class, SubmissionFinalized::class]);

        $form = tap(Form::make('contact_us'))->save();
        $submission = tap($form->makeSubmission()->asPartial())->save();

        $submission->finalize();

        $this->assertFalse($submission->isPartial());

        // Saving the partial didn't fire the created event, so finalizing it fires it once.
        Event::assertDispatched(SubmissionCreated::class, 1);
        Event::assertDispatched(SubmissionFinalized::class, 1);
        Bus::assertDispatched(CreateAssetsFromFileUploads::class, 1);
    }

    #[Test]
    public function saving_or_finalizing_an_already_finalized_submission_doesnt_dispatch_the_created_event_again()
    {
        Bus::fake();

        $form = tap(Form::make('contact_us'))->save();
        $submission = tap($form->makeSubmission()->asPartial())->save();
        $submission->finalize();

        Event::fake([SubmissionCreated::class]);

        $submission->save();
        $submission->finalize();
        $submission->save();

        Event::assertNotDispatched(SubmissionCreated::class);
    }

    #[Test]
    public function finalizing_a_submission_for_a_non_storing_form_still_dispatches_the_created_event()
    {
        Bus::fake();
        Event::fake([SubmissionCreated::class, SubmissionFinalized::class]);

        $form = tap(Form::make('contact_us')->store(false))->save();
        $submission = $form->makeSubmission()->asPartial();

        $submission->finalize();

        Event::assertDispatched(SubmissionCreated::class, 1);
        Event::assertDispatched(SubmissionFinalized::class, 1);
        Bus::assertDispatched(CreateAssetsFromFileUploads::class, 1);
        $this->assertNull($form->submission($submission->id()));
    }

    #[Test]
    public function finalizing_a_submission_for_a_non_storing_form_deletes_it()
    {
        Bus::fake();
        Event::fake([SubmissionCreated::class, SubmissionFinalized::class, SubmissionDeleted::class]);

        $form = tap(Form::make('contact_us')->store(false))->save();

        $submission = tap($form->makeSubmission()->asPartial())->save();
        $this->assertNotNull($form->submission($submission->id()));

        $submission->finalize();

        $this->assertNull($form->submission($submission->id()));

        Event::assertDispatched(SubmissionCreated::class, 1);
        Event::assertDispatched(SubmissionFinalized::class, 1);
        Bus::assertDispatched(CreateAssetsFromFileUploads::class, 1);
        Event::assertNotDispatched(SubmissionDeleted::class);
    }

    #[Test]
    public function finalizing_is_idempotent()
    {
        Bus::fake();
        Event::fake([SubmissionFinalized::class]);

        $form = tap(Form::make('contact_us'))->save();
        $submission = $form->makeSubmission()->asPartial();

        $submission->finalize();
        $submission->finalize();

        // The second call is a no-op because the submission is no longer partial.
        Event::assertDispatched(SubmissionFinalized::class, 1);
        Bus::assertDispatched(CreateAssetsFromFileUploads::class, 1);
    }

    #[Test]
    public function it_clones_internal_collections()
    {
        $form = Form::make('contact_us');
        $form->save();
        $submission = $form->makeSubmission();
        $submission->set('foo', 'A');
        $submission->setSupplement('bar', 'A');

        $clone = clone $submission;
        $clone->set('foo', 'B');
        $clone->setSupplement('bar', 'B');

        $this->assertEquals('A', $submission->get('foo'));
        $this->assertEquals('B', $clone->get('foo'));

        $this->assertEquals('A', $submission->getSupplement('bar'));
        $this->assertEquals('B', $clone->getSupplement('bar'));
    }

    #[Test]
    public function deleting_the_form_deletes_partial_submissions_too()
    {
        $form = tap(Form::make('contact_us'))->save();
        $finalized = tap($form->makeSubmission())->save();
        $partial = tap($form->makeSubmission()->asPartial())->save();

        $form->delete();

        $this->assertNull(FormSubmission::find($finalized->id()));
        $this->assertNull(FormSubmission::find($partial->id()));
    }
}
