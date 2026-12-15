<?php

namespace Statamic\Query;

use Illuminate\Support\Traits\ForwardsCalls;
use Statamic\Contracts\Query\Builder;

class OrderedQueryBuilder implements Builder
{
    use ForwardsCalls;

    protected $builder;
    protected $order;
    protected $ordered = false;
    protected $limit;
    protected $offset;

    public function __construct(Builder $builder, $order = [])
    {
        $this->builder = $builder;
        $this->order = $order;
    }

    public function orderBy($column, $direction = 'asc')
    {
        $this->ordered = true;

        return $this->forwardCallTo($this->builder, 'orderBy', func_get_args());
    }

    public function inRandomOrder()
    {
        $this->ordered = true;

        return $this->forwardCallTo($this->builder, 'inRandomOrder', func_get_args());
    }

    public function get($columns = ['*'])
    {
        $results = $this->builder->get($columns);

        if (! $this->ordered) {
            $results = $this->performFallbackOrdering($results);
        }

        return $results
            ->when($this->limit, fn ($results) => $results->take($this->limit))
            ->when($this->offset, fn ($results) => $results->skip($this->offset))
            ->values();
    }

    public function __call($method, $parameters)
    {
        $result = $this->forwardCallTo($this->builder, $method, $parameters);

        if ($result === $this->builder) {
            return $this;
        }

        return $result;
    }

    private function performFallbackOrdering($results)
    {
        $positions = $this->positions();

        return $results->sort(function ($a, $b) use ($positions) {
            $a = $positions[$this->id($a)] ?? false;
            $b = $positions[$this->id($b)] ?? false;

            if ($a === false && $b === false) {
                return 0;
            } elseif ($a === false) {
                return 1;
            } elseif ($b === false) {
                return -1;
            }

            return $a <=> $b;
        })->values();
    }

    private function positions(): array
    {
        $positions = [];

        foreach ($this->order as $position => $id) {
            if (is_int($id) || is_string($id)) {
                $positions[$id] ??= $position;
            }
        }

        return $positions;
    }

    private function id($item)
    {
        // Objects like assets and entries would resolve ['id'] through augmentation,
        // which is expensive when it happens for every comparison of a sort.
        return is_object($item) && method_exists($item, 'id') ? $item->id() : $item['id'];
    }

    public function limit($value)
    {
        $this->limit = $value;

        return $this;
    }

    public function offset($value)
    {
        $value = max(0, $value);

        // Mirrors the overflow guard in Query\Builder::offset() - an out-of-range offset
        // shouldn't reach Collection::skip() as a float.
        if (is_float($value)) {
            $value = $value >= PHP_INT_MAX ? PHP_INT_MAX : (int) $value;
        }

        $this->offset = $value;

        return $this;
    }
}
