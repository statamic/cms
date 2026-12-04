<?php

namespace Statamic\Support;

use JsonSerializable;
use Stringable;

use function Statamic\trans;

class LazyTranslation implements JsonSerializable, Stringable
{
    public function __construct(
        private $key,
        private $replace = [],
        private $locale = null,
    ) {
    }

    public function __toString(): string
    {
        return trans($this->key, $this->replace, $this->locale);
    }

    public function jsonSerialize(): string
    {
        return (string) $this;
    }
}
