<?php

namespace Statamic\Fieldtypes;

use Statamic\Facades\GraphQL;
use Statamic\Fields\Fieldtype;
use Statamic\GraphQL\Types\TableRowType;

use function Statamic\trans as __;

class Table extends Fieldtype
{
    protected $categories = ['structured'];

    protected function configFieldItems(): array
    {
        return [
            [
                'display' => __('Data & Format'),
                'fields' => [
                    'default' => [
                        'display' => __('Default Value'),
                        'instructions' => __('statamic::messages.fields_default_instructions'),
                        'type' => 'table',
                    ],
                    'rich_text' => [
                        'display' => __('Rich Text'),
                        'instructions' => __('statamic::fieldtypes.table.config.rich_text'),
                        'type' => 'toggle',
                        'default' => false,
                    ],
                    'buttons' => [
                        'display' => __('Buttons'),
                        'instructions' => __('statamic::fieldtypes.table.config.buttons'),
                        'type' => 'bard_buttons_setting',
                        'full_width_setting' => true,
                        'options' => ['bold', 'italic', 'underline', 'strikethrough', 'small', 'superscript', 'subscript', 'code', 'anchor'],
                        'default' => ['bold', 'italic', 'underline', 'strikethrough', 'anchor'],
                        'if' => ['rich_text' => true],
                    ],
                ],
            ],
            [
                'display' => __('Boundaries & Limits'),
                'fields' => [
                    'max_rows' => [
                        'display' => __('Max Rows'),
                        'instructions' => __('statamic::fieldtypes.table.config.max_rows'),
                        'type' => 'integer',
                        'width' => '50',
                    ],
                    'max_columns' => [
                        'display' => __('Max Columns'),
                        'instructions' => __('statamic::fieldtypes.table.config.max_columns'),
                        'type' => 'integer',
                        'width' => '50',
                    ],
                ],
            ],
            [
                'display' => __('Appearance'),
                'fields' => [
                    'fullscreen' => [
                        'display' => __('Allow Fullscreen Mode'),
                        'instructions' => __('statamic::fieldtypes.grid.config.fullscreen'),
                        'type' => 'toggle',
                        'default' => true,
                        'width' => 50,
                    ],
                ],
            ],
        ];
    }

    public function toGqlType()
    {
        return GraphQL::listOf(GraphQL::type(TableRowType::NAME));
    }
}
