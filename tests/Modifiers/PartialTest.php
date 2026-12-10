<?php

namespace Tests\Modifiers;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Modifiers\Modify;
use Tests\TestCase;

#[Group('array')]
class PartialTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->app->bind('filesystems.paths.resources', function () {
            return __DIR__.'/../__fixtures__/modifiers/resources/';
        });
    }

    #[Test]
    public function it_injects_variable_data_into_a_partial_and_renders_it(): void
    {
        $data = [
            'title' => 'Bubble Guppies',
            'content' => 'Science died a little bit today.',
        ];

        $expected = "<h1>Bubble Guppies</h1>\n<p>Science died a little bit today.</p>\n\n";

        $modified = $this->modify($data, ['demo'], []);
        $this->assertStringEqualsStringIgnoringLineEndings($expected, (string) $modified);
    }

    #[Test]
    public function it_renders_a_partial_in_a_subdirectory(): void
    {
        $modified = $this->modify(['title' => 'Bubble Guppies'], ['nested/sub'], []);

        $this->assertStringEqualsStringIgnoringLineEndings("<h2>Bubble Guppies</h2>\n", (string) $modified);
    }

    #[Test]
    #[DataProvider('traversalProvider')]
    public function it_doesnt_render_partials_outside_the_partials_directory($name): void
    {
        $modified = $this->modify(['title' => 'Bubble Guppies'], ['name'], ['name' => $name]);

        $this->assertSame('', (string) $modified);
    }

    public static function traversalProvider()
    {
        return [
            'parent directory' => ['../escaped'],
            'nested parent directory' => ['nested/../../escaped'],
            'backslashes' => ['..\\escaped'],
            'absolute' => [realpath(__DIR__.'/../__fixtures__/modifiers/resources').'/escaped'],
        ];
    }

    private function modify($value, array $params, array $context)
    {
        return Modify::value($value)->context($context)->partial($params)->fetch();
    }
}
