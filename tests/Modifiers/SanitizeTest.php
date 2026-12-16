<?php

namespace Tests\Modifiers;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Modifiers\Modify;
use Tests\TestCase;

class SanitizeTest extends TestCase
{
    public static function sanitizeProvider(): array
    {
        return [
            'string' => ['&lt;b&gt;&quot;bacon&#039; &amp; eggs&lt;/b&gt;', '<b>"bacon\' &amp; eggs</b>', []],
            'string with double encoding' => ['&lt;b&gt;&quot;bacon&#039; &amp;amp; eggs&lt;/b&gt;', '<b>"bacon\' &amp; eggs</b>', [true]],
            'integer' => ['5', 5, []],
            'array' => [['&lt;b&gt;', ['&quot;x&quot;']], ['<b>', ['"x"']], []],
        ];
    }

    #[Test]
    #[DataProvider('sanitizeProvider')]
    public function it_sanitizes_values($expected, $input, $params): void
    {
        $this->assertSame($expected, Modify::value($input)->sanitize($params)->fetch());
    }
}
