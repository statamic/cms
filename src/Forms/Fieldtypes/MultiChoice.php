<?php

namespace Statamic\Forms\Fieldtypes;

use Illuminate\Support\Collection;
use Statamic\Forms\Charts\Pie;
use Statamic\Forms\Fields\FormFieldtype;
use Statamic\Forms\Fields\FormValueType;
use Statamic\Forms\Fieldtypes\Concerns\HasHideableOptions;
use Statamic\Forms\Summary\FieldResponses;
use Statamic\Support\Arr;

use function Statamic\trans as __;

class MultiChoice extends FormFieldtype
{
    use HasHideableOptions;

    protected static $fieldtype = 'radio';
    protected $description = 'A question with a range of answer options. Respondents can only choose one answer.';
    protected $icon = 'fieldtype-radio';
    protected $categories = ['choice'];
    protected $keywords = ['radio'];
    protected $order = 3;

    public function configFieldItems(): array
    {
        return [
            'options' => [
                'display' => __('Options'),
                'instructions' => __('statamic::fieldtypes.radio.config.options'),
                'type' => 'array',
                'expand' => true,
                'show_hide_toggle' => true,
                'key_header' => __('Key'),
                'value_header' => __('Label').' ('.__('Optional').')',
                'add_button' => __('Add Option'),
                'field' => [
                    'type' => 'text',
                ],
            ],
            'inline' => [
                'display' => __('Show options in a row?'),
                'type' => 'toggle',
                'default' => false,
            ],
        ];
    }

    public function toFieldArray(): array
    {
        return [
            'type' => 'radio',
            'options' => $this->options(),
            ...Arr::except($this->config(), ['type', 'options']),
            'appearance' => $this->config('inline') ? 'inline' : 'default',
        ];
    }

    public function valueType(): ?FormValueType
    {
        return FormValueType::Choice;
    }

    public function defaultChart(): ?string
    {
        return Pie::class;
    }

    public function chartOptions(FieldResponses $responses): ?Collection
    {
        return $this->hideableChartOptions($responses);
    }

    public function example(): ?array
    {
        return [
            'config' => [
                'display' => 'Why were you late to work?',
                'options' => [
                    'traffic' => 'Traffic was bad',
                    'alarm' => "My alarm didn't go off",
                    'racoon' => 'A raccoon stole my keys',
                ],
            ],
            'value' => 'racoon',
        ];
    }
}
