<?php

namespace Statamic\Query\Scopes\Filters\Fields;

use Illuminate\Support\Carbon;
use Statamic\Support\Arr;

use function Statamic\trans as __;

class Date extends FieldtypeFilter
{
    public function fieldItems()
    {
        return [
            'operator' => [
                'type' => 'select',
                'placeholder' => __('Select Operator'),
                'options' => [
                    '<' => __('Before'),
                    '>' => __('After'),
                    'between' => __('Between'),
                    'past' => __('In the past'),
                    'future' => __('In the future'),
                    'null' => __('Empty'),
                    'not-null' => __('Not empty'),
                ],
            ],
            'value' => [
                'type' => 'date',
                'full_width' => true,
                'clearable' => false,
                'if' => [
                    'operator' => 'contains_any >, <',
                ],
            ],
            'range_value' => [
                'type' => 'date',
                'mode' => 'range',
                'full_width' => true,
                'clearable' => false,
                'if' => [
                    'operator' => 'between',
                ],
            ],
        ];
    }

    public function apply($query, $handle, $values)
    {
        $operator = $values['operator'];

        if ($this->fieldtype->config('mode') === 'range') {
            match ($operator) {
                '<' => $query->where("{$handle}->start", '<', Carbon::parse($values['value'])),
                '>' => $query->where("{$handle}->end", '>', Carbon::parse($values['value'])),
                'between' => $query
                    ->whereDate("{$handle}->start", '<=', Carbon::parse($values['range_value']['end']))
                    ->whereDate("{$handle}->end", '>=', Carbon::parse($values['range_value']['start'])),
                'past' => $query->whereDate("{$handle}->end", '<', Carbon::today()),
                'future' => $query->whereDate("{$handle}->end", '>=', Carbon::today()),
                'null' => $query->whereNull($handle),
                'not-null' => $query->whereNotNull($handle),
            };

            return;
        }

        if ($operator == 'between') {
            $query->whereDate($handle, '>=', Carbon::parse($values['range_value']['start']));
            $query->whereDate($handle, '<=', Carbon::parse($values['range_value']['end']));

            return;
        }

        if (in_array($operator, ['past', 'future'])) {
            $comparison = $operator === 'past' ? '<' : '>=';

            // The Stache treats an empty date as earlier than any date.
            $query->whereNotNull($handle);

            $this->fieldtype->timeEnabled()
                ? $query->where($handle, $comparison, Carbon::now())
                : $query->whereDate($handle, $comparison, Carbon::today());

            return;
        }

        $value = Carbon::parse($values['value']);

        match ($operator) {
            'null' => $query->whereNull($handle),
            'not-null' => $query->whereNotNull($handle),
            default => $query->where($handle, $operator, $value),
        };
    }

    public function badge($values)
    {
        $field = $this->fieldtype->field()->display();
        $operator = $values['operator'];
        $translatedOperator = strtolower(Arr::get($this->fieldItems(), "operator.options.{$operator}"));

        $value = match ($operator) {
            'between' => [
                'start' => Carbon::parse($values['range_value']['start'])->toIso8601ZuluString('millisecond'),
                'end' => Carbon::parse($values['range_value']['end'])->toIso8601ZuluString('millisecond'),
            ],
            '<', '>' => Carbon::parse(Arr::get($values, 'value'))->toIso8601ZuluString('millisecond'),
            default => null,
        };

        return compact('field', 'operator', 'translatedOperator', 'value');
    }

    public function isComplete($values): bool
    {
        $values = Arr::removeNullValues($values);

        if (! $operator = Arr::get($values, 'operator')) {
            return false;
        }

        if (in_array($operator, ['null', 'not-null', 'past', 'future'])) {
            return true;
        }

        if ($operator === 'between') {
            return Arr::has($values, 'range_value.start') && Arr::has($values, 'range_value.end');
        }

        return Arr::has($values, 'value');
    }
}
