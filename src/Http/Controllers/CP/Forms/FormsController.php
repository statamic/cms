<?php

namespace Statamic\Http\Controllers\CP\Forms;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use InvalidArgumentException;
use Statamic\Contracts\Forms\Form as FormContract;
use Statamic\CP\Column;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Captcha;
use Statamic\Facades\Form;
use Statamic\Facades\FormConnector;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\Http\Controllers\CP\CpController;
use Statamic\Http\Controllers\CP\Forms\Concerns\ProvidesFormAbilities;
use Statamic\Http\Controllers\CP\Forms\Concerns\ProvidesFormProps;
use Statamic\Rules\Handle;
use Statamic\Statamic;
use Statamic\Support\Str;

use function Statamic\trans as __;

class FormsController extends CpController
{
    use ProvidesFormAbilities, ProvidesFormProps;

    public function index(Request $request)
    {
        $this->authorize('index', FormContract::class);

        $user = User::current();

        $columns = [Column::make('title')->label(__('Title'))];

        $forms = Form::all()->filter(fn ($form) => $user->can('view', $form));

        if ($forms->contains(fn ($form) => $user->can('viewSubmissions', $form))) {
            $columns[] = Column::make('submissions')->label(__('Submissions'));
        }

        if ($forms->contains(fn ($form) => $user->can('editConnections', $form))) {
            $columns[] = Column::make('connections')->label(__('Connections'));
        }

        $forms = $forms
            ->map(function ($form) use ($user) {
                $canViewSubmissions = $user->can('viewSubmissions', $form);
                $canEdit = $user->can('edit', $form);
                $canEditConnections = $user->can('editConnections', $form);

                return [
                    'id' => $form->handle(),
                    'title' => __($form->title()),
                    'status' => $form->status(),
                    'submissions' => $canViewSubmissions ? $form->querySubmissions()->where('site', Site::selected())->whereStatus('finalized')->count() : null,
                    'connections' => $canEditConnections ? FormConnector::all()->sum(fn ($connector) => $connector->forForm($form)->count() ?? 0) : null,
                    'show_url' => $form->showUrl(),
                    'submissions_url' => $form->submissionsUrl(),
                    'connect_url' => cp_route('forms.connect.index', $form->handle()),
                    'edit_url' => $form->editUrl(),
                    'can_edit' => $canEdit,
                    'can_edit_connections' => $canEditConnections,
                    'can_view_submissions' => $canViewSubmissions,
                ];
            })
            ->values();

        return Inertia::render('forms/Index', [
            'forms' => $forms,
            'initialColumns' => $columns,
            'actionUrl' => cp_route('forms.actions.run'),
            'canCreate' => $user->can('create', FormContract::class) && $this->canCreateAdditionalForms(),
            'createUrl' => cp_route('forms.create'),
            'configureEmailUrl' => cp_route('utilities.email'),
        ]);
    }

    public function show(Request $request, $form)
    {
        $this->authorize('view', $form);

        $user = User::current();

        if ($url = $this->sameTabUrl($request, $form)) {
            return redirect($url);
        }

        if (
            $user->can('editFields', $form)
            && ($user->cant('viewSubmissions', $form) || $form->querySubmissions()->count() === 0)
        ) {
            return redirect()->route('statamic.cp.forms.builder.edit', $form->handle());
        }

        return redirect()->route('statamic.cp.forms.submissions.index', $form->handle());
    }

    /**
     * When switching from one form to another, stay on the tab you were on.
     */
    private function sameTabUrl(Request $request, $form): ?string
    {
        $previous = parse_url($request->headers->get('referer', ''), PHP_URL_PATH);
        $forms = preg_quote(parse_url(cp_route('forms.index'), PHP_URL_PATH), '#');

        if (! $previous || ! preg_match("#^{$forms}/[^/]+/(builder|logic|connect|submissions|edit)(?:/|$)#", $previous, $matches)) {
            return null;
        }

        [$ability, $route] = match ($matches[1]) {
            'builder' => ['editFields', 'forms.builder.edit'],
            'logic' => ['editFields', 'forms.logic.edit'],
            'connect' => ['editConnections', 'forms.connect.index'],
            'submissions' => ['viewSubmissions', 'forms.submissions.index'],
            'edit' => ['edit', 'forms.edit'],
        };

        return User::current()->can($ability, $form) ? cp_route($route, $form->handle()) : null;
    }

