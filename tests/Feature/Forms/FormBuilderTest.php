<?php

namespace Tests\Feature\Forms;

use Facades\Statamic\Console\Processes\Composer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Fieldset;
use Statamic\Facades\File;
use Statamic\Facades\Form;
use Statamic\Facades\User;
use Statamic\Fields\Fieldtype;
use Statamic\Fieldtypes\Link;
use Statamic\Fieldtypes\Text;
use Statamic\Forms\Fields\FormFieldtype;
use Tests\FakesRoles;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class FormBuilderTest extends TestCase
{
    use FakesRoles;
    use PreventSavingStacheItemsToDisk;

    protected function setUp(): void
    {
        parent::setUp();

        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(false)->byDefault();
    }

    #[Test]
    public function it_shows_the_form_builder_if_you_have_permission()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('forms/Builder')
                ->has('form')
                ->has('initialFormFields')
                ->has('fieldtypes')
                ->has('action')
            );
    }

    #[Test]
    public function it_shows_the_form_builder_with_the_edit_forms_permission()
    {
        $this->setTestRoles(['test' => ['access cp', 'edit forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page->component('forms/Builder'));
    }

    #[Test]
    public function it_shows_the_form_builder_with_the_edit_form_permission()
    {
        $this->setTestRoles(['test' => ['access cp', 'edit test form']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page->component('forms/Builder'));
    }

    #[Test]
    public function it_shows_the_form_builder_with_the_configure_form_fields_permission()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure form fields']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page->component('forms/Builder'));
    }

    #[Test]
    public function it_denies_access_if_you_dont_have_permission()
    {
        $this->setTestRoles(['test' => ['access cp']]);
        $user = tap(User::make()->assignRole('test'))->save();
        $form = tap(Form::make('test'))->save();

        $this
            ->from('/original')
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertRedirect('/original')
            ->assertSessionHas('error');
    }

    #[Test]
    public function it_denies_access_with_only_submission_permissions()
    {
        $this->setTestRoles(['test' => ['access cp', 'view form submissions', 'view test form submissions']]);
        $user = tap(User::make()->assignRole('test'))->save();
        $form = tap(Form::make('test'))->save();

        $this
            ->from('/original')
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertRedirect('/original')
            ->assertSessionHas('error');
    }

    #[Test]
    public function it_provides_initial_form_fields()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();

        $form = tap(Form::make('test')->formFields([
            'pages' => [
                [
                    'sections' => [
                        [
                            'display' => 'Main Section',
                            'fields' => [
                                ['handle' => 'name', 'field' => ['type' => 'short_answer', 'display' => 'Name']],
                                ['handle' => 'email', 'field' => ['type' => 'short_answer', 'display' => 'Email']],
                            ],
                        ],
                    ],
                ],
            ],
        ]))->save();

        $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('forms/Builder')
                ->has('initialFormFields.pages', 1)
                ->has('initialFormFields.pages.0.sections', 1)
                ->has('initialFormFields.pages.0.sections.0.fields', 2)
            );
    }

    #[Test]
    public function it_round_trips_sections_without_adding_a_display_or_losing_other_keys()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = tap(User::make()->assignRole('test'))->save();

        $sections = [
            [
                'instructions' => 'Tell us about yourself',
                'custom' => 'value',
                'fields' => [
                    ['handle' => 'name', 'field' => ['type' => 'short_answer', 'display' => 'Name']],
                ],
            ],
            [
                'display' => 'Contact',
                'fields' => [
                    ['handle' => 'email', 'field' => ['type' => 'email', 'display' => 'Email']],
                ],
            ],
        ];

        $form = tap(Form::make('test')->formFields(['sections' => $sections]))->save();

        $response = $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('forms/Builder')
                ->missing('initialFormFields.pages.0.sections.0.display')
                ->where('initialFormFields.pages.0.sections.0.instructions', 'Tell us about yourself')
                ->where('initialFormFields.pages.0.sections.0.custom', 'value')
                ->where('initialFormFields.pages.0.sections.1.display', 'Contact')
                ->etc()
            );

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $response->viewData('page')['props']['initialFormFields'])
            ->assertSuccessful();

        $this->assertSame($sections, Form::find('test')->formFields()->sections()->all());
    }

    #[Test]
    public function it_provides_available_fieldtypes()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $response = $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful();

        $fieldtypes = $response->viewData('page')['props']['fieldtypes'];
        $this->assertTrue(collect($fieldtypes)->contains('handle', 'short_answer'));
    }

    #[Test]
    public function it_includes_regular_fieldtypes_made_selectable_via_deprecated_method()
    {
        Link::makeSelectableInForms();

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $response = $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful();

        $fieldtypes = collect($response->viewData('page')['props']['fieldtypes']);
        $linkFieldtype = $fieldtypes->firstWhere('handle', 'link');

        $this->assertNotNull($linkFieldtype);
        $this->assertEquals([], $linkFieldtype['categories']);
    }

    #[Test]
    public function it_excludes_form_fieldtypes_when_wrapped_fieldtype_is_made_unselectable()
    {
        Text::makeUnselectableInForms();

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $response = $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful();

        $fieldtypes = collect($response->viewData('page')['props']['fieldtypes']);

        $this->assertNull($fieldtypes->firstWhere('handle', 'short_answer'));
    }

    #[Test]
    public function it_can_update_form_fields()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'display' => null,
                    'instructions' => null,
                    'button_label' => null,
                    'previous_page_label' => null,
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Contact Info',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'name',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => [
                                        'type' => 'short_answer',
                                        'display' => 'Your Name',
                                        'placeholder' => 'Enter your name',
                                    ],
                                ],
                                [
                                    '_id' => 'field2',
                                    'handle' => 'email',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => [
                                        'type' => 'short_answer',
                                        'display' => 'Email Address',
                                        'placeholder' => 'Enter your email',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();

        $form = Form::find('test');
        $formFields = $form->formFields();

        $this->assertCount(1, $formFields->pages());
        $this->assertCount(1, $formFields->pages()[0]['sections']);
        $this->assertCount(2, $formFields->pages()[0]['sections'][0]['fields']);
        $this->assertEquals('name', $formFields->pages()[0]['sections'][0]['fields'][0]['handle']);
        $this->assertEquals('email', $formFields->pages()[0]['sections'][0]['fields'][1]['handle']);
    }

    #[Test]
    #[DataProvider('nestedConfigFieldProvider')]
    public function it_can_update_form_fields_using_addon_fieldtypes_with_nested_config_fields($configField, $value)
    {
        $this->registerAddonFieldtypeWithConfigField($configField);

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'favourite',
                                    'type' => 'inline',
                                    'fieldtype' => 'choice_list',
                                    'config' => [
                                        'type' => 'choice_list',
                                        'display' => 'Favourite',
                                        'choices' => $value,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->post(cp_route('forms.builder.fields.edit', $form->handle()), [
                'type' => 'choice_list',
                'values' => $payload['pages'][0]['sections'][0]['fields'][0]['config'],
            ])
            ->assertSuccessful();

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();

        $field = Form::find('test')->formFields()->pages()[0]['sections'][0]['fields'][0];

        $this->assertEquals('favourite', $field['handle']);
        $this->assertEquals($value, $field['field']['choices']);
    }

    public static function nestedConfigFieldProvider()
    {
        $fields = [['handle' => 'value', 'field' => ['type' => 'text']]];

        return [
            'grid' => [
                ['type' => 'grid', 'fields' => $fields],
                [['value' => 'Apple']],
            ],
            'replicator' => [
                ['type' => 'replicator', 'sets' => ['main' => ['sets' => ['choice' => ['fields' => $fields]]]]],
                [['type' => 'choice', 'value' => 'Apple']],
            ],
            'group' => [
                ['type' => 'group', 'fields' => $fields],
                ['value' => 'Apple'],
            ],
        ];
    }

    #[Test]
    public function it_validates_addon_fieldtype_config_fields_using_their_validation_rules()
    {
        $this->registerAddonFieldtypeWithConfigField(['type' => 'text', 'validate' => 'numeric']);

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = fn ($value) => [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'favourite',
                                    'type' => 'inline',
                                    'fieldtype' => 'choice_list',
                                    'config' => [
                                        'type' => 'choice_list',
                                        'display' => 'Favourite',
                                        'choices' => $value,
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload('not a number'))
            ->assertSessionHasErrors('field1.choices');

        $this->assertEmpty(Form::find('test')->formFields()->pages()[0]['sections']);

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload('5'))
            ->assertSuccessful();

        $this->assertEquals('5', Form::find('test')->formFields()->pages()[0]['sections'][0]['fields'][0]['field']['choices']);
    }

    #[Test]
    public function it_denies_update_without_permission()
    {
        $this->setTestRoles(['test' => ['access cp']]);
        $user = tap(User::make()->assignRole('test'))->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->from('/original')
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertRedirect('/original')
            ->assertSessionHas('error');
    }

    #[Test]
    public function it_validates_field_configs_and_returns_errors_keyed_by_field_id()
    {
        $this->registerFieldtypeWithRequiredConfig();

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'abc123',
                                    'handle' => 'my_field',
                                    'type' => 'inline',
                                    'fieldtype' => 'test_required_config',
                                    'config' => [
                                        'type' => 'test_required_config',
                                        'display' => 'My Field',
                                        // 'required_option' is required but missing
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload);

        $response->assertSessionHasErrors();
        $errors = $response->exception->errors();

        // Errors should be keyed by field _id with dot notation
        $this->assertArrayHasKey('abc123.required_option', $errors);
    }

    #[Test]
    public function it_validates_multiple_fields_and_returns_all_errors()
    {
        $this->registerFieldtypeWithRequiredConfig();

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1_id',
                                    'handle' => 'field1',
                                    'type' => 'inline',
                                    'fieldtype' => 'test_required_config',
                                    'config' => [
                                        'type' => 'test_required_config',
                                        // missing required_option
                                    ],
                                ],
                                [
                                    '_id' => 'field2_id',
                                    'handle' => 'field2',
                                    'type' => 'inline',
                                    'fieldtype' => 'test_required_config',
                                    'config' => [
                                        'type' => 'test_required_config',
                                        // missing required_option
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $response = $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload);

        $response->assertSessionHasErrors();
        $errors = $response->exception->errors();

        // Both field errors should be present
        $this->assertArrayHasKey('field1_id.required_option', $errors);
        $this->assertArrayHasKey('field2_id.required_option', $errors);
    }

    #[Test]
    public function it_validates_that_fields_have_a_handle()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => null,
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => ['type' => 'short_answer', 'display' => 'Name'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSessionHasErrors(['field1.handle']);
    }

    #[Test]
    #[DataProvider('invalidHandles')]
    public function it_validates_the_handle($handle)
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => $handle,
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => ['type' => 'short_answer', 'display' => 'Name'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSessionHasErrors(['field1.handle']);
    }

    public static function invalidHandles(): array
    {
        return [
            'starts with a number' => ['1invalid'],
            'invalid characters' => ['not valid'],
            'starts with an underscore' => ['_partial'],
            'reserved word' => ['if'],
            'reserved forms word: date' => ['date'],
            'reserved forms word: message' => ['message'],
            'reserved forms word: messages' => ['messages'],
        ];
    }

    #[Test]
    #[DataProvider('internalSubmissionKeyHandles')]
    public function it_allows_handles_matching_internal_submission_keys_without_the_underscore($handle)
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => $handle,
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => ['type' => 'short_answer', 'display' => 'Name'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSessionHasNoErrors();

        $this->assertTrue(Form::find('test')->blueprint()->hasField($handle));
    }

    public static function internalSubmissionKeyHandles(): array
    {
        return [
            'partial' => ['partial'],
            'site' => ['site'],
            'spam' => ['spam'],
        ];
    }

    #[Test]
    public function it_can_update_with_multiple_pages()
    {
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'display' => 'Personal Info',
                    'instructions' => 'Please provide your personal information.',
                    'button_label' => 'Next',
                    'show_previous_button' => false,
                    'previous_page_label' => null,
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'name',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => [
                                        'type' => 'short_answer',
                                        'display' => 'Name',
                                        'placeholder' => 'Your name',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
                [
                    '_id' => 'page2',
                    'display' => 'Contact Info',
                    'instructions' => 'How can we reach you?',
                    'button_label' => 'Submit',
                    'show_previous_button' => true,
                    'previous_page_label' => 'Go Back',
                    'sections' => [
                        [
                            '_id' => 'section2',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field2',
                                    'handle' => 'email',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => [
                                        'type' => 'short_answer',
                                        'display' => 'Email',
                                        'placeholder' => 'Your email',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();

        $form = Form::find('test');
        $formFields = $form->formFields();

        $this->assertCount(2, $formFields->pages());
        $this->assertEquals('Personal Info', $formFields->pages()[0]['display']);
        $this->assertEquals('Contact Info', $formFields->pages()[1]['display']);
        $this->assertFalse($formFields->pages()[0]['show_previous_button']);
        $this->assertTrue($formFields->pages()[1]['show_previous_button']);
        $this->assertEquals('Go Back', $formFields->pages()[1]['previous_page_label']);
    }

    #[Test]
    public function it_can_update_with_multiple_sections()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Personal',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'name',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => [
                                        'type' => 'short_answer',
                                        'display' => 'Name',
                                        'placeholder' => 'Your name',
                                    ],
                                ],
                            ],
                        ],
                        [
                            '_id' => 'section2',
                            'display' => 'Contact',
                            'fields' => [
                                [
                                    '_id' => 'field2',
                                    'handle' => 'email',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => [
                                        'type' => 'short_answer',
                                        'display' => 'Email',
                                        'placeholder' => 'Your email',
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();

        $form = Form::find('test');
        $formFields = $form->formFields();

        $this->assertCount(2, $formFields->pages()[0]['sections']);
        $this->assertEquals('Personal', $formFields->pages()[0]['sections'][0]['display']);
        $this->assertEquals('Contact', $formFields->pages()[0]['sections'][1]['display']);
    }

    #[Test]
    public function it_does_not_save_builder_state_on_sections()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'collapsed' => true,
                            'display' => '',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'name',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => ['type' => 'short_answer', 'display' => 'Name'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();

        $this->assertSame([
            ['fields' => [['handle' => 'name', 'field' => ['type' => 'short_answer', 'display' => 'Name']]]],
        ], Form::find('test')->formFields()->sections()->all());
    }

    #[Test]
    public function it_skips_validation_for_import_fields()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $fieldset = Fieldset::make('some_fieldset')->setContents(['fields' => []]);
        Fieldset::shouldReceive('find')->with('some_fieldset')->andReturn($fieldset);

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'import1',
                                    'type' => 'import',
                                    'fieldset' => 'some_fieldset',
                                    'prefix' => null,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();
    }

    #[Test]
    public function it_validates_that_imported_fieldsets_exist()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'import1',
                                    'type' => 'import',
                                    'fieldset' => 'missing',
                                    'prefix' => null,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSessionHasErrors(['import1.fieldset' => 'Fieldset missing does not exist.']);

        $this->assertEmpty(Form::find('test')->formFields()->items());
    }

    #[Test]
    public function it_validates_that_fieldtypes_exist()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'name',
                                    'type' => 'inline',
                                    'fieldtype' => 'missing',
                                    'config' => ['type' => 'missing', 'display' => 'Name'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSessionHasErrors(['field1.fieldtype' => 'Fieldtype missing does not exist.']);
    }

    #[Test]
    #[DataProvider('malformedFieldProvider')]
    public function it_validates_malformed_fields($field, $error)
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        ['_id' => 'section1', 'display' => 'Section', 'fields' => [$field]],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSessionHasErrors("pages.0.sections.0.fields.0.{$error}");
    }

    public static function malformedFieldProvider()
    {
        return [
            'missing id' => [['type' => 'import', 'fieldset' => 'contact'], '_id'],
            'missing type' => [['_id' => 'field1', 'handle' => 'name', 'fieldtype' => 'short_answer'], 'type'],
            'unknown type' => [['_id' => 'field1', 'handle' => 'name', 'type' => 'unknown', 'fieldtype' => 'short_answer'], 'type'],
            'inline field without fieldtype' => [['_id' => 'field1', 'handle' => 'name', 'type' => 'inline', 'config' => []], 'fieldtype'],
            'reference field without fieldtype' => [['_id' => 'field1', 'handle' => 'name', 'type' => 'reference', 'field_reference' => 'contact.name'], 'fieldtype'],
            'import without fieldset' => [['_id' => 'import1', 'type' => 'import'], 'fieldset'],
        ];
    }

    #[Test]
    public function it_filters_out_link_fields_placeholders_when_saving()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'placeholder1',
                                    'type' => 'link_fields',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();

        $form = Form::find('test');
        $this->assertEmpty($form->formFields()->pages()[0]['sections'][0]['fields'] ?? []);
    }

    #[Test]
    public function it_validates_duplicate_handles_from_inline_fields()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'name',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => ['type' => 'short_answer', 'display' => 'Name'],
                                ],
                                [
                                    '_id' => 'field2',
                                    'handle' => 'name',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => ['type' => 'short_answer', 'display' => 'Name Again'],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSessionHasErrors(['field1.handle', 'field2.handle']);
    }

    #[Test]
    public function it_validates_duplicate_handles_from_fieldset_import()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $fieldset = Fieldset::make('contact')->setContents([
            'fields' => [
                ['handle' => 'name', 'field' => ['type' => 'text']],
                ['handle' => 'email', 'field' => ['type' => 'text']],
            ],
        ]);
        Fieldset::shouldReceive('find')->with('contact')->andReturn($fieldset);

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'name',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => ['type' => 'short_answer', 'display' => 'Name'],
                                ],
                                [
                                    '_id' => 'import1',
                                    'type' => 'import',
                                    'fieldset' => 'contact',
                                    'prefix' => null,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSessionHasErrors(['field1.handle', 'import1.handle']);
    }

    #[Test]
    public function it_allows_fieldset_import_with_prefix_to_avoid_duplicates()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $fieldset = Fieldset::make('contact')->setContents([
            'fields' => [
                ['handle' => 'name', 'field' => ['type' => 'text']],
            ],
        ]);
        Fieldset::shouldReceive('find')->with('contact')->andReturn($fieldset);

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [
                                [
                                    '_id' => 'field1',
                                    'handle' => 'name',
                                    'type' => 'inline',
                                    'fieldtype' => 'short_answer',
                                    'config' => ['type' => 'short_answer', 'display' => 'Name'],
                                ],
                                [
                                    '_id' => 'import1',
                                    'type' => 'import',
                                    'fieldset' => 'contact',
                                    'prefix' => 'contact_',
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();
    }

    #[Test]
    public function it_can_save_page_rules()
    {
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'rules' => [
                        [
                            '_id' => 'rule1',
                            'conditions' => [
                                [
                                    '_id' => 'cond1',
                                    'field' => 'favorite_color',
                                    'operator' => 'equals',
                                    'value' => 'blue',
                                ],
                                [
                                    '_id' => 'cond2',
                                    'join' => 'or',
                                    'field' => 'age',
                                    'operator' => 'contains',
                                    'value' => '21',
                                ],
                            ],
                            'destination' => 'page2',
                        ],
                    ],
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'display' => 'Section',
                            'fields' => [],
                        ],
                    ],
                ],
                [
                    '_id' => 'page2',
                    'sections' => [
                        [
                            '_id' => 'section2',
                            'display' => 'Section',
                            'fields' => [],
                        ],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();

        $form = Form::find('test');
        $rules = $form->formFields()->pages()[0]['rules'];

        $this->assertCount(1, $rules);
        $this->assertEquals('page2', $rules[0]['destination']);
        $this->assertCount(2, $rules[0]['conditions']);
        $this->assertEquals('favorite_color', $rules[0]['conditions'][0]['field']);
        $this->assertEquals('or', $rules[0]['conditions'][1]['join']);
        $this->assertArrayNotHasKey('_id', $rules[0]);
        $this->assertArrayNotHasKey('_id', $rules[0]['conditions'][0]);
    }

    #[Test]
    public function it_filters_out_incomplete_page_rules()
    {
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'rules' => [
                        [
                            '_id' => 'rule1',
                            'conditions' => [
                                ['_id' => 'cond1', 'field' => null, 'operator' => 'equals', 'value' => null],
                            ],
                            'destination' => 'page2',
                        ],
                        [
                            '_id' => 'rule2',
                            'conditions' => [
                                ['_id' => 'cond2', 'field' => 'name', 'operator' => 'equals', 'value' => 'test'],
                            ],
                            'destination' => null,
                        ],
                        [
                            '_id' => 'rule3',
                            'conditions' => [
                                ['_id' => 'cond3', 'field' => 'name', 'operator' => 'equals', 'value' => 'valid'],
                            ],
                            'destination' => 'page2',
                        ],
                    ],
                    'sections' => [
                        ['_id' => 'section1', 'display' => 'Section', 'fields' => []],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();

        $form = Form::find('test');
        $rules = $form->formFields()->pages()[0]['rules'] ?? [];

        $this->assertCount(1, $rules);
        $this->assertEquals('valid', $rules[0]['conditions'][0]['value']);
    }

    #[Test]
    public function it_saves_page_rule_conditions_with_a_false_value()
    {
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();
        $form = tap(Form::make('test'))->save();

        $payload = [
            'pages' => [
                [
                    '_id' => 'page1',
                    'rules' => [
                        [
                            '_id' => 'rule1',
                            'conditions' => [
                                ['_id' => 'cond1', 'field' => 'subscribed', 'operator' => 'equals', 'value' => false],
                            ],
                            'destination' => 'page2',
                        ],
                    ],
                    'sections' => [
                        ['_id' => 'section1', 'display' => 'Section', 'fields' => []],
                    ],
                ],
                [
                    '_id' => 'page2',
                    'sections' => [
                        ['_id' => 'section2', 'display' => 'Section', 'fields' => []],
                    ],
                ],
            ],
        ];

        $this
            ->actingAs($user)
            ->patch(cp_route('forms.builder.update', $form->handle()), $payload)
            ->assertSuccessful();

        $rules = Form::find('test')->formFields()->pages()[0]['rules'];

        $this->assertCount(1, $rules);
        $this->assertCount(1, $rules[0]['conditions']);
        $this->assertFalse($rules[0]['conditions'][0]['value']);
    }

    #[Test]
    public function it_loads_page_rules_with_ids_for_vue()
    {
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = User::make()->assignRole('test')->save();

        $form = tap(Form::make('test')->formFields([
            'pages' => [
                [
                    'rules' => [
                        [
                            'conditions' => [
                                ['field' => 'name', 'operator' => 'equals', 'value' => 'test'],
                            ],
                            'destination' => 'page2',
                        ],
                    ],
                    'sections' => [
                        ['display' => 'Section', 'fields' => []],
                    ],
                ],
            ],
        ]))->save();

        $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('forms/Builder')
                ->has('initialFormFields.pages.0.rules', 1)
                ->has('initialFormFields.pages.0.rules.0._id')
                ->has('initialFormFields.pages.0.rules.0.conditions.0._id')
                ->where('initialFormFields.pages.0.rules.0.destination', 'page2')
            );
    }

    private function registerFieldtypeWithRequiredConfig(): void
    {
        $formFieldtype = new class extends FormFieldtype
        {
            public static $handle = 'test_required_config';

            public function configFieldItems(): array
            {
                return [
                    'required_option' => ['type' => 'text', 'validate' => 'required'],
                ];
            }

            public function toFieldArray(): array
            {
                return ['type' => 'text'];
            }
        };

        $formFieldtype::register();
    }

    private function registerAddonFieldtypeWithConfigField(array $configField): void
    {
        $fieldtype = new class extends Fieldtype
        {
            public static $handle = 'choice_list';
            public static $configField;
            protected $selectableInForms = true;

            protected function configFieldItems(): array
            {
                return ['choices' => self::$configField];
            }
        };

        $fieldtype::$configField = $configField;
        $fieldtype::register();
    }

    private function makeMultiPageForm($pages = 2)
    {
        $pages = collect(range(1, $pages))->map(fn ($i) => [
            'id' => "page_{$i}",
            'display' => "Page {$i}",
            'sections' => [['fields' => [['handle' => "field_{$i}", 'field' => ['type' => 'short_answer', 'display' => "Field {$i}"]]]]],
        ])->all();

        return tap(Form::make('test')->formFields(['pages' => $pages]))->save();
    }

    private function multiPagePayload()
    {
        return [
            'pages' => [
                [
                    '_id' => 'main',
                    'sections' => [
                        [
                            '_id' => 'section1',
                            'fields' => [
                                ['_id' => 'f1', 'handle' => 'field_1', 'type' => 'inline', 'fieldtype' => 'short_answer', 'config' => ['type' => 'short_answer', 'display' => 'Field 1']],
                                ['_id' => 'f2', 'handle' => 'field_2', 'type' => 'inline', 'fieldtype' => 'short_answer', 'config' => ['type' => 'short_answer', 'display' => 'Field 2']],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    #[Test]
    public function it_shows_the_forms_pro_required_page_for_a_multi_page_form_without_forms_pro()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = tap(User::make()->assignRole('test'))->save();
        $form = $this->makeMultiPageForm();

        $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('forms/FormsProRequired')
                ->has('form')
                ->missing('initialFormFields')
                ->missing('action')
                ->etc()
            );
    }

    #[Test]
    public function it_refuses_to_save_a_multi_page_form_without_forms_pro()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = tap(User::make()->assignRole('test'))->save();
        $form = $this->makeMultiPageForm();
        $contents = $form->formFields()->contents();
        $yaml = File::get($form->path());

        $this
            ->actingAs($user)
            ->patchJson(cp_route('forms.builder.update', $form->handle()), $this->multiPagePayload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pages' => __('statamic::messages.form_forms_pro_required')]);

        $this->assertSame($contents, Form::find('test')->formFields()->contents());
        $this->assertSame($yaml, File::get($form->path()));
    }

    #[Test]
    public function it_edits_a_multi_page_form_with_forms_pro()
    {
        Composer::shouldReceive('isInstalled')->with('statamic/forms-pro')->andReturn(true);

        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = tap(User::make()->assignRole('test'))->save();
        $form = $this->makeMultiPageForm();

        $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page->component('forms/Builder')->has('initialFormFields.pages', 2)->etc());

        $this
            ->actingAs($user)
            ->patchJson(cp_route('forms.builder.update', $form->handle()), $this->multiPagePayload())
            ->assertSuccessful();
    }

    #[Test]
    public function it_edits_a_single_page_form_stored_as_pages_without_forms_pro()
    {
        $this->setTestRoles(['test' => ['access cp', 'configure forms']]);
        $user = tap(User::make()->assignRole('test'))->save();
        $form = $this->makeMultiPageForm(1);

        $this
            ->actingAs($user)
            ->get(cp_route('forms.builder.edit', $form->handle()))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page->component('forms/Builder')->has('initialFormFields.pages', 1)->etc());

        $this
            ->actingAs($user)
            ->patchJson(cp_route('forms.builder.update', $form->handle()), $this->multiPagePayload())
            ->assertSuccessful();
    }
}
