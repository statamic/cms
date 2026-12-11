<?php

namespace Statamic\Forms\Insights;

use Statamic\Forms\Fields\FormValueType;
use Statamic\Forms\Summary\FieldResponses;

class Average extends Insight
{
    protected array $defaults = ['precision' => 0];

    public function supports(): array
    {
        return [FormValueType::Number];
    }

    public function props(FieldResponses $responses): array
    {
        $precision = max((int) $this->config('precision'), 1);

        return array_filter([
            'average' => round($responses->numeric()?->average() ?? 0, $precision),
            'precision' => $precision,
            'currency' => $this->config('currency'),
            'prefix' => $this->config('prefix'),
            'suffix' => $this->config('suffix'),
        ], fn ($value) => $value !== null);
    }
}
