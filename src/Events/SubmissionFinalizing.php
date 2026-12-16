<?php

namespace Statamic\Events;

/**
 * @phpstan-consistent-constructor
 */
class SubmissionFinalizing extends Event
{
    public array $data = [];

    public function __construct(public $submission)
    {
    }

    /**
     * Add data to the JSON response of an AJAX submission, eg. to tell the front-end what to do next.
     */
    public function with(string $key, mixed $value): static
    {
        $this->data[$key] = $value;

        return $this;
    }

    /**
     * Dispatch the event with the given arguments, and halt on first non-null listener response.
     *
     * @return mixed
     */
    public static function dispatch()
    {
        return event(new static(...func_get_args()), [], true);
    }
}