    public function create()
    {
        $this->authorizeProIf(! $this->canCreateAdditionalForms());

        $this->authorize('create', FormContract::class);

        return Inertia::render('forms/Create', [
            'submitUrl' => cp_route('forms.store'),
        ]);
    }

    public function store(Request $request)
    {
        $this->authorizeProIf(! $this->canCreateAdditionalForms());

        $this->authorize('create', FormContract::class, __('You are not authorized to create forms.'));

        $request->validate([
            'title' => 'required',
            'handle' => ['nullable', new Handle],
        ]);

        $handle = $request->handle ?? Str::snake($request->title);

        if (Form::find($handle)) {
            throw new \Exception(__('Form already exists'));
        }

        $form = tap(Form::make($handle)->title($request->title))->save();

        session()->flash('success', __('Form created'));

        return ['redirect' => $form->showUrl()];
    }

    public function edit($form)
    {
        $this->authorize('edit', $form);

        $blueprint = $this->editFormBlueprint($form);

        $values = array_merge($form->data()->all(), [
            'handle' => $form->handle(),
            'title' => __($form->title()),
            'honeypot' => $form->honeypot(),
            'store' => $form->store(),
        ]);

        $fields = $blueprint
            ->fields()
            ->addValues($values)
            ->preProcess();

        return Inertia::render('forms/Edit', [
            'form' => $this->formProps($form),
            'blueprint' => $blueprint->toPublishArray(),
            'initialValues' => $fields->values(),
            'initialMeta' => $fields->meta(),
            'action' => cp_route('forms.update', $form->handle()),
            'can' => $this->formAbilities($form),
        ]);
    }

    public function update($form, Request $request)
    {
        $this->authorize('edit', $form);

        $fields = $this->editFormBlueprint($form)->fields()->addValues($request->all());

        $fields->validate();

        $values = $fields->process()->values()->all();

        $data = collect($values)->except(['title', 'honeypot', 'store']);

        $form
            ->title($values['title'])
            ->honeypot($values['honeypot'])
            ->store($values['store'])
            ->merge($data);

        $form->save();

        $this->success(__('Saved'));
    }

    public function destroy($form)
    {
        $this->authorize('delete', $form, 'You are not authorized to delete this form.');

        $form->delete();
    }

    private function canCreateAdditionalForms(): bool
    {
        return Form::all()->isEmpty()
            || Statamic::pro()
            || Statamic::formsProInstalled();
    }

