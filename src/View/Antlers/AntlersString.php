<?php

namespace Statamic\View\Antlers;

use JsonSerializable;
use Statamic\Contracts\View\Antlers\Parser;

class AntlersString implements JsonSerializable
{
    protected $string;
    protected $parser;
    protected $injectExtractions = true;

    public function __construct(string $string, Parser $parser)
    {
        $this->string = $string;
        $this->parser = $parser;
    }

    public function withoutExtractions()
    {
        $this->injectExtractions = false;

        return $this;
    }

    public function __toString()
    {
        return $this->injectExtractions
            ? $this->parser->injectNoparse($this->string)
            : $this->string;
    }

    public function jsonSerialize(): string
    {
        return (string) $this;
    }
}
