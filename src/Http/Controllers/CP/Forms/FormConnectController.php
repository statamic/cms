<?php

namespace Statamic\Http\Controllers\CP\Forms;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Statamic\Exceptions\NotFoundHttpException;
use Statamic\Facades\FormConnector;
use Statamic\Forms\Connectors\Connector;
use Statamic\Forms\Fields\FormField;
use Statamic\Http\Controllers\CP\CpController;
use Statamic\Http\Controllers\CP\Forms\Concerns\ProvidesFormAbilities;
use Statamic\Http\Controllers\CP\Forms\Concerns\ProvidesFormProps;
use Statamic\Support\Arr;

class FormConnectController extends CpController
{
    use ProvidesFormAbilities, ProvidesFormProps;

    public function index($form)
    {
        $this->authorize('editConnections', $form);

        return Inertia::render('forms/connect/Index', [
            'form' => $this->formProps($form),
            'can' => $this->formAbilities($form),
            'uniqueInstancesEnabled' => $form->hasUniqueInstances(),
            'connectors' => FormConnector::all()->map(fn (Connector $connector): array => [
                'handle' => $connector->handle(),
                'title' => $connector->title(),
                'description' => $connector->description(),
                'icon' => $connector->icon(),
                'developer' => $connector->developer(),
                'count' => $connector->forForm($form)->count(),
                'url' => cp_route('forms.connect.edit', [$form->handle(), $connector->handle()]),
            ])->values(),
        ]);
    }

    public function edit($form, string $handle)
    {
        $this->authorize('editConnections', $form);

        throw_unless($connector = FormConnector::find($handle)?->forForm($form), NotFoundHttpException::class);

        return Inertia::render('forms/connect/Edit', [
            'form' => $this->formProps($form),
            'can' => $this->formAbilities($form),
            'uniqueInstancesEnabled' => $form->hasUniqueInstances(),
            'connector' => [
                'handle' => $connector->handle(),
                'title' => $connector->title(),
                'description' => $connector->description(),
                'icon' => $connector->smallIcon(),
            ],
            'component' => $connector->render(),
            'value' => $connector->preProcess($connector->connections()),
            'action' => cp_route('forms.connect.update', [$form->handle(), $connector->handle()]),
            'isConfigured' => $connector->isConfigured(),
            'suggestableFields' => $this->suggestableFields($form),
        ]);
    }

    public function update(Request $request, $form, string $handle)
    {
        $this->authorize('editConnections', $form);

        [$connector, $connections] = $this->validatedConnections($request, $form, $handle);

        $form->connections($form->connections()->put($connector->handle(), $connections))->save();

        return $connector->setConnections($connections)->preProcess($connections);
    }

    public function validateConnections(Request $request, $form, string $handle)
    {
        $this->authorize('editConnections', $form);

        [$connector, $connections] = $this->validatedConnections($request, $form, $handle);

        return $connector->setConnections($connections)->preProcess($connections);
    }

    public function editor(Request $request, $form, string $handle)
    {
        $this->authorize('editConnections', $form);

        throw_unless($connector = FormConnector::find($handle)?->setForm($form), NotFoundHttpException::class);

        // Only check the shape. Stored connections that fail the connector's rules must still open so they can be fixed.
        Validator::make($request->all(), [
            '*' => ['array'],
            '*.id' => ['nullable', Rule::anyOf(['string', 'integer:strict'])],
            '*.enabled' => ['nullable', 'boolean'],
            '*.conditions' => ['nullable', 'array'],
            '*.conditions.*' => ['array'],
        ])->validate();

        $connections = $connector->process($request->all());

        return [
            'component' => $connector->setConnections($connections)->render()->toArray(),
            'value' => $connector->preProcess($connections),
        ];
    }

    private function validatedConnections(Request $request, $form, string $handle): array
    {
        throw_unless($connector = FormConnector::find($handle)?->forForm($form), NotFoundHttpException::class);

        $connections = $request->all();

        Validator::make(['connections' => $connections], ['connections' => ['list']])->validate();
        Validator::make($connections, $connector->rules())->validate();

        return [$connector, $connector->process($connections)];
    }

    private function suggestableFields($form): array
    {
        return $form->formFields()->fields()
            ->filter(fn (FormField $field) => $field->fieldtype()->collectsValue())
            ->map(fn (FormField $field) => [
                'handle' => $field->handle(),
                'icon' => $field->fieldtype()->icon(),
                'category' => $field->fieldtype()->categories()[0] ?? 'other',
                'config' => Arr::removeNullValues([
                    'type' => $field->type(),
                    'display' => $field->display(),
                    'options' => Arr::get($field->config(), 'options'),
                ]),
            ])
            ->values()
            ->all();
    }
}
