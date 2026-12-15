<?php

namespace Tests\Query;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Query\Builder;
use Statamic\Query\OrderedQueryBuilder;
use Tests\TestCase;

class OrderedQueryBuilderTest extends TestCase
{
    #[Test]
    public function it_implements_query_builder()
    {
        $this->assertInstanceOf(Builder::class, new OrderedQueryBuilder($this->mock(Builder::class)));
    }

    #[Test]
    public function it_proxies_methods_onto_the_builder()
    {
        $builder = $this->mock(Builder::class);
        $builder->shouldReceive('where')->with('foo', 'bar')->andReturnSelf();
        $builder->shouldReceive('where')->with('bar', 'baz')->andReturnSelf();
        $builder->shouldReceive('limit')->with(3)->andReturnSelf();
        $builder->shouldReceive('get')->once()->andReturn($expected = collect([
            ['id' => 'foo'],
            ['id' => 'bar'],
            ['id' => 'baz'],
        ]));

        $results = (new OrderedQueryBuilder($builder))
            ->where('foo', 'bar')
            ->where('bar', 'baz')
            ->limit(3)
            ->get(['foo', 'bar']);

        $this->assertEquals($expected, $results);
    }

    #[Test]
    public function it_orders_the_items_after_getting_them()
    {
        $builder = $this->mock(Builder::class);
        $builder->shouldReceive('get')->once()->andReturn(collect([
            ['id' => '1'],
            ['id' => '2'],
            ['id' => '3'],
            ['id' => '4'],
            ['id' => '5'],
        ]));

        $results = (new OrderedQueryBuilder($builder, [4, 5, 2]))->get();

        $this->assertEquals([
            ['id' => '4'],
            ['id' => '5'],
            ['id' => '2'],
            ['id' => '1'], // Not in the provided order array so it goes to the end
            ['id' => '3'], //
        ], $results->all());
    }

    #[Test]
    public function it_orders_items_by_their_id_method_instead_of_array_access()
    {
        $item = fn ($id) => new class($id) implements \ArrayAccess
        {
            public function __construct(private $id)
            {
            }

            public function id()
            {
                return $this->id;
            }

            public function offsetExists($offset): bool
            {
                throw new \Exception('Array access should not be used for ordering.');
            }

            public function offsetGet($offset): mixed
            {
                throw new \Exception('Array access should not be used for ordering.');
            }

            public function offsetSet($offset, $value): void
            {
            }

            public function offsetUnset($offset): void
            {
            }
        };

        $builder = $this->mock(Builder::class);
        $builder->shouldReceive('get')->once()->andReturn(collect([
            $item('1'), $item('2'), $item('3'), $item('4'), $item('5'),
        ]));

        $results = (new OrderedQueryBuilder($builder, [4, 5, 2]))->get();

        $this->assertEquals(['4', '5', '2', '1', '3'], $results->map->id()->all());
    }

    #[Test]
    public function it_uses_the_first_position_of_an_id_that_appears_more_than_once()
    {
        $builder = $this->mock(Builder::class);
        $builder->shouldReceive('get')->once()->andReturn(collect([
            ['id' => '1'],
            ['id' => '2'],
            ['id' => '3'],
        ]));

        $results = (new OrderedQueryBuilder($builder, [3, 1, 3, 2]))->get();

        $this->assertEquals([
            ['id' => '3'],
            ['id' => '1'],
            ['id' => '2'],
        ], $results->all());
    }

    #[Test]
    public function it_wont_order_the_items_after_getting_them_if_the_builder_is_manually_ordered()
    {
        $builder = $this->mock(Builder::class);
        $builder->shouldReceive('orderBy')->with('title')->once()->andReturnSelf();
        $builder->shouldReceive('get')->once()->andReturn(collect([
            ['id' => '3'],
            ['id' => '1'],
            ['id' => '2'],
        ]));

        $results = (new OrderedQueryBuilder($builder, [2, 3, 1]))->orderBy('title')->get();

        $this->assertEquals([
            ['id' => '3'],
            ['id' => '1'],
            ['id' => '2'],
        ], $results->all());
    }

    #[Test]
    public function it_wont_order_the_items_after_getting_them_if_the_builder_is_manually_randomly_ordered()
    {
        $builder = $this->mock(Builder::class);
        $builder->shouldReceive('inRandomOrder')->once()->andReturnSelf();
        $builder->shouldReceive('get')->once()->andReturn(collect([
            ['id' => '3'],
            ['id' => '1'],
            ['id' => '2'],
        ]));

        $results = (new OrderedQueryBuilder($builder, [2, 3, 1]))->inRandomOrder()->get();

        $this->assertEquals([
            ['id' => '3'],
            ['id' => '1'],
            ['id' => '2'],
        ], $results->all());
    }

    #[Test]
    public function it_wont_order_the_items_when_using_pagination()
    {
        // This will just be a known limitation.
        // Since order matters when using pagination, we can't change it after the page has been retrieved.

        $builder = $this->mock(Builder::class);
        $builder->shouldReceive('paginate')->once()->andReturn('paginator');

        $results = (new OrderedQueryBuilder($builder, [2, 3, 1]))->paginate();

        $this->assertEquals('paginator', $results);
    }

    #[Test]
    public function it_limits_after_the_results_have_been_retrieved()
    {
        $builder = $this->mock(Builder::class);
        $builder->shouldReceive('limit')->never();
        $builder->shouldReceive('get')->once()->andReturn(collect([
            ['id' => '1'],
            ['id' => '2'],
            ['id' => '3'],
            ['id' => '4'],
            ['id' => '5'],
        ]));

        $results = (new OrderedQueryBuilder($builder, [4, 5, 2, 1, 3]))->limit(3)->get();

        $this->assertEquals([
            ['id' => '4'],
            ['id' => '5'],
            ['id' => '2'],
        ], $results->all());
    }

    #[Test]
    public function it_offsets_after_the_results_have_been_retrieved()
    {
        $builder = $this->mock(Builder::class);
        $builder->shouldReceive('offset')->never();
        $builder->shouldReceive('get')->once()->andReturn(collect([
            ['id' => '1'],
            ['id' => '2'],
            ['id' => '3'],
            ['id' => '4'],
            ['id' => '5'],
        ]));

        $results = (new OrderedQueryBuilder($builder, [4, 5, 2, 1, 3]))->offset(1)->get();

        $this->assertEquals([
            ['id' => '5'],
            ['id' => '2'],
            ['id' => '1'],
            ['id' => '3'],
        ], $results->all());
    }
}
