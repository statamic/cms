<?php

namespace Tests\Dictionaries;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Dictionaries\Item;
use Tests\TestCase;

class ItemTest extends TestCase
{
    #[Test]
    public function it_gets_value_label_and_data()
    {
        $item = new Item('apple', '🍎 Apple', [
            'label' => 'Apple', // Ensures the label argument takes precedence.
            'color' => 'red',
            'emoji' => '🍎',
        ]);

        $this->assertEquals('apple', $item->value());
        $this->assertEquals('🍎 Apple', $item->label());
        $this->assertEquals(['color' => 'red', 'emoji' => '🍎'], $item->data());
        $this->assertEquals([
            'key' => 'apple',
            'value' => 'apple',
            'color' => 'red',
            'emoji' => '🍎',
            'label' => '🍎 Apple',
        ], $item->toArray());
    }

    #[Test]
    public function it_gets_the_icon()
    {
        $item = new Item('apple', 'Apple', [
            'icon' => 'apple',
            'color' => 'red',
        ]);

        $this->assertEquals('apple', $item->icon());
        $this->assertEquals(['color' => 'red'], $item->data());
        $this->assertEquals([
            'key' => 'apple',
            'value' => 'apple',
            'icon' => 'apple',
            'color' => 'red',
            'label' => 'Apple',
        ], $item->toArray());
    }

    #[Test]
    public function it_gets_values_through_array_access()
    {
        $item = new Item(1, 'Foo', ['id' => 1, 'key' => 'abc', 'icon' => 'foo']);

        $this->assertSame('abc', $item['key']);
        $this->assertSame(1, $item['value']);
        $this->assertSame('Foo', $item['label']);
        $this->assertSame('foo', $item['icon']);
    }

    #[Test]
    public function it_throws_for_unknown_keys_through_array_access()
    {
        $item = new Item('apple', 'Apple', ['color' => 'red']);

        $this->expectException(\ErrorException::class);
        $this->expectExceptionMessage('Undefined array key "missing"');

        $item['missing'];
    }

    #[Test]
    public function icon_is_null_when_not_set()
    {
        $item = new Item('apple', 'Apple', ['color' => 'red']);

        $this->assertNull($item->icon());
    }
}
