<?php

namespace Tests\Forms;

use Facades\Statamic\Console\Processes\Composer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Actions\MarkAsNotSpam;
use Statamic\Events\FormSubmitted;
use Statamic\Events\SubmissionCreated;
use Statamic\Events\SubmissionCreating;
use Statamic\Events\SubmissionFinalized;
use Statamic\Events\SubmissionSaved;
use Statamic\Events\SubmissionSaving;
use Statamic\Exceptions\FormRestrictedException;
use Statamic\Exceptions\SilentFormFailureException;
use Statamic\Facades\Asset;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Blink;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Fieldset;
use Statamic\Facades\File;
use Statamic\Facades\Form;
use Statamic\Facades\YAML;
use Statamic\Forms\CreateAssetsFromFileUploads;
use Statamic\Forms\Email;
use Statamic\Forms\SendEmail;
use Statamic\Forms\SubmissionResult;
use Statamic\Forms\SubmitForm;
use Tests\Factories\EntryFactory;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class SubmitFormTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    private $form;

    public function setUp(): void
    {
        parent::setUp();

        // Page ids only exist when forms pro is installed; without it, pages are
        // flattened into sections and lose their ids. The action keys everything
        // (finalizing, field scoping, the next page) off page ids, so we fake it.
        Composer::shouldReceive('isInstalled')->andReturnFalse()->byDefault();
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturnTrue()->byDefault();

        $this->form = tap(Form::make('contact')->honeypot('winnie')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        [
                            'fields' => [
                                ['handle' => 'name', 'field' => ['type' => 'short_answer']],
                                ['handle' => 'email', 'field' => ['type' => 'email', 'validate' => 'required']],
                                ['handle' => 'message', 'field' => ['type' => 'long_answer']],
                            ],
                        ],
                    ],
                ],
            ],
        ]))->save();
    }

    public function tearDown(): void
    {
        $this->form->querySubmissions()->get()->each->delete();

        parent::tearDown();
    }

    private function action(): SubmitForm
    {
        return app(SubmitForm::class)->form($this->form)->page('main');
    }

    private function multiPageForm()
    {
        return tap(Form::make('signup')->honeypot('winnie')->formFields([
            'pages' => [
                [
                    'id' => 'one',
                    'sections' => [
                        ['fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer']]]],
                    ],
                ],
                [
                    'id' => 'two',
                    'sections' => [
                        ['fields' => [['handle' => 'email', 'field' => ['type' => 'email', 'validate' => 'required']]]],
                    ],
                ],
                [
                    'id' => 'three',
                    'sections' => [
                        ['fields' => [['handle' => 'message', 'field' => ['type' => 'long_answer']]]],
                    ],
                ],
            ],
        ]))->save();
    }

    private function multiPageFormWithLogic()
    {
        return tap(Form::make('signup')->formFields([
            'pages' => [
                [
                    'id' => 'one',
                    'rules' => [[
                        'conditions' => [['field' => 'name', 'operator' => 'equals', 'value' => 'skip']],
                        'destination' => 'three',
                    ]],
                    'sections' => [['fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer']]]]],
                ],
                [
                    'id' => 'two',
                    'sections' => [['fields' => [['handle' => 'email', 'field' => ['type' => 'email']]]]],
                ],
                [
                    'id' => 'three',
                    'sections' => [['fields' => [['handle' => 'message', 'field' => ['type' => 'long_answer']]]]],
                ],
            ],
        ]))->save();
    }

    #[Test]
    public function it_submits_a_form_successfully()
    {
        Event::fake([FormSubmitted::class]);

        $result = $this->action()->submit(
            ['name' => 'Test User', 'email' => 'test@example.com', 'message' => 'Hello'],
        );

        $this->assertInstanceOf(SubmissionResult::class, $result);
        $this->assertTrue($result->isFinalized());
        $this->assertNull($result->nextPage);
        $this->assertEquals('Test User', $result->submission->get('name'));
        $this->assertEquals('test@example.com', $result->submission->get('email'));
        $this->assertEquals('Hello', $result->submission->get('message'));

        Event::assertDispatched(FormSubmitted::class, function ($event) {
            return $event->submission->get('email') === 'test@example.com';
        });
    }

    #[Test]
    public function it_saves_submission_when_store_is_enabled()
    {
        $this->assertEmpty($this->form->querySubmissions()->get());

        $this->action()->submit(['email' => 'test@example.com']);

        $this->assertCount(1, $this->form->querySubmissions()->get());
    }

    #[Test]
    public function it_finalizes_without_storing_when_store_is_disabled()
    {
        Bus::fake();
        Event::fake([SubmissionCreated::class, SubmissionFinalized::class]);

        $this->form->store(false);
        $this->form->save();

        $result = $this->action()->submit(['email' => 'test@example.com']);

        $this->assertTrue($result->isFinalized());
        $this->assertEmpty($this->form->querySubmissions()->get());
        Event::assertDispatched(SubmissionCreated::class);
        Event::assertDispatched(SubmissionFinalized::class);
        Bus::assertDispatched(CreateAssetsFromFileUploads::class);
    }

    #[Test]
    public function validation_passes_with_valid_data()
    {
        $this->action()->validate(['email' => 'test@example.com']);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_throws_validation_exception_when_validation_fails()
    {
        $this->expectException(ValidationException::class);

        $this->action()->validate(['name' => 'Test']); // missing required email
    }

    #[Test]
    public function it_throws_validation_exception_with_field_errors()
    {
        try {
            $this->action()->validate(['name' => 'Test']);

            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }
    }

    #[Test]
    public function it_does_not_persist_a_submission_when_validation_fails()
    {
        $this->assertEmpty($this->form->querySubmissions()->get());

        try {
            $this->action()->submit(['name' => 'Test']); // missing required email
        } catch (ValidationException $e) {
            // Expected
        }

        $this->assertEmpty($this->form->querySubmissions()->get());
    }

    #[Test]
    public function it_scopes_validation_to_the_given_fields()
    {
        // The email field is required, but scoping validation to "name" only
        // means the missing email shouldn't cause a validation failure.
        $this->action()->validate(['name' => 'Test'], only: ['name']);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_still_validates_scoped_fields()
    {
        $this->expectException(ValidationException::class);

        $this->action()->validate(['email' => 'not-an-email'], only: ['email']);
    }

    #[Test]
    public function it_throws_a_form_restricted_exception_when_the_form_is_restricted()
    {
        $this->form->data(['require_login' => true])->save();

        $this->expectException(FormRestrictedException::class);

        $this->action()->submit(['email' => 'test@example.com']);
    }

    #[Test]
    public function it_holds_a_lock_while_submitting_a_form_with_a_submission_limit()
    {
        $this->form->data(['submission_limit' => 1])->save();

        Event::listen(FormSubmitted::class, function () use (&$lockWasAvailable) {
            $lockWasAvailable = Cache::lock('form-submission-limit-contact')->get();
        });

        $this->action()->submit(['email' => 'test@example.com']);

        $this->assertFalse($lockWasAvailable);
        $this->assertTrue(Cache::lock('form-submission-limit-contact')->get());
    }

    #[Test]
    public function it_does_not_throw_when_validating_a_restricted_form()
    {
        $this->form->data(['require_login' => true])->save();

        $this->action()->validate(['email' => 'test@example.com']);

        $this->addToAssertionCount(1);
    }

    #[Test]
    public function it_throws_silent_failure_exception_when_honeypot_is_filled()
    {
        $this->expectException(SilentFormFailureException::class);

        $this->action()->submit(
            ['email' => 'test@example.com', 'winnie' => 'the pooh'],
        );
    }

    #[Test]
    public function it_saves_the_submission_as_spam_when_the_honeypot_is_filled_and_configured_to_do_so()
    {
        Bus::fake();
        Event::fake([FormSubmitted::class, SubmissionFinalized::class]);

        $this->form->data(['honeypot_behavior' => 'mark_as_spam'])->save();

        try {
            $this->action()->submit(['email' => 'test@example.com', 'winnie' => 'the pooh']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $submission = $this->form->querySubmissions()->get()->first();

        $this->assertNotNull($submission);
        $this->assertTrue($submission->isSpam());
        $this->assertEquals('spam', $submission->status());

        // The raw partial key sticks around so finalizing can pick up where it
        // left off when the submission is marked as not spam, but the
        // submission no longer reports itself as partial.
        $this->assertTrue($submission->get('_partial'));
        $this->assertFalse($submission->isPartial());

        Event::assertNotDispatched(FormSubmitted::class);
        Event::assertNotDispatched(SubmissionFinalized::class);
        Bus::assertNotDispatched(SendEmails::class);
    }

    #[Test]
    public function it_ignores_the_honeypot_spam_setting_when_the_form_does_not_store_submissions()
    {
        $this->form->store(false)->data(['honeypot_behavior' => 'mark_as_spam'])->save();

        try {
            $this->action()->submit(['email' => 'test@example.com', 'winnie' => 'the pooh']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(0, $this->form->querySubmissions()->get());
    }

    #[Test]
    public function it_keeps_uploaded_files_when_a_spam_submission_is_stored()
    {
        Bus::fake(); // Otherwise the temp file is deleted by DeleteTemporaryFiles right after submission.

        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm(honeypot: true);
        $form->data(['honeypot_behavior' => 'mark_as_spam'])->save();

        $action = app(SubmitForm::class)->form($form)->page('main');

        try {
            $action->submit(
                data: ['email' => 'test@example.com', 'winnie' => 'the pooh'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        // The file stays as a temporary upload until the submission is
        // marked as not spam, at which point finalizing moves it into
        // the asset container.
        Storage::disk('local')->assertExists('statamic/form-uploads/'.$action->submission()->get('avatar')[0]);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_throws_silent_failure_exception_when_event_listener_returns_false()
    {
        Event::listen(FormSubmitted::class, fn () => false);

        $action = $this->action();

        try {
            $action->submit(['email' => 'test@example.com']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            $this->assertNotNull($action->submission());
        }
    }

    #[Test]
    public function it_stores_a_submission_marked_as_spam_by_an_event_listener()
    {
        Bus::fake();
        Event::fake([SubmissionFinalized::class]);

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        $action = $this->action();

        try {
            $action->submit(['email' => 'test@example.com']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(1, $this->form->querySubmissions()->get());
        $this->assertTrue($this->form->querySubmissions()->get()->first()->isSpam());
        $this->assertTrue($action->submission()->isSpam());

        Event::assertNotDispatched(SubmissionFinalized::class);
        Bus::assertNotDispatched(SendEmails::class);
    }

    #[Test]
    public function it_does_not_store_a_submission_marked_as_spam_by_an_event_listener_when_the_form_does_not_store_submissions()
    {
        $this->form->store(false)->save();

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        try {
            $this->action()->submit(['email' => 'test@example.com']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(0, $this->form->querySubmissions()->get());
    }

    #[Test]
    public function it_keeps_uploaded_files_when_an_event_listener_marks_a_submission_as_spam()
    {
        Bus::fake();

        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();
        $action = app(SubmitForm::class)->form($form)->page('main');

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        try {
            $action->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        Storage::disk('local')->assertExists('statamic/form-uploads/'.$action->submission()->get('avatar')[0]);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_removes_uploaded_files_when_an_event_listener_marks_a_submission_as_spam_and_the_form_does_not_store_submissions()
    {
        Bus::fake();

        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();
        $form->store(false)->save();
        $action = app(SubmitForm::class)->form($form)->page('main');

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        try {
            $action->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(0, $form->querySubmissions()->get());
        Storage::disk('local')->assertMissing('statamic/form-uploads/'.$action->submission()->get('avatar')[0]);
    }

    #[Test]
    public function it_stores_one_spam_submission_when_an_event_listener_marks_it_as_spam_saves_and_returns_false()
    {
        Event::listen(FormSubmitted::class, function ($event) {
            $event->submission->markAsSpam()->save();

            return false;
        });

        try {
            $this->action()->submit(['email' => 'test@example.com']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(1, $this->form->querySubmissions()->get());
        $this->assertTrue($this->form->querySubmissions()->get()->first()->isSpam());
    }

    #[Test]
    public function it_does_not_store_a_submission_when_an_event_listener_returns_false_without_marking_it_as_spam()
    {
        Event::listen(FormSubmitted::class, fn () => false);

        try {
            $this->action()->submit(['email' => 'test@example.com']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(0, $this->form->querySubmissions()->get());
    }

    #[Test]
    public function it_stores_a_multi_page_submission_marked_as_spam_by_an_event_listener_on_the_final_page()
    {
        $form = $this->multiPageForm();

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(['name' => 'Olaf']);
        $result = app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(['email' => 'olaf@example.com']);

        $action = app(SubmitForm::class)->form($form)->page('three')->resume($result->submission);

        try {
            $action->submit(['message' => 'Hello']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(1, $form->querySubmissions()->get());
        $this->assertTrue($form->querySubmissions()->get()->first()->isSpam());

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_deletes_the_persisted_partial_when_a_multi_page_submission_is_marked_as_spam_and_the_form_does_not_store_submissions()
    {
        $form = $this->multiPageForm();
        $form->store(false)->save();

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(['name' => 'Olaf']);
        $result = app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(['email' => 'olaf@example.com']);

        $this->assertCount(1, $form->querySubmissions()->get());

        try {
            app(SubmitForm::class)->form($form)->page('three')->resume($result->submission)->submit(['message' => 'Hello']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(0, $form->querySubmissions()->get());
    }

    #[Test]
    public function it_throws_validation_exception_from_event_listener()
    {
        Event::listen(FormSubmitted::class, function () {
            throw ValidationException::withMessages(['custom' => 'Custom validation error']);
        });

        $this->expectException(ValidationException::class);

        $this->action()->submit(['email' => 'test@example.com']);
    }

    #[Test]
    public function it_uploads_files()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();

        app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );

        Storage::disk('avatars')->assertExists('avatar.jpg');

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_uploads_files_via_assets_fieldtype()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('avatar.png')->formFields([
            'fields' => [
                ['handle' => 'email', 'field' => ['type' => 'email']],
                ['handle' => 'avatar', 'field' => ['type' => 'assets', 'container' => 'avatars', 'max_files' => 1]],
            ],
        ]))->save();

        $result = app(SubmitForm::class)
            ->form($form)
            ->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );

        Storage::disk('avatars')->assertExists('avatar.jpg');
        $this->assertEquals('avatar.jpg', $result->submission->get('avatar'));

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_uploads_files_via_files_fieldtype()
    {
        Storage::fake('local');
        Bus::fake(); // Otherwise finalize's queued cleanup job removes it before we can look.

        $form = tap(Form::make('avatar.png')->formFields([
            'fields' => [
                ['handle' => 'email', 'field' => ['type' => 'email']],
                ['handle' => 'avatar', 'field' => ['type' => 'files', 'max_files' => 1]],
            ],
        ]))->save();

        $result = app(SubmitForm::class)
            ->form($form)
            ->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->create('resume.pdf', 10)]],
            );

        $path = $result->submission->get('avatar');

        $this->assertNotNull($path);
        Storage::disk('local')->assertExists('statamic/file-uploads/'.$path);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_persists_the_real_asset_path_after_finalizing_a_store_true_upload()
    {
        // Deliberately no Bus::fake() here: the bug only reproduces when the real
        // CreateAssetsFromFileUploads and DeleteTemporaryFiles jobs run.
        Storage::fake('local');
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        [
                            'fields' => [
                                ['handle' => 'email', 'field' => ['type' => 'email']],
                                ['handle' => 'photo', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars', 'max_files' => 1]],
                                ['handle' => 'document', 'field' => ['type' => 'upload', 'store' => false, 'max_files' => 1]],
                            ],
                        ],
                    ],
                ],
            ],
        ]))->save();

        $result = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(
                data: ['email' => 'test@example.com'],
                files: [
                    'photo' => [UploadedFile::fake()->image('photo.jpg')],
                    'document' => [UploadedFile::fake()->create('resume.pdf', 10)],
                ],
            );

        // Re-read from disk: this is the persisted state, which is what matters.
        $storedValue = $form->submission($result->submission->id())->get('photo');

        $this->assertEquals('photo.jpg', $storedValue);
        $this->assertNotNull(Asset::find("avatars::{$storedValue}"));

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function connections_see_the_real_asset_path_for_a_store_true_upload_on_a_non_storing_form()
    {
        // Deliberately no Bus::fake(): the connection jobs need to run against whatever
        // submission CreateAssetsFromFileUploads left behind.
        Storage::fake('local');
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();
        Http::fake();
        Mail::fake();

        $conditions = [['field' => 'photo', 'operator' => 'equals', 'value' => 'photo.jpg', 'join' => 'and']];

        $form = tap(Form::make('uploads')->store(false)->connections([
            'email' => [['to' => 'test@example.com', 'conditions' => $conditions]],
            'webhook' => [['url' => 'https://example.com/hook', 'conditions' => $conditions]],
        ])->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        [
                            'fields' => [
                                ['handle' => 'email', 'field' => ['type' => 'email']],
                                ['handle' => 'photo', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars', 'max_files' => 1]],
                            ],
                        ],
                    ],
                ],
            ],
        ]))->save();

        app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(
                data: ['email' => 'test@example.com'],
                files: ['photo' => [UploadedFile::fake()->image('photo.jpg')]],
            );

        Storage::disk('avatars')->assertExists('photo.jpg');

        // Both connections evaluate their conditions against the converted asset path.
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['submission']['photo'] === 'photo.jpg');

        Mail::assertSent(Email::class, 1);
        Mail::assertSent(Email::class, fn (Email $email) => $email->getSubmission()->get('photo') === 'photo.jpg');
    }

    #[Test]
    public function listeners_see_the_real_asset_path_and_the_asset_already_exists()
    {
        Storage::fake('local');
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();
        $seen = [];

        foreach ([FormSubmitted::class, SubmissionCreated::class, SubmissionSaved::class, SubmissionFinalized::class] as $event) {
            Event::listen($event, function ($event) use (&$seen) {
                $path = $event->submission->get('avatar')[0] ?? null;
                $seen[class_basename($event)] = [$path, (bool) Asset::find("avatars::{$path}")];
            });
        }

        app(SubmitForm::class)->form($form)->page('main')->submit(
            data: ['email' => 'test@example.com'],
            files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
        );

        $this->assertEquals([
            'FormSubmitted' => ['avatar.jpg', true],
            'SubmissionCreated' => ['avatar.jpg', true],
            'SubmissionSaved' => ['avatar.jpg', true],
            'SubmissionFinalized' => ['avatar.jpg', true],
        ], $seen);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function assets_created_for_a_listener_are_removed_when_the_listener_rejects_the_submission()
    {
        Storage::fake('local');
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();

        Event::listen(FormSubmitted::class, fn () => false);

        try {
            app(SubmitForm::class)->form($form)->page('main')->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        Storage::disk('avatars')->assertMissing('avatar.jpg');
        $this->assertCount(0, Asset::whereContainer('avatars'));
        $this->assertEmpty($form->querySubmissions()->get());
    }

    #[Test]
    public function vetoing_the_creating_event_when_marking_as_not_spam_keeps_the_temporary_upload_instead_of_the_asset()
    {
        Storage::fake('local');
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        $action = app(SubmitForm::class)->form($form)->page('main');

        try {
            $action->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        Event::forget(FormSubmitted::class);

        $id = $action->submission()->id();
        $submission = $form->submission($id);

        Event::listen(SubmissionCreating::class, fn () => false);

        try {
            (new MarkAsNotSpam)->run(collect([$submission]), []);
        } catch (\Exception $e) {
            // Expected
        }

        Storage::disk('avatars')->assertMissing('avatar.jpg');
        Storage::disk('local')->assertExists("statamic/form-uploads/{$id}/avatar/avatar.jpg");
        $this->assertEquals(["{$id}/avatar/avatar.jpg"], $form->submission($id)->get('avatar'));
        $this->assertEquals('spam', $form->submission($id)->status());

        Event::forget(SubmissionCreating::class);
        (new MarkAsNotSpam)->run(collect([$form->submission($id)]), []);

        Storage::disk('avatars')->assertExists('avatar.jpg');
        $this->assertEquals(['avatar.jpg'], $form->submission($id)->get('avatar'));
        $this->assertEquals('finalized', $form->submission($id)->status());

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function a_submission_marked_as_spam_by_a_listener_keeps_its_temporary_upload_instead_of_the_asset()
    {
        Storage::fake('local');
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        $saved = null;
        Event::listen(SubmissionSaved::class, function ($event) use (&$saved) {
            $saved = $event->submission->get('avatar');
        });

        $action = app(SubmitForm::class)->form($form)->page('main');

        try {
            $action->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $id = $action->submission()->id();
        $submission = $form->submission($id);

        Storage::disk('avatars')->assertMissing('avatar.jpg');
        $this->assertEquals(["{$id}/avatar/avatar.jpg"], $saved);
        $this->assertEquals(["{$id}/avatar/avatar.jpg"], YAML::parse(File::get($submission->path()))['avatar']);
        $this->assertEquals(["{$id}/avatar/avatar.jpg"], $submission->get('avatar'));
        Storage::disk('local')->assertExists("statamic/form-uploads/{$id}/avatar/avatar.jpg");

        Event::forget(FormSubmitted::class);
        (new MarkAsNotSpam)->run(collect([$submission]), []);

        Storage::disk('avatars')->assertExists('avatar.jpg');
        $this->assertEquals(['avatar.jpg'], $form->submission($id)->get('avatar'));

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function submission_created_only_fires_when_a_multi_page_submission_is_finalized()
    {
        Bus::fake();
        Event::fake([SubmissionCreated::class, SubmissionSaved::class]);

        $form = $this->multiPageForm();

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(['name' => 'Bob']);

        Event::assertNotDispatched(SubmissionCreated::class);
        Event::assertDispatched(SubmissionSaved::class, 1);

        $result = app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(['email' => 'bob@example.com']);

        Event::assertNotDispatched(SubmissionCreated::class);

        app(SubmitForm::class)->form($form)->page('three')->resume($result->submission)->submit(['message' => 'Hi']);

        Event::assertDispatched(SubmissionCreated::class, 1);
        Event::assertDispatched(SubmissionCreated::class, fn ($event) => $event->submission->get('email') === 'bob@example.com');

        $form->querySubmissions()->get()->each->delete();
    }

    private function recordSubmissionEvents(): \ArrayObject
    {
        $events = new \ArrayObject;

        foreach ([SubmissionCreating::class, SubmissionSaving::class, SubmissionCreated::class, SubmissionSaved::class, SubmissionFinalized::class] as $event) {
            Event::listen($event, fn () => $events->append(class_basename($event)));
        }

        return $events;
    }

    private function takeEvents(\ArrayObject $events): array
    {
        return tap($events->getArrayCopy(), fn () => $events->exchangeArray([]));
    }

    #[Test]
    public function a_single_page_submission_fires_the_same_creation_events_as_before()
    {
        Bus::fake();
        $events = $this->recordSubmissionEvents();

        $result = $this->action()->submit(['email' => 'bob@example.com']);

        $this->assertEquals(['SubmissionCreating', 'SubmissionSaving', 'SubmissionCreated', 'SubmissionSaved', 'SubmissionFinalized'], $this->takeEvents($events));
        $this->assertNotNull($this->form->submission($result->submission->id()));
    }

    #[Test]
    public function a_single_page_submission_for_a_form_that_doesnt_store_submissions_only_fires_the_created_event()
    {
        Bus::fake();
        $this->form->store(false)->save();
        $events = $this->recordSubmissionEvents();

        $result = $this->action()->submit(['email' => 'bob@example.com']);

        $this->assertEquals(['SubmissionCreated', 'SubmissionFinalized'], $this->takeEvents($events));
        $this->assertNull($this->form->submission($result->submission->id()));
    }

    #[Test]
    public function partial_saves_only_fire_saving_events_and_finalizing_fires_the_creation_events()
    {
        Bus::fake();
        $form = $this->multiPageForm();
        $events = $this->recordSubmissionEvents();

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(['name' => 'Bob']);
        $this->assertEquals(['SubmissionSaving', 'SubmissionSaved'], $this->takeEvents($events));

        $result = app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(['email' => 'bob@example.com']);
        $this->assertEquals(['SubmissionSaving', 'SubmissionSaved'], $this->takeEvents($events));

        $creating = null;
        Event::listen(SubmissionCreating::class, function ($event) use (&$creating) {
            $creating = [$event->submission->get('message'), $event->submission->get('_partial')];
        });

        app(SubmitForm::class)->form($form)->page('three')->resume($result->submission)->submit(['message' => 'Hi']);
        $this->assertEquals(['SubmissionCreating', 'SubmissionSaving', 'SubmissionCreated', 'SubmissionSaved', 'SubmissionFinalized'], $this->takeEvents($events));
        $this->assertEquals(['Hi', null], $creating);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function a_multi_page_submission_for_a_form_that_doesnt_store_submissions_never_fires_the_creating_event()
    {
        Bus::fake();
        $form = tap($this->multiPageForm()->store(false))->save();
        $events = $this->recordSubmissionEvents();

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(['name' => 'Bob']);
        $this->assertEquals(['SubmissionSaving', 'SubmissionSaved'], $this->takeEvents($events));

        $result = app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(['email' => 'bob@example.com']);
        $this->assertEquals(['SubmissionSaving', 'SubmissionSaved'], $this->takeEvents($events));

        app(SubmitForm::class)->form($form)->page('three')->resume($result->submission)->submit(['message' => 'Hi']);
        $this->assertEquals(['SubmissionCreated', 'SubmissionFinalized'], $this->takeEvents($events));
        $this->assertNull($form->submission($result->submission->id()));
    }

    #[Test]
    public function vetoing_the_creating_event_on_the_final_page_deletes_the_partial_but_still_finalizes()
    {
        Bus::fake();
        $form = tap($this->multiPageForm()->connections(['email' => [['to' => 'test@example.com']]]))->save();
        $events = $this->recordSubmissionEvents();

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(['name' => 'Bob']);
        $result = app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(['email' => 'bob@example.com']);
        $this->assertNotNull($form->submission($result->submission->id()));
        $this->takeEvents($events);

        Event::listen(SubmissionCreating::class, fn () => false);

        $result = app(SubmitForm::class)->form($form)->page('three')->resume($result->submission)->submit(['message' => 'Hi']);

        $this->assertEquals(['SubmissionCreating', 'SubmissionFinalized'], $this->takeEvents($events));
        $this->assertNull($form->submission($result->submission->id()));
        Bus::assertDispatched(SendEmail::class, 1);
    }

    #[Test]
    public function vetoing_the_creating_event_on_a_single_page_form_doesnt_store_it_but_still_finalizes()
    {
        Bus::fake();
        $this->form->connections(['email' => [['to' => 'test@example.com']]])->save();
        $events = $this->recordSubmissionEvents();

        Event::listen(SubmissionCreating::class, fn () => false);

        $result = $this->action()->submit(['email' => 'bob@example.com']);

        $this->assertEquals(['SubmissionCreating', 'SubmissionFinalized'], $this->takeEvents($events));
        $this->assertNull($this->form->submission($result->submission->id()));
        Bus::assertDispatched(SendEmail::class, 1);
    }

    #[Test]
    public function it_does_not_revalidate_already_uploaded_files_when_resubmitting_their_page()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        ['fields' => [
                            ['handle' => 'email', 'field' => ['type' => 'email']],
                            ['handle' => 'avatar', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars']],
                            ['handle' => 'headshot', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars', 'max_files' => 1]],
                        ]],
                    ],
                ],
            ],
        ]))->save();

        $first = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(
                data: ['email' => 'test@example.com'],
                files: [
                    'avatar' => [UploadedFile::fake()->image('avatar.jpg')],
                    'headshot' => [UploadedFile::fake()->image('headshot.jpg')],
                ],
            );

        // Going back to the page and resubmitting resends each field's already-resolved value:
        // an array for `avatar` (no max_files), a plain string for `headshot` (max_files: 1).
        // Neither should be revalidated as though it were a fresh upload.
        $result = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->resume($first->submission)
            ->submit(data: [
                'email' => 'test@example.com',
                'avatar' => $first->submission->get('avatar'),
                'headshot' => $first->submission->get('headshot'),
            ]);

        $this->assertTrue($result->isFinalized());

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_still_validates_a_freshly_uploaded_file_when_resubmitting_its_page()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        ['fields' => [
                            ['handle' => 'email', 'field' => ['type' => 'email']],
                            ['handle' => 'avatar', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars', 'max_files' => 1]],
                        ]],
                    ],
                ],
            ],
        ]))->save();

        $first = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );

        // Resubmitting with a genuinely new file should still be validated as a fresh upload,
        // not skipped the way an already-uploaded field's carried-over value is.
        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('main')
                ->resume($first->submission)
                ->submit(
                    data: ['email' => 'test@example.com'],
                    files: ['avatar' => [UploadedFile::fake()->create('virus.php', 10)]],
                );

            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('avatar.0', $e->errors());
        }

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_still_validates_min_files_when_removing_files_without_uploading_a_new_one()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        ['fields' => [
                            ['handle' => 'email', 'field' => ['type' => 'email']],
                            ['handle' => 'gallery', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars', 'min_files' => 2]],
                        ]],
                    ],
                ],
            ],
        ]))->save();

        $first = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(
                data: ['email' => 'test@example.com'],
                files: ['gallery' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')]],
            );

        // Dropping one of the two files, without uploading a replacement, still leaves an
        // array-shaped value. It should keep being validated against min_files as normal.
        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('main')
                ->resume($first->submission)
                ->submit(data: ['email' => 'test@example.com', 'gallery' => [$first->submission->get('gallery')[0]]]);

            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gallery', $e->errors());
        }

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    #[DataProvider('fileSizeRuleFieldtypeProvider')]
    public function it_submits_when_an_optional_upload_field_with_file_size_rules_is_left_empty($field)
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        ['fields' => [
                            ['handle' => 'email', 'field' => ['type' => 'email']],
                            ['handle' => 'document', 'field' => array_merge($field, ['validate' => ['max_filesize:1024', 'min_filesize:1']])],
                        ]],
                    ],
                ],
            ],
        ]))->save();

        $result = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(data: ['email' => 'test@example.com']);

        $this->assertTrue($result->isFinalized());

        $form->querySubmissions()->get()->each->delete();
    }

    public static function fileSizeRuleFieldtypeProvider()
    {
        return [
            'files' => [['type' => 'files']],
            'assets' => [['type' => 'assets', 'container' => 'avatars', 'max_files' => 1]],
            'upload' => [['type' => 'upload', 'store' => true, 'container' => 'avatars', 'max_files' => 1]],
        ];
    }

    #[Test]
    public function it_allows_removing_a_file_from_a_multi_file_upload_when_resubmitting_its_page()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        ['fields' => [
                            ['handle' => 'email', 'field' => ['type' => 'email']],
                            ['handle' => 'gallery', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars']],
                        ]],
                    ],
                ],
            ],
        ]))->save();

        $first = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(
                data: ['email' => 'test@example.com'],
                files: ['gallery' => [UploadedFile::fake()->image('one.jpg'), UploadedFile::fake()->image('two.jpg')]],
            );

        // Dropping one of the two already-stored files, without uploading a replacement, is a valid
        // subset of what's stored - it shouldn't be rejected as a forged value.
        $result = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->resume($first->submission)
            ->submit(data: [
                'email' => 'test@example.com',
                'gallery' => [$first->submission->get('gallery')[0]],
            ]);

        $this->assertTrue($result->isFinalized());
        $this->assertEquals([$first->submission->get('gallery')[0]], $result->submission->get('gallery'));

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_rejects_an_upload_value_that_was_never_actually_uploaded()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        ['fields' => [
                            ['handle' => 'email', 'field' => ['type' => 'email']],
                            ['handle' => 'avatar', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars', 'max_files' => 1]],
                        ]],
                    ],
                ],
            ],
        ]))->save();

        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('main')
                ->submit(data: ['email' => 'test@example.com', 'avatar' => '../../framework/sessions/x']);

            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('avatar', $e->errors());
        }

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_rejects_a_forged_multi_file_upload_value()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        ['fields' => [
                            ['handle' => 'email', 'field' => ['type' => 'email']],
                            ['handle' => 'gallery', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars']],
                        ]],
                    ],
                ],
            ],
        ]))->save();

        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('main')
                ->submit(data: ['email' => 'test@example.com', 'gallery' => ['../../framework/sessions/x']]);

            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('gallery', $e->errors());
        }

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_rejects_a_resubmitted_upload_value_that_doesnt_match_whats_stored()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        ['fields' => [
                            ['handle' => 'email', 'field' => ['type' => 'email']],
                            ['handle' => 'avatar', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars', 'max_files' => 1]],
                        ]],
                    ],
                ],
            ],
        ]))->save();

        $first = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );

        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('main')
                ->resume($first->submission)
                ->submit(data: ['email' => 'test@example.com', 'avatar' => '../../framework/sessions/x']);

            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('avatar', $e->errors());
        }

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_validates_the_extension_of_uploaded_files()
    {
        Bus::fake(); // Otherwise the temp file is deleted by DeleteTemporaryFiles right after submission.
        Storage::fake('local');

        // store: false makes this a temporary "files" upload rather than a stored asset.
        $form = tap(Form::make('uploads')->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        ['fields' => [['handle' => 'document', 'field' => ['type' => 'upload', 'store' => false]]]],
                    ],
                ],
            ],
        ]))->save();

        // A disallowed extension is rejected.
        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('main')
                ->submit(data: [], files: ['document' => [UploadedFile::fake()->create('virus.php', 10)]]);

            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('document.0', $e->errors());
        }

        // An allowed extension passes.
        $result = app(SubmitForm::class)
            ->form($form)
            ->page('main')
            ->submit(data: [], files: ['document' => [UploadedFile::fake()->create('resume.pdf', 10)]]);

        $this->assertTrue($result->isFinalized());
        Storage::disk('local')->assertExists('statamic/form-uploads/'.$result->submission->get('document')[0]);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_removes_assets_fieldtype_uploads_but_keeps_the_stored_spam_submission_from_a_honeypot()
    {
        Bus::fake();
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->assetsForm(honeypot: true);
        $form->data(['honeypot_behavior' => 'mark_as_spam'])->save();

        $action = app(SubmitForm::class)->form($form)->page('main');

        try {
            $action->submit(
                data: ['email' => 'test@example.com', 'winnie' => 'the pooh'],
                files: ['photo' => [UploadedFile::fake()->image('photo.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        Storage::disk('avatars')->assertMissing('photo.jpg');
        $this->assertCount(1, $form->querySubmissions()->get());
        $this->assertTrue($form->querySubmissions()->get()->first()->isSpam());
        $this->assertNull($form->querySubmissions()->get()->first()->get('photo'));

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_removes_assets_fieldtype_uploads_but_keeps_the_stored_spam_submission_from_a_listener()
    {
        Bus::fake();
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->assetsForm();

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        try {
            app(SubmitForm::class)->form($form)->page('main')->submit(
                data: ['email' => 'test@example.com'],
                files: ['photo' => [UploadedFile::fake()->image('photo.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        Storage::disk('avatars')->assertMissing('photo.jpg');
        $this->assertCount(1, $form->querySubmissions()->get());
        $this->assertTrue($form->querySubmissions()->get()->first()->isSpam());
        $this->assertNull($form->querySubmissions()->get()->first()->get('photo'));

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_can_mark_a_spam_submission_as_not_spam_after_its_assets_fieldtype_uploads_were_removed()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->assetsForm(withUpload: true);

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        $action = app(SubmitForm::class)->form($form)->page('main');

        try {
            $action->submit(
                data: ['email' => 'test@example.com'],
                files: [
                    'photo' => [UploadedFile::fake()->image('photo.jpg')],
                    'avatar' => [UploadedFile::fake()->image('avatar.jpg')],
                ],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        Storage::disk('avatars')->assertMissing('photo.jpg');
        Storage::disk('local')->assertExists('statamic/form-uploads/'.$action->submission()->get('avatar')[0]);

        $submission = $form->querySubmissions()->get()->first();
        (new MarkAsNotSpam)->run(collect([$submission]), []);

        $submission = $form->submission($submission->id());

        $this->assertFalse($submission->isSpam());
        $this->assertFalse($submission->isPartial());
        $this->assertNull($submission->get('photo'));
        Storage::disk('avatars')->assertExists('avatar.jpg');

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_removes_temporary_uploads_when_spam_is_discarded_by_a_listener_on_a_single_page_form()
    {
        Bus::fake();
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();
        $form->store(false)->save();

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        $action = app(SubmitForm::class)->form($form)->page('main');

        try {
            $action->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $id = $action->submission()->id();
        Storage::disk('local')->assertMissing("statamic/form-uploads/{$id}/avatar/avatar.jpg");
        $this->assertFalse(Storage::disk('local')->exists("statamic/form-uploads/{$id}"));
    }

    #[Test]
    public function it_removes_earlier_pages_temporary_uploads_when_a_multi_page_submission_is_discarded_as_spam()
    {
        Bus::fake();
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->multiPageUploadForm();
        $form->store(false)->save();

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(
            data: [],
            files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
        );

        $id = $result->submission->id();
        Storage::disk('local')->assertExists("statamic/form-uploads/{$id}/avatar/avatar.jpg");

        try {
            app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(['email' => 'test@example.com']);
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(0, $form->querySubmissions()->get());
        Storage::disk('local')->assertMissing("statamic/form-uploads/{$id}/avatar/avatar.jpg");
    }

    #[Test]
    public function it_removes_temporary_uploads_on_an_ignored_honeypot_when_the_form_does_not_store_submissions()
    {
        Bus::fake();
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm(honeypot: true);
        $form->store(false)->save();

        $action = app(SubmitForm::class)->form($form)->page('main');

        try {
            $action->submit(
                data: ['email' => 'test@example.com', 'winnie' => 'the pooh'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $id = $action->submission()->id();
        Storage::disk('local')->assertMissing("statamic/form-uploads/{$id}/avatar/avatar.jpg");
        $this->assertCount(0, $form->querySubmissions()->get());
    }

    #[Test]
    public function it_removes_temporary_uploads_when_a_listener_returns_false_without_marking_spam()
    {
        Bus::fake();
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();

        Event::listen(FormSubmitted::class, fn () => false);

        $action = app(SubmitForm::class)->form($form)->page('main');

        try {
            $action->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $id = $action->submission()->id();
        Storage::disk('local')->assertMissing("statamic/form-uploads/{$id}/avatar/avatar.jpg");
        $this->assertCount(0, $form->querySubmissions()->get());
    }

    #[Test]
    public function it_keeps_earlier_pages_uploads_but_removes_the_rejected_pages_when_a_persisted_partial_survives()
    {
        Bus::fake();
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->multiPageUploadForm();

        Event::listen(FormSubmitted::class, fn () => false);

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(
            data: [],
            files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
        );

        $id = $result->submission->id();

        try {
            app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(
                data: ['email' => 'test@example.com'],
                files: ['resume' => [UploadedFile::fake()->image('resume.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $this->assertCount(1, $form->querySubmissions()->get());
        Storage::disk('local')->assertExists("statamic/form-uploads/{$id}/avatar/avatar.jpg");
        Storage::disk('local')->assertMissing("statamic/form-uploads/{$id}/resume/resume.jpg");

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_does_not_retain_a_resumed_partial_as_spam_when_a_listener_marks_it_and_then_throws_a_validation_exception()
    {
        Bus::fake();
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->multiPageUploadForm(withAssets: true);

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(
            data: [],
            files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
        );

        $id = $result->submission->id();

        Event::listen(FormSubmitted::class, function ($event) {
            $event->submission->markAsSpam();

            throw ValidationException::withMessages(['email' => 'Nope']);
        });

        try {
            app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(
                data: ['email' => 'test@example.com'],
                files: [
                    'resume' => [UploadedFile::fake()->image('resume.jpg')],
                    'photo' => [UploadedFile::fake()->image('photo.jpg')],
                ],
            );
        } catch (ValidationException $e) {
            // Expected
        }

        $stored = YAML::parse(File::get($form->submission($id)->path()));

        $this->assertArrayNotHasKey('_marked_spam_at', $stored);
        $this->assertTrue($stored['_partial']);
        $this->assertArrayNotHasKey('email', $stored);
        Storage::disk('avatars')->assertMissing('photo.jpg');
        Storage::disk('local')->assertExists("statamic/form-uploads/{$id}/avatar/avatar.jpg");
        Storage::disk('local')->assertMissing("statamic/form-uploads/{$id}/resume/resume.jpg");

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_keeps_temporary_uploads_for_a_stored_spam_submission_on_disk()
    {
        Bus::fake();
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();

        Event::listen(FormSubmitted::class, fn ($event) => $event->submission->markAsSpam());

        $action = app(SubmitForm::class)->form($form)->page('main');

        try {
            $action->submit(
                data: ['email' => 'test@example.com'],
                files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
            );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        $id = $action->submission()->id();
        Storage::disk('local')->assertExists("statamic/form-uploads/{$id}/avatar/avatar.jpg");

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_removes_uploaded_assets_on_silent_failure()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm(honeypot: true);

        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('main')
                ->submit(
                    data: ['email' => 'test@example.com', 'winnie' => 'the pooh'],
                    files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
                );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        Storage::disk('avatars')->assertMissing('avatar.jpg');
    }

    #[Test]
    public function it_removes_uploaded_assets_when_event_listener_returns_false()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();

        Event::listen(FormSubmitted::class, fn () => false);

        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('main')
                ->submit(
                    data: ['email' => 'test@example.com'],
                    files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
                );
        } catch (SilentFormFailureException $e) {
            // Expected
        }

        Storage::disk('avatars')->assertMissing('avatar.jpg');
    }

    #[Test]
    public function it_removes_uploaded_assets_on_validation_exception()
    {
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $form = $this->uploadForm();

        Event::listen(FormSubmitted::class, function () {
            throw ValidationException::withMessages(['custom' => 'Error']);
        });

        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('main')
                ->submit(
                    data: ['email' => 'test@example.com'],
                    files: ['avatar' => [UploadedFile::fake()->image('avatar.jpg')]],
                );
        } catch (ValidationException $e) {
            // Expected
        }

        Storage::disk('avatars')->assertMissing('avatar.jpg');
    }

    #[Test]
    public function it_returns_the_next_page_and_saves_a_partial_submission_when_submitting_a_non_final_page()
    {
        Bus::fake();
        Event::fake([FormSubmitted::class, SubmissionCreated::class, SubmissionFinalized::class]);

        $form = $this->multiPageForm();

        $result = app(SubmitForm::class)
            ->form($form)
            ->page('one')
            ->submit(['name' => 'Olaf']);

        $this->assertInstanceOf(SubmissionResult::class, $result);
        $this->assertEquals('two', $result->nextPage);
        $this->assertFalse($result->isFinalized());

        $this->assertCount(1, $form->querySubmissions()->get());
        $this->assertTrue($result->submission->isPartial());
        $this->assertTrue($result->submission->get('_partial'));
        $this->assertEquals('Olaf', $result->submission->get('name'));

        Event::assertNotDispatched(SubmissionCreated::class);
        Event::assertNotDispatched(FormSubmitted::class);
        Event::assertNotDispatched(SubmissionFinalized::class);
        Bus::assertNotDispatched(CreateAssetsFromFileUploads::class);
        Bus::assertNotDispatched(SendEmail::class);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_takes_page_logic_into_account_when_resolving_the_next_page()
    {
        $form = $this->multiPageFormWithLogic();

        // A matching submission follows the rule past page two, straight to page three.
        $jumped = app(SubmitForm::class)->form($form)->page('one')->submit(['name' => 'skip']);
        $this->assertEquals('three', $jumped->nextPage);

        // A non-matching submission advances to the next sequential page.
        $advanced = app(SubmitForm::class)->form($form)->page('one')->submit(['name' => 'Olaf']);
        $this->assertEquals('two', $advanced->nextPage);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_scopes_stored_values_to_the_current_page()
    {
        $form = $this->multiPageForm();

        // The email belongs to a later page, so it shouldn't be stored when submitting page one.
        $result = app(SubmitForm::class)
            ->form($form)
            ->page('one')
            ->submit(['name' => 'Olaf', 'email' => 'olaf@example.com']);

        $this->assertEquals('Olaf', $result->submission->get('name'));
        $this->assertNull($result->submission->get('email'));

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_scopes_stored_values_to_the_current_page_when_the_page_imports_a_fieldset()
    {
        $fieldset = Fieldset::make('address')->setContents([
            'fields' => [
                ['handle' => 'city', 'field' => ['type' => 'text']],
            ],
        ]);
        Fieldset::shouldReceive('find')->with('address')->andReturn($fieldset);

        $form = tap(Form::make('signup')->formFields([
            'pages' => [
                [
                    'id' => 'one',
                    'sections' => [['fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer']]]]],
                ],
                [
                    'id' => 'two',
                    'sections' => [['fields' => [['import' => 'address', 'prefix' => 'shipping_']]]],
                ],
                [
                    'id' => 'three',
                    'sections' => [['fields' => [['handle' => 'message', 'field' => ['type' => 'long_answer']]]]],
                ],
            ],
        ]))->save();

        $result = app(SubmitForm::class)
            ->form($form)
            ->page('two')
            ->submit(['shipping_city' => 'Glasgow', 'message' => 'Hello']);

        $this->assertEquals('three', $result->nextPage);
        $this->assertEquals('Glasgow', $result->submission->get('shipping_city'));
        $this->assertNull($result->submission->get('message'));

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_only_validates_the_current_pages_fields()
    {
        $form = $this->multiPageForm();

        // Page one has no required fields, so the email being required on page two
        // shouldn't cause a validation failure when submitting page one.
        $result = app(SubmitForm::class)
            ->form($form)
            ->page('one')
            ->submit(['name' => 'Olaf']);

        $this->assertEquals('two', $result->nextPage);

        // Page two requires the email.
        try {
            app(SubmitForm::class)
                ->form($form)
                ->page('two')
                ->resume($result->submission)
                ->submit([]);

            $this->fail('Expected ValidationException was not thrown');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_only_runs_the_honeypot_check_on_the_final_page()
    {
        $form = $this->multiPageForm();

        // A filled honeypot on non-final pages is ignored; the partial submission saves normally.
        $result = app(SubmitForm::class)
            ->form($form)
            ->page('one')
            ->submit(['name' => 'Olaf', 'winnie' => 'the pooh']);

        $this->assertEquals('two', $result->nextPage);
        $this->assertTrue($result->submission->isPartial());

        $result = app(SubmitForm::class)
            ->form($form)
            ->page('two')
            ->resume($result->submission)
            ->submit(['email' => 'olaf@example.com']);

        // On the final page the honeypot triggers a silent failure.
        $action = app(SubmitForm::class)
            ->form($form)
            ->page('three')
            ->resume($result->submission);

        try {
            $action->submit(['message' => 'Hello', 'winnie' => 'the pooh']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            $this->assertNotNull($action->submission());
        }

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_only_dispatches_the_form_submitted_event_on_the_final_page()
    {
        $form = $this->multiPageForm();

        Event::listen(FormSubmitted::class, fn () => false);

        $result = app(SubmitForm::class)
            ->form($form)
            ->page('one')
            ->submit(['name' => 'Olaf']);

        $this->assertTrue($result->submission->isPartial());
        $this->assertEquals('Olaf', $result->submission->get('name'));

        $result = app(SubmitForm::class)
            ->form($form)
            ->page('two')
            ->resume($result->submission)
            ->submit(['email' => 'olaf@example.com']);

        $action = app(SubmitForm::class)
            ->form($form)
            ->page('three')
            ->resume($result->submission);

        try {
            $action->submit(['message' => 'Hello']);

            $this->fail('Expected SilentFormFailureException was not thrown');
        } catch (SilentFormFailureException $e) {
            $this->assertNotNull($action->submission());
        }

        // The submission stays partial since completion was silently aborted.
        $this->assertTrue($form->submission($result->submission->id())->isPartial());

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_resumes_a_partial_submission_on_a_later_page()
    {
        Bus::fake();
        Event::fake([FormSubmitted::class, SubmissionFinalized::class]);

        $form = $this->multiPageForm();

        $first = app(SubmitForm::class)
            ->form($form)
            ->page('one')
            ->submit(['name' => 'Olaf']);

        // Resuming continues the same partial submission on the next page rather than starting over.
        $result = app(SubmitForm::class)
            ->form($form)
            ->page('two')
            ->resume($first->submission)
            ->submit(['email' => 'olaf@example.com']);

        $this->assertEquals($first->submission->id(), $result->submission->id());
        $this->assertCount(1, $form->querySubmissions()->get());
        $this->assertEquals('three', $result->nextPage);

        $this->assertFalse($result->isFinalized());
        $this->assertTrue($result->submission->isPartial());
        Event::assertNotDispatched(FormSubmitted::class);
        Event::assertNotDispatched(SubmissionFinalized::class);
        Bus::assertNotDispatched(CreateAssetsFromFileUploads::class);
        Bus::assertNotDispatched(SendEmail::class);

        // Earlier-page values are preserved while the new page's values are merged in.
        $stored = $form->submission($result->submission->id());
        $this->assertEquals('Olaf', $stored->get('name'));
        $this->assertEquals('olaf@example.com', $stored->get('email'));

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_finalizes_the_partial_submission_on_the_final_page()
    {
        Bus::fake();

        $form = $this->multiPageForm();

        // An in-progress partial submission that has already collected the earlier pages' values.
        $partial = tap($form->makeSubmission()->data(['name' => 'Olaf', 'email' => 'olaf@example.com'])->asPartial())->save();

        // Faked after seeding so the seeding's created event is out of scope.
        Event::fake([SubmissionCreated::class, SubmissionFinalized::class]);

        $result = app(SubmitForm::class)
            ->form($form)
            ->page('three')
            ->resume($partial)
            ->submit(['message' => 'Hello']);

        // The partial submission is promoted to a finalized one rather than a new one being created.
        $this->assertEquals($partial->id(), $result->submission->id());
        $this->assertCount(1, $form->querySubmissions()->get());
        $this->assertNull($result->nextPage);
        $this->assertTrue($result->isFinalized());

        $stored = $form->submission($result->submission->id());
        $this->assertFalse($stored->isPartial());
        $this->assertFalse($stored->has('_partial'));

        // Earlier pages' values are preserved while the final page's values are merged in.
        $this->assertEquals('Olaf', $stored->get('name'));
        $this->assertEquals('olaf@example.com', $stored->get('email'));
        $this->assertEquals('Hello', $stored->get('message'));

        // Finalizing fires the completion events once.
        Event::assertDispatched(SubmissionCreated::class, 1);
        Event::assertDispatched(SubmissionFinalized::class, 1);
        Bus::assertDispatched(CreateAssetsFromFileUploads::class, 1);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_returns_to_the_first_page_when_finalizing_without_completing_every_page()
    {
        Bus::fake();
        Event::fake([FormSubmitted::class, SubmissionFinalized::class]);

        $form = $this->multiPageForm();

        // Jump straight to the final page without completing the earlier pages.
        $result = app(SubmitForm::class)
            ->form($form)
            ->page('three')
            ->submit(['message' => 'Hello']);

        // Rather than finalizing, the user is sent back to the first page to fill the form in properly.
        $this->assertEquals('one', $result->nextPage);
        $this->assertFalse($result->isFinalized());
        $this->assertTrue($result->submission->isPartial());

        Event::assertNotDispatched(FormSubmitted::class);
        Event::assertNotDispatched(SubmissionFinalized::class);
        Bus::assertNotDispatched(CreateAssetsFromFileUploads::class);
        Bus::assertNotDispatched(SendEmail::class);

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_finalizes_when_page_logic_legitimately_skips_a_page()
    {
        $form = $this->multiPageFormWithLogic();

        // name=skip satisfies page one's rule, routing straight to page three and skipping page two.
        $first = app(SubmitForm::class)->form($form)->page('one')->submit(['name' => 'skip']);
        $this->assertEquals('three', $first->nextPage);
        $this->assertFalse($first->isFinalized());

        // Completing page three finalizes, because every page on the path actually taken is done.
        $result = app(SubmitForm::class)
            ->form($form)
            ->page('three')
            ->resume($first->submission)
            ->submit(['message' => 'Hello']);

        $this->assertNull($result->nextPage);
        $this->assertTrue($result->isFinalized());

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function a_file_posted_inside_a_group_is_ignored_and_the_groups_other_values_are_kept()
    {
        Storage::fake('local');

        $form = tap(Form::make('grouped')->formFields([
            'fields' => [
                ['handle' => 'email', 'field' => ['type' => 'email']],
                ['handle' => 'details', 'field' => ['type' => 'group', 'fields' => [
                    ['handle' => 'name', 'field' => ['type' => 'text']],
                ]]],
            ],
        ]))->save();

        $files = ['details' => ['x' => UploadedFile::fake()->create('resume.pdf', 10)]];

        $result = app(SubmitForm::class)->form($form)->submit(
            data: array_replace_recursive(['email' => 'test@example.com', 'details' => ['name' => 'Bob']], $files),
            files: $files,
        );

        $this->assertEquals(['name' => 'Bob'], $result->submission->get('details'));
        $this->assertEmpty(Storage::disk('local')->allFiles());

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function a_file_posted_under_a_field_that_isnt_an_upload_field_is_ignored()
    {
        Storage::fake('local');

        $form = tap(Form::make('injected')->formFields([
            'fields' => [
                ['handle' => 'email', 'field' => ['type' => 'email']],
                ['handle' => 'notes', 'field' => ['type' => 'long_answer']],
            ],
        ]))->save();

        $files = [
            'notes' => UploadedFile::fake()->create('notes.pdf', 10),
            'unknown' => UploadedFile::fake()->create('unknown.pdf', 10),
        ];

        $result = app(SubmitForm::class)->form($form)->submit(
            data: array_replace_recursive(['email' => 'test@example.com'], $files),
            files: $files,
        );

        $this->assertNull($result->submission->get('notes'));
        $this->assertNull($result->submission->get('unknown'));
        $this->assertEmpty(Storage::disk('local')->allFiles());

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function files_posted_for_an_upload_field_on_another_page_are_ignored()
    {
        Storage::fake('local');
        Storage::fake('avatars');
        AssetContainer::make('avatars')->disk('avatars')->save();

        $fieldset = Fieldset::make('uploads')->setContents([
            'fields' => [
                ['handle' => 'photo', 'field' => ['type' => 'assets', 'container' => 'avatars']],
                ['handle' => 'attachment', 'field' => ['type' => 'files']],
            ],
        ]);
        Fieldset::shouldReceive('find')->with('uploads')->andReturn($fieldset);

        $form = tap(Form::make('signup')->formFields([
            'pages' => [
                [
                    'id' => 'one',
                    'sections' => [['fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer']]]]],
                ],
                [
                    'id' => 'two',
                    'sections' => [['fields' => [
                        ['import' => 'uploads'],
                        ['handle' => 'resume', 'field' => ['type' => 'upload', 'store' => false]],
                    ]]],
                ],
            ],
        ]))->save();

        $files = [
            'photo' => [UploadedFile::fake()->create('evil.php', 10)],
            'attachment' => [UploadedFile::fake()->create('evil.php', 10)],
            'resume' => [UploadedFile::fake()->create('evil.php', 10)],
        ];

        $result = app(SubmitForm::class)->form($form)->page('one')->submit(
            data: array_replace_recursive(['name' => 'Bob'], $files),
            files: $files,
        );

        $this->assertEquals('two', $result->nextPage);
        $this->assertEmpty(Storage::disk('avatars')->allFiles());
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->assertNull($result->submission->get('photo'));
        $this->assertNull($result->submission->get('attachment'));
        $this->assertNull($result->submission->get('resume'));

        try {
            app(SubmitForm::class)->form($form)->page('two')->resume($result->submission)->submit(data: $files, files: $files);
            $this->fail('The files should have been validated on their own page.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('photo.0', $e->errors());
        }

        $this->assertEmpty(Storage::disk('avatars')->allFiles());

        $form->querySubmissions()->get()->each->delete();
    }

    #[Test]
    public function it_attaches_the_entry_when_unique_instances_is_enabled()
    {
        $this->makeEntry('event-1', ['contact' => []]);

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $result = $this->action()->entry('event-1')->submit(['email' => 'san@holo.com']);

        $this->assertEquals('event-1', $result->submission->get('_entry'));
    }

    #[Test]
    public function it_rejects_the_submission_when_unique_instances_is_enabled_and_no_entry_is_provided()
    {
        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $this->expectException(ValidationException::class);

        $this->action()->submit(['email' => 'san@holo.com']);
    }

    #[Test]
    public function it_rejects_the_submission_when_the_entry_does_not_exist()
    {
        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $this->expectException(ValidationException::class);

        $this->action()->entry('missing')->submit(['email' => 'san@holo.com']);
    }

    #[Test]
    public function it_rejects_the_submission_when_the_entry_doesnt_use_the_form()
    {
        $this->makeEntry('event-1', ['another_form' => []]);

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $this->expectException(ValidationException::class);

        $this->action()->entry('event-1')->submit(['email' => 'san@holo.com']);
    }

    #[Test]
    #[DataProvider('formFieldReferences')]
    public function it_rejects_an_entry_that_only_references_the_form_from_a_form_field($fields, $data)
    {
        Blueprint::make('event')->setNamespace('collections.events')->setContents(['fields' => $fields])->save();

        (new EntryFactory)->collection('events')->id('event-1')->slug('event-one')->data($data)->create();

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $this->expectException(ValidationException::class);

        $this->action()->entry('event-1')->submit(['email' => 'san@holo.com']);
    }

    public static function formFieldReferences(): array
    {
        $form = ['handle' => 'rsvp_form', 'field' => ['type' => 'form', 'max_items' => 1]];
        $instances = ['handle' => 'form_instances', 'field' => ['type' => 'form_instances']];

        return [
            'top level form field' => [
                [$form],
                ['rsvp_form' => 'contact'],
            ],
            'form field in a replicator' => [
                [['handle' => 'blocks', 'field' => ['type' => 'replicator', 'sets' => ['rsvp' => ['fields' => [$form]]]]]],
                ['blocks' => [['type' => 'rsvp', 'rsvp_form' => 'contact']]],
            ],
            'nested form instances field' => [
                [['handle' => 'blocks', 'field' => ['type' => 'replicator', 'sets' => ['rsvp' => ['fields' => [$instances]]]]]],
                ['blocks' => [['type' => 'rsvp', 'form_instances' => ['contact' => []]]]],
            ],
        ];
    }

    #[Test]
    public function it_accepts_each_form_enabled_on_the_entry()
    {
        $this->makeEntry('event-1', ['contact' => [], 'feedback' => []]);

        $feedback = tap(Form::make('feedback')->set('unique_instances', true)->set('unique_instances_collections', ['events'])->formFields([
            'pages' => [['id' => 'main', 'sections' => [['fields' => [['handle' => 'rating', 'field' => ['type' => 'short_answer']]]]]]],
        ]))->save();

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $contactResult = $this->action()->entry('event-1')->submit(['email' => 'san@holo.com']);
        $feedbackResult = app(SubmitForm::class)->form($feedback)->page('main')->entry('event-1')->submit(['rating' => '5']);

        $this->assertEquals('event-1', $contactResult->submission->get('_entry'));
        $this->assertEquals('event-1', $feedbackResult->submission->get('_entry'));

        $feedback->submissions()->each->delete();
    }

    #[Test]
    public function it_rejects_the_submission_when_the_form_no_longer_targets_the_entrys_collection()
    {
        $this->makeEntry('event-1', ['contact' => []]);

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['pages'])->save();

        $this->expectException(ValidationException::class);

        $this->action()->entry('event-1')->submit(['email' => 'san@holo.com']);
    }

    #[Test]
    public function it_ignores_the_entry_when_unique_instances_is_disabled()
    {
        (new EntryFactory)->collection('events')->id('event-1')->slug('event-one')->create();

        $result = $this->action()->entry('event-1')->submit(['email' => 'san@holo.com']);

        $this->assertFalse($result->submission->has('entry'));
    }

    #[Test]
    public function it_starts_a_fresh_submission_when_resuming_a_partial_from_another_entry()
    {
        $this->makeEntry('event-1', ['contact' => []]);
        $this->makeEntry('event-2', ['contact' => []]);

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $partial = tap($this->form->makeSubmission()->data(['_entry' => 'event-1', 'email' => 'san@holo.com'])->asPartial())->save();

        $result = $this->action()->entry('event-2')->resume($partial)->submit(['email' => 'foba@bett.com']);

        $this->assertNotEquals($partial->id(), $result->submission->id());
        $this->assertEquals('event-2', $result->submission->get('_entry'));
        $this->assertEquals('event-1', $this->form->submission($partial->id())->get('_entry'));
        $this->assertEquals('san@holo.com', $this->form->submission($partial->id())->get('email'));
    }

    #[Test]
    public function it_resumes_a_partial_from_the_same_entry()
    {
        $this->makeEntry('event-1', ['contact' => []]);

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $partial = tap($this->form->makeSubmission()->data(['_entry' => 'event-1'])->asPartial())->save();

        $result = $this->action()->entry('event-1')->resume($partial)->submit(['email' => 'san@holo.com']);

        $this->assertEquals($partial->id(), $result->submission->id());
    }

    #[Test]
    public function it_attaches_the_root_entry_when_submitted_from_a_localization()
    {
        $this->makeLocalizedEntry('event-1', ['contact' => []]);

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $result = $this->action()->entry('event-1-fr')->submit(['email' => 'san@holo.com']);

        $this->assertEquals('event-1', $result->submission->get('_entry'));
    }

    #[Test]
    public function it_resumes_a_partial_started_on_another_localization_of_the_entry()
    {
        $this->makeLocalizedEntry('event-1', ['contact' => []]);

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $partial = tap($this->form->makeSubmission()->data(['_entry' => 'event-1'])->asPartial())->save();

        $result = $this->action()->entry('event-1-fr')->resume($partial)->submit(['email' => 'san@holo.com']);

        $this->assertEquals($partial->id(), $result->submission->id());
        $this->assertEquals('event-1', $result->submission->get('_entry'));
    }

    #[Test]
    public function it_rejects_a_localizations_submission_once_the_shared_limit_is_reached()
    {
        $this->makeLocalizedEntry('event-1', ['contact' => ['submission_limit' => 1]]);

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $this->action()->entry('event-1')->submit(['email' => 'san@holo.com']);

        $this->expectException(FormRestrictedException::class);

        $this->action()->entry('event-1-fr')->submit(['email' => 'foba@bett.com']);
    }

    #[Test]
    public function it_rejects_the_submission_when_an_entry_override_restricts_the_form()
    {
        $this->makeEntry('event-1', ['contact' => ['close_date' => '2020-01-01 09:00']]);

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $this->expectException(FormRestrictedException::class);

        $this->action()->entry('event-1')->submit(['email' => 'san@holo.com']);
    }

    #[Test]
    public function it_ignores_unique_instances_when_forms_pro_is_not_installed()
    {
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturnFalse();
        Blink::forget('forms-pro-installed');

        $this->form->set('unique_instances', true)->set('unique_instances_collections', ['events'])->save();

        $result = $this->action()->submit(['email' => 'san@holo.com']);

        $this->assertFalse($result->submission->has('entry'));
    }

    private function makeEntry(string $id, array $formInstances): void
    {
        Blueprint::make('event')->setNamespace('collections.events')->setContents(['fields' => [
            ['handle' => 'form_instances', 'field' => ['type' => 'form_instances']],
        ]])->save();

        (new EntryFactory)->collection('events')->id($id)->slug($id)->data(['form_instances' => $formInstances])->create();
    }

    private function makeLocalizedEntry(string $id, array $formInstances): void
    {
        $this->setSites([
            'en' => ['url' => '/', 'locale' => 'en'],
            'fr' => ['url' => '/fr/', 'locale' => 'fr'],
        ]);

        $this->makeEntry($id, $formInstances);

        Collection::findByHandle('events')->sites(['en', 'fr'])->save();

        Entry::find($id)->makeLocalization('fr')->id($id.'-fr')->save();
    }

    private function uploadForm(bool $honeypot = false)
    {
        $form = Form::make('uploads');

        if ($honeypot) {
            $form->honeypot('winnie');
        }

        return tap($form->formFields([
            'pages' => [
                [
                    'id' => 'main',
                    'sections' => [
                        [
                            'fields' => [
                                ['handle' => 'email', 'field' => ['type' => 'email']],
                                ['handle' => 'avatar', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars']],
                            ],
                        ],
                    ],
                ],
            ],
        ]), fn ($f) => $f->save());
    }

    private function assetsForm(bool $honeypot = false, bool $withUpload = false)
    {
        $form = Form::make('assets_uploads');

        if ($honeypot) {
            $form->honeypot('winnie');
        }

        $fields = [
            ['handle' => 'email', 'field' => ['type' => 'email']],
            ['handle' => 'photo', 'field' => ['type' => 'assets', 'container' => 'avatars']],
        ];

        if ($withUpload) {
            $fields[] = ['handle' => 'avatar', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars']];
        }

        return tap($form->formFields([
            'pages' => [['id' => 'main', 'sections' => [['fields' => $fields]]]],
        ]), fn ($f) => $f->save());
    }

    private function multiPageUploadForm(bool $withAssets = false)
    {
        $pageTwoFields = [
            ['handle' => 'email', 'field' => ['type' => 'email']],
            ['handle' => 'resume', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars']],
        ];

        if ($withAssets) {
            $pageTwoFields[] = ['handle' => 'photo', 'field' => ['type' => 'assets', 'container' => 'avatars']];
        }

        return tap(Form::make('multi_uploads')->formFields([
            'pages' => [
                [
                    'id' => 'one',
                    'sections' => [['fields' => [
                        ['handle' => 'avatar', 'field' => ['type' => 'upload', 'store' => true, 'container' => 'avatars']],
                    ]]],
                ],
                [
                    'id' => 'two',
                    'sections' => [['fields' => $pageTwoFields]],
                ],
            ],
        ]), fn ($f) => $f->save());
    }
}