    protected function editFormBlueprint($form)
    {
        $fields = [
            'name' => [
                'display' => __('Name'),
                'fields' => [
                    'title' => [
                        'type' => 'text',
                        'validate' => 'required',
                        'instructions' => __('statamic::messages.form_configure_title_instructions'),
                    ],
                ],
            ],
            'fields' => [
                'display' => __('Fields'),
                'fields' => [
                    'honeypot' => [
                        'type' => 'text',
                        'instructions' => __('statamic::messages.form_configure_honeypot_instructions'),
                    ],
                    'honeypot_behavior' => [
                        'display' => __('Honeypot Behavior'),
                        'type' => 'button_group',
                        'default' => 'ignore',
                        'options' => [
                            'ignore' => __('Ignore'),
                            'mark_as_spam' => __('Save as Spam'),
                        ],
                        'if' => [
                            'store' => 'equals true',
                        ],
                        'instructions' => __('statamic::messages.form_configure_honeypot_behavior_instructions'),
                    ],
                    'captcha' => [
                        'display' => __('Captcha'),
                        'type' => 'toggle',
                        'instructions' => Captcha::enabled()
                            ? __('statamic::messages.form_configure_captcha_instructions')
                            : __('statamic::messages.form_configure_captcha_not_configured_instructions'),
                    ],
                    'captcha_behavior' => [
                        'display' => __('Captcha Behavior'),
                        'type' => 'button_group',
                        'default' => 'reject',
                        'options' => [
                            'reject' => __('Show an Error'),
                            'mark_as_spam' => __('Save as Spam'),
                        ],
                        'if' => [
                            'captcha' => 'equals true',
                            'store' => 'equals true',
                        ],
                        'instructions' => __('statamic::messages.form_configure_captcha_behavior_instructions'),
                    ],
                ],
            ],
            'submissions' => [
                'display' => __('Submissions'),
                'fields' => [
                    'store' => [
                        'display' => __('Store Submissions'),
                        'type' => 'toggle',
                        'instructions' => __('statamic::messages.form_configure_store_instructions'),
                    ],
                ],
            ],
            'access' => [
                'display' => __('Access'),
                'fields' => [
                    'close_date' => [
                        'display' => __('Close Date'),
                        'type' => 'date',
                        'time_enabled' => true,
                        'instructions' => __('statamic::messages.form_configure_close_date_instructions'),
                    ],
                    'submission_limit' => [
                        'display' => __('Submission Limit'),
                        'type' => 'integer',
                        'if' => [
                            'store' => 'equals true',
                        ],
                        'instructions' => __('statamic::messages.form_configure_submission_limit_instructions'),
                    ],
                    'submission_limit_period' => [
                        'display' => __('Submission Limit Period'),
                        'type' => 'button_group',
                        'default' => 'total',
                        'options' => [
                            'total' => __('Total'),
                            'day' => __('Per Day'),
                            'week' => __('Per Week'),
                            'month' => __('Per Month'),
                        ],
                        'if' => [
                            'store' => 'equals true',
                            'submission_limit' => 'not empty',
                        ],
                        'instructions' => __('statamic::messages.form_configure_submission_limit_period_instructions'),
                    ],
                    'closed_message' => [
                        'display' => __('Closed Message'),
                        'type' => 'textarea',
                        'if_any' => [
                            'close_date' => 'not empty',
                            'submission_limit' => 'not empty',
                        ],
                        'placeholder' => __('statamic::messages.form_closed_message'),
                        'instructions' => __('statamic::messages.form_configure_closed_message_instructions'),
                    ],
                    'require_login' => [
                        'display' => __('Require Login'),
                        'type' => 'toggle',
                        'instructions' => __('statamic::messages.form_configure_require_login_instructions'),
                    ],
                    'require_login_message' => [
                        'display' => __('Require Login Message'),
                        'type' => 'textarea',
                        'if' => [
                            'require_login' => 'equals true',
                        ],
                        'placeholder' => __('statamic::messages.form_require_login_message'),
                        'instructions' => __('statamic::messages.form_configure_require_login_message_instructions'),
                    ],
                ],
            ],
        ];

        $positions = Form::extraConfigPositionsFor($form->handle());

        foreach (Form::extraConfigFor($form->handle()) as $handle => $config) {
            $before = $positions[$handle]['beforeSection'] ?? null;
            $after = $positions[$handle]['afterSection'] ?? null;
            $merged = false;
            foreach ($fields as $sectionHandle => $section) {
                if ($section['display'] == __($config['display'])) {
                    if ($before || $after) {
                        throw new InvalidArgumentException("The [{$config['display']}] section already exists, so beforeSection and afterSection can't be used.");
                    }

                    $fields[$sectionHandle]['fields'] += $config['fields'];
                    $merged = true;
                }
            }

            if (! $merged) {
                $fields = $this->insertSection($fields, $handle, $config, $before, $after);
            }
        }

        return Blueprint::make()->setContents(collect([
            'tabs' => [
                'main' => [
                    'sections' => collect($fields)->map(function ($section) {
                        return [
                            'display' => $section['display'],
                            'fields' => collect($section['fields'])->map(function ($field, $handle) {
                                return [
                                    'handle' => $handle,
                                    'field' => $field,
                                ];
                            })->values()->all(),
                        ];
                    })->values()->all(),
                ],
            ],
        ])->all());

    }

    protected function insertSection(array $sections, string $handle, array $section, ?string $before = null, ?string $after = null): array
    {
        if (isset($sections[$handle]) && ($before || $after)) {
            Log::warning("Form config section [{$handle}] replaces an existing section, so its position was ignored.");
        }

        if (isset($sections[$handle]) || (! $before && ! $after)) {
            $sections[$handle] = $section;

            return $sections;
        }

        $result = [];
        $inserted = false;

        foreach ($sections as $existingHandle => $existing) {
            if ($before === $existingHandle) {
                $result[$handle] = $section;
                $inserted = true;
            }

            $result[$existingHandle] = $existing;

            if ($after === $existingHandle) {
                $result[$handle] = $section;
                $inserted = true;
            }
        }

        if (! $inserted) {
            Log::warning("Form config section [{$handle}] could not be placed relative to [".($before ?? $after).'] because it does not exist. Appending it instead.');

            return $sections + [$handle => $section];
        }

        return $result;
    }
}
