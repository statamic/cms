<?php

namespace Tests\Data\Entries;

use Facades\Tests\Factories\EntryFactory;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Exceptions\StatusFilterNotSupportedException;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Query\Exceptions\MultipleRecordsFoundException;
use Statamic\Query\Exceptions\RecordsNotFoundException;
use Statamic\Query\Scopes\Scope;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class EntryQueryBuilderTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    private function createDummyCollectionAndEntries()
    {
        Collection::make('posts')->save();

        EntryFactory::id('id-1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'author' => 'John Doe'])->create();
        $entry = EntryFactory::id('id-2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'author' => 'John Doe'])->create();
        EntryFactory::id('id-3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'author' => 'John Doe'])->create();

        return $entry;
    }

    #[Test]
    public function entry_is_found_within_all_created_entries_using_entry_facade_with_find_method()
    {
        $searchedEntry = $this->createDummyCollectionAndEntries();
        $retrievedEntry = Entry::query()->find($searchedEntry->id());

        $this->assertSame($searchedEntry, $retrievedEntry);
    }

    #[Test]
    public function entry_is_found_within_all_created_entries_and_select_query_columns_are_set_using_entry_facade_with_find_method_with_columns_param()
    {
        $searchedEntry = $this->createDummyCollectionAndEntries();
        $columns = ['title'];
        $retrievedEntry = Entry::query()->find($searchedEntry->id(), $columns);

        $this->assertSame($searchedEntry, $retrievedEntry);
        $this->assertSame($retrievedEntry->selectedQueryColumns(), $columns);
    }

    #[Test]
    #[DataProvider('operatorValueProvider')]
    public function where_with_two_arguments_treats_an_operator_like_value_as_the_value($value)
    {
        $this->createDummyCollectionAndEntries();
        EntryFactory::id('id-4')->slug('post-4')->collection('posts')->data(['title' => $value])->create();

        $this->assertEquals(['id-4'], Entry::query()->where('title', $value)->get()->map->id()->all());
        $this->assertEquals(['id-4'], Entry::query()->where('title', 'nope')->orWhere('title', $value)->get()->map->id()->all());
        $this->assertEquals(['id-4'], Entry::query()->whereIn('id', ['id-1', 'id-4'])->where('title', $value)->get()->map->id()->all());
    }

    #[Test]
    #[DataProvider('operatorValueProvider')]
    public function nested_where_with_two_arguments_treats_an_operator_like_collection_as_the_value($value)
    {
        $this->createDummyCollectionAndEntries();

        $this->assertEquals([], Entry::query()->where(fn ($query) => $query->where('collection', $value))->get()->map->id()->all());
        $this->assertEquals([], Entry::query()->where(fn ($query) => $query->where('collection', 'nope')->orWhere('collection', $value))->get()->map->id()->all());
    }

    #[Test]
    public function nested_where_with_two_arguments_finds_a_collection_named_like_an_operator()
    {
        $this->createDummyCollectionAndEntries();
        EntryFactory::id('id-4')->slug('post-4')->collection('like')->create();

        $this->assertEquals(['id-4'], Entry::query()->where(fn ($query) => $query->where('collection', 'like'))->get()->map->id()->all());
        $this->assertEquals(['id-4'], Entry::query()->where(fn ($query) => $query->where('collection', 'nope')->orWhere('collection', 'like'))->get()->map->id()->all());
    }

    public static function operatorValueProvider()
    {
        return [
            '=' => ['='],
            '<>' => ['<>'],
            '!=' => ['!='],
            'like' => ['like'],
            'not like' => ['not like'],
            '>' => ['>'],
            '<' => ['<'],
        ];
    }

    #[Test]
    public function entries_are_found_using_or_where()
    {
        $this->createDummyCollectionAndEntries();

        $entries = Entry::query()->where('title', 'Post 1')->orWhere('title', 'Post 3')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_in()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create();

        $entries = Entry::query()->whereIn('title', ['Post 1', 'Post 2'])->orWhereIn('title', ['Post 1', 'Post 4', 'Post 5'])->get();

        $this->assertCount(4, $entries);
        $this->assertEquals(['Post 1', 'Post 2', 'Post 4', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function nothing_is_found_in_an_empty_list()
    {
        $this->createDummyCollectionAndEntries();

        $this->assertSame([], Entry::query()->whereIn('id', [])->get()->map->id()->all());
        $this->assertSame([], Entry::query()->whereIn('title', [])->get()->map->id()->all());
        $this->assertSame(['id-1'], Entry::query()->where('title', 'Post 1')->orWhereIn('id', [])->get()->map->id()->all());
        $this->assertSame(['id-1', 'id-2', 'id-3'], Entry::query()->whereNotIn('id', [])->get()->map->id()->all());
    }

    #[Test]
    public function entries_are_ordered_the_way_a_data_collection_sorts_their_values()
    {
        $values = [
            'a' => ['rank' => 3, 'published_on' => Carbon::parse('2024-03-01'), 'tags' => ['b', 'z']],
            'b' => ['rank' => null, 'published_on' => Carbon::parse('2024-01-01'), 'tags' => []],
            'c' => ['rank' => 1, 'published_on' => null, 'tags' => ['a']],
            'd' => ['rank' => 3, 'published_on' => Carbon::parse('2024-02-01'), 'tags' => 'c'],
            'e' => ['rank' => 2, 'published_on' => Carbon::parse('2024-03-01'), 'tags' => null],
            'left-out' => ['rank' => 0, 'published_on' => Carbon::parse('2025-01-01'), 'tags' => ['a']],
        ];

        foreach ($values as $id => $data) {
            EntryFactory::id($id)->slug($id)->collection('posts')->data($data + ['title' => $id, 'listed' => $id !== 'left-out'])->create();
        }

        $listed = collect($values)->except('left-out');

        foreach (['rank', 'rank:desc', 'published_on', 'published_on:desc', 'tags', 'tags:desc', 'rank:desc|published_on', 'published_on:desc|rank'] as $sort) {
            $query = Entry::query()->where('listed', true);

            foreach (explode('|', $sort) as $orderBy) {
                $query->orderBy(...explode(':', $orderBy.':asc'));
            }

            $this->assertSame(
                \Statamic\Data\DataCollection::make($listed->all())->multisort($sort)->keys()->all(),
                $query->get()->map->id()->all(),
                $sort
            );
        }
    }

    #[Test]
    public function ordering_by_a_field_whose_handle_is_a_number_leaves_entries_as_they_were()
    {
        EntryFactory::id('a')->slug('a')->collection('posts')->data(['title' => 'a', '1' => 3])->create();
        EntryFactory::id('b')->slug('b')->collection('posts')->data(['title' => 'b', '1' => 1])->create();
        EntryFactory::id('c')->slug('c')->collection('posts')->data(['title' => 'c', '1' => 2])->create();

        $this->assertSame(['a', 'b', 'c'], Entry::query()->orderBy('1')->get()->map->id()->all());
        $this->assertSame(['a', 'b', 'c'], Entry::query()->orderBy('1', 'desc')->get()->map->id()->all());
    }

    #[Test]
    public function where_in_and_where_not_in_are_case_insensitive()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post One'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post Two'])->create();

        $this->assertSame(['Post One'], Entry::query()->whereIn('title', ['POST ONE'])->get()->map->title->all());
        $this->assertSame(['Post Two'], Entry::query()->whereNotIn('title', ['POST ONE'])->get()->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_not_in()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create();

        $entries = Entry::query()->whereNotIn('title', ['Post 1', 'Post 2'])->orWhereNotIn('title', ['Post 1', 'Post 5'])->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 3', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_in_with_null()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'category' => 'news'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'category' => 'blog'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create(); // category is null
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'category' => 'news'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create(); // category is null

        $entries = Entry::query()->whereIn('category', ['news', null])->get();

        $this->assertCount(4, $entries);
        $this->assertEquals(['Post 1', 'Post 3', 'Post 4', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_in_with_booleans()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'featured' => true])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'featured' => false])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create(); // featured is null
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'featured' => true])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'featured' => false])->create();

        $entries = Entry::query()->whereIn('featured', [false, null])->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 2', 'Post 3', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_not_in_with_null()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'category' => 'news'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'category' => 'blog'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create(); // category is null
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'category' => 'news'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create(); // category is null

        $entries = Entry::query()->whereNotIn('category', ['news', null])->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 2'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_not_in_with_booleans()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'featured' => true])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'featured' => false])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create(); // featured is null
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'featured' => true])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'featured' => false])->create();

        $entries = Entry::query()->whereNotIn('featured', [false, null])->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_with_dates_regardless_of_display_format()
    {
        $this->createWhereDateTestEntries();

        Carbon::setToStringFormat('F jS, Y');
        $this->beforeApplicationDestroyed(fn () => Carbon::resetToStringFormat());

        $entries = Entry::query()
            ->where('test_date', Carbon::parse('2021-11-15T23:31:00+03:00'))
            ->get();

        $this->assertEquals(['1'], $entries->map->id()->all());

        $entries = Entry::query()
            ->where('test_date', Carbon::parse('2021-11-15T20:31:01Z'))
            ->get();

        $this->assertCount(0, $entries);
    }

    #[Test]
    public function entries_are_found_using_where_date()
    {
        $this->createWhereDateTestEntries();

        $entries = Entry::query()->whereDate('test_date', '2021-11-15')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->whereDate('test_date', 1637000264)->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->whereDate('test_date', '>=', '2021-11-15')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_date_with_a_carbon_instance_in_a_different_timezone()
    {
        $this->createWhereDateTestEntries();

        // 2021-11-15 02:00 in Moscow (+03:00) is 2021-11-14 23:00 in the app's (UTC) timezone,
        // so it should match Post 2 (stored as 2021-11-14) and not Post 1 or Post 3 (2021-11-15).
        $value = Carbon::create(2021, 11, 15, 2, 0, 0, 'Europe/Moscow');

        $entries = Entry::query()->whereDate('test_date', $value)->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 2'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_date_when_the_app_timezone_is_not_utc()
    {
        config()->set('app.timezone', 'Europe/Zurich');

        $this->createWhereDateTestEntries();

        // The entries are indexed in UTC, so Post 3 (2021-11-15 00:00 in Zurich) is stored
        // as 2021-11-14 23:00. It should still be found when querying for the 15th.
        $entries = Entry::query()->whereDate('test_date', Carbon::parse('2021-11-15', 'Europe/Zurich'))->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_month()
    {
        $this->createWhereDateTestEntries();

        $entries = Entry::query()->whereMonth('test_date', 11)->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 2', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->whereMonth('test_date', 9)->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 4'], $entries->map->title->all());

        $entries = Entry::query()->whereMonth('test_date', '<', 11)->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_day()
    {
        $this->createWhereDateTestEntries();

        $entries = Entry::query()->whereDay('test_date', 15)->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->whereDay('test_date', '<', 15)->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 2', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_year()
    {
        $this->createWhereDateTestEntries();

        $entries = Entry::query()->whereYear('test_date', 2021)->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 2', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->whereYear('test_date', '<', 2021)->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_time()
    {
        $this->createWhereDateTestEntries();

        $entries = Entry::query()->whereTime('test_date', '09:00')->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 2'], $entries->map->title->all());

        $entries = Entry::query()->whereTime('test_date', '>', '09:00')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 4'], $entries->map->title->all());

        // if we send full dates it should only consider the time part
        $entries = Entry::query()->whereTime('test_date', '2021-11-13 09:00')->get();
        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 2'], $entries->map->title->all());

        $entries = Entry::query()->whereTime('test_date', Carbon::createFromFormat('Y-m-d H:i', '2021-11-13 09:00'))->get();
        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 2'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_time_with_a_carbon_instance_in_a_different_timezone()
    {
        $this->createWhereDateTestEntries();

        // 2021-11-13 12:00 in Moscow (+03:00) is 09:00 in the app's (UTC) timezone,
        // matching Post 2's stored time.
        $value = Carbon::create(2021, 11, 13, 12, 0, 0, 'Europe/Moscow');

        $entries = Entry::query()->whereTime('test_date', $value)->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 2'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_time_when_the_app_timezone_is_not_utc()
    {
        config()->set('app.timezone', 'Europe/Zurich');

        $this->createWhereDateTestEntries();

        // Post 2's 09:00 in Zurich (+01:00) is indexed as 08:00 in UTC, so it should
        // still be found when querying for 09:00.
        $entries = Entry::query()->whereTime('test_date', Carbon::parse('2021-11-13 09:00', 'Europe/Zurich'))->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 2'], $entries->map->title->all());
    }

    private function createWhereDateTestEntries()
    {
        $blueprint = Blueprint::makeFromFields(['test_date' => ['type' => 'date', 'time_enabled' => true]]);
        Blueprint::shouldReceive('in')->with('collections/posts')->andReturn(collect(['posts' => $blueprint]));

        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_date' => '2021-11-15 20:31:04'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_date' => '2021-11-14 09:00:00'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_date' => '2021-11-15 00:00:00'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_date' => '2020-09-13 14:44:24'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_date' => null])->create();
    }

    #[Test]
    public function entries_are_found_using_where_null()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'text' => 'Text 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'text' => 'Text 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'text' => 'Text 4'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create();

        $entries = Entry::query()->whereNull('text')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 3', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_not_null()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'text' => 'Text 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'text' => 'Text 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'text' => 'Text 4'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create();

        $entries = Entry::query()->whereNotNull('text')->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 2', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_null()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'text' => 'Text 1', 'content' => 'Content 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'text' => 'Text 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'content' => 'Content 1'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'text' => 'Text 4'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create();

        $entries = Entry::query()->whereNull('text')->orWhereNull('content')->get();

        $this->assertCount(4, $entries);
        $this->assertEquals(['Post 3', 'Post 5', 'Post 2', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_not_null()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'text' => 'Text 1', 'content' => 'Content 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'text' => 'Text 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'content' => 'Content 1'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'text' => 'Text 4'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create();

        $entries = Entry::query()->whereNotNull('content')->orWhereNotNull('text')->get();

        $this->assertCount(4, $entries);
        $this->assertEquals(['Post 1', 'Post 3', 'Post 2', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_column()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'other_title' => 'Not Post 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'other_title' => 'Not Post 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'other_title' => 'Post 3'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'other_title' => 'Post 4'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'other_title' => 'Not Post 5'])->create();

        $entries = Entry::query()->whereColumn('title', 'other_title')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 3', 'Post 4'], $entries->map->title->all());

        $entries = Entry::query()->whereColumn('title', '!=', 'other_title')->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 2', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_nested_where()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create();
        EntryFactory::id('6')->slug('post-6')->collection('posts')->data(['title' => 'Post 6'])->create();

        $entries = Entry::query()
            ->where(function ($query) {
                $query->where('title', 'Post 1');
            })
            ->orWhere(function ($query) {
                $query->where('title', 'Post 3')->orWhere('title', 'Post 4');
            })
            ->orWhere('title', 'Post 6')
            ->get();

        $this->assertCount(4, $entries);
        $this->assertEquals(['1', '3', '4', '6'], $entries->map->id()->all());
    }

    #[Test]
    public function entries_are_found_using_nested_where_in()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create();
        EntryFactory::id('6')->slug('post-6')->collection('posts')->data(['title' => 'Post 6'])->create();
        EntryFactory::id('7')->slug('post-7')->collection('posts')->data(['title' => 'Post 7'])->create();
        EntryFactory::id('8')->slug('post-8')->collection('posts')->data(['title' => 'Post 8'])->create();
        EntryFactory::id('9')->slug('post-9')->collection('posts')->data(['title' => 'Post 9'])->create();

        $entries = Entry::query()
            ->where(function ($query) {
                $query->whereIn('title', ['Post 1', 'Post 2']);
            })
            ->orWhere(function ($query) {
                $query->where('title', 'Post 4')->orWhereIn('title', ['Post 6', 'Post 7']);
            })
            ->orWhere('title', 'Post 9')
            ->get();

        $this->assertCount(6, $entries);
        $this->assertEquals(['1', '2', '4', '6', '7', '9'], $entries->map->id()->all());
    }

    #[Test]
    public function entries_are_found_using_nested_where_on_collection()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->create();
        EntryFactory::id('3')->slug('page-1')->collection('pages')->data(['title' => 'Page 1'])->create();
        EntryFactory::id('4')->slug('page-2')->collection('pages')->data(['title' => 'Page 2'])->create();
        EntryFactory::id('5')->slug('event-1')->collection('events')->data(['title' => 'Event 1'])->create();

        $entries = Entry::query()
            ->where(function ($query) {
                $query->where('collection', 'posts');
            })
            ->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['1', '2'], $entries->map->id()->all());

        $entries = Entry::query()
            ->where(function ($query) {
                $query->where('collection', 'posts')->orWhereIn('collection', ['events']);
            })
            ->orWhere('title', 'Page 2')
            ->get();

        $this->assertCount(4, $entries);
        $this->assertEquals(['1', '2', '5', '4'], $entries->map->id()->all());
    }

    #[Test]
    public function entries_are_found_using_where_between()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'number_field' => 8])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'number_field' => 9])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'number_field' => 10])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'number_field' => 11])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'number_field' => 12])->create();

        $entries = Entry::query()->whereBetween('number_field', [9, 11])->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 2', 'Post 3', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_not_between()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'number_field' => 8])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'number_field' => 9])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'number_field' => 10])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'number_field' => 11])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'number_field' => 12])->create();

        $entries = Entry::query()->whereNotBetween('number_field', [9, 11])->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_between()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'number_field' => 8])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'number_field' => 9])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'number_field' => 10])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'number_field' => 11])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'number_field' => 12])->create();

        $entries = Entry::query()->whereBetween('number_field', [9, 10])->orWhereBetween('number_field', [11, 12])->get();

        $this->assertCount(4, $entries);
        $this->assertEquals(['Post 2', 'Post 3', 'Post 4', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_not_between()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'number_field' => 8])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'number_field' => 9])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'number_field' => 10])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'number_field' => 11])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'number_field' => 12])->create();

        $entries = Entry::query()->where('slug', 'post-5')->orWhereNotBetween('number_field', [10, 12])->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 5', 'Post 1', 'Post 2'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_json_contains()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-3']])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_taxonomy' => ['taxonomy-3', 'taxonomy-4']])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_taxonomy' => ['taxonomy-5']])->create();

        $entries = Entry::query()->whereJsonContains('test_taxonomy', ['taxonomy-1', 'taxonomy-3'])->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 3'], $entries->map->title->all());

        $entries = Entry::query()->whereJsonContains('test_taxonomy', 'taxonomy-1')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_json_doesnt_contain()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-3']])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_taxonomy' => ['taxonomy-3', 'taxonomy-4']])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_taxonomy' => ['taxonomy-5']])->create();

        $entries = Entry::query()->whereJsonDoesntContain('test_taxonomy', ['taxonomy-1'])->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 2', 'Post 4', 'Post 5'], $entries->map->title->all());

        $entries = Entry::query()->whereJsonDoesntContain('test_taxonomy', 'taxonomy-1')->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 2', 'Post 4', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_json_contains()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-3']])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_taxonomy' => ['taxonomy-3', 'taxonomy-4']])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_taxonomy' => ['taxonomy-5']])->create();

        $entries = Entry::query()->whereJsonContains('test_taxonomy', ['taxonomy-1'])->orWhereJsonContains('test_taxonomy', ['taxonomy-5'])->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 3', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_json_doesnt_contain()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-3']])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_taxonomy' => ['taxonomy-3', 'taxonomy-4']])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_taxonomy' => ['taxonomy-5']])->create();

        $entries = Entry::query()->whereJsonContains('test_taxonomy', ['taxonomy-1'])->orWhereJsonDoesntContain('test_taxonomy', ['taxonomy-5'])->get();

        $this->assertCount(4, $entries);
        $this->assertEquals(['Post 1', 'Post 3', 'Post 2', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function or_where_json_length_with_two_arguments_uses_equality()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();

        $this->assertCount(0, Entry::query()->whereJsonLength('test_taxonomy', 5)->orWhereJsonLength('test_taxonomy', '>')->get());
    }

    #[Test]
    public function entries_are_found_using_where_json_length()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-3']])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_taxonomy' => ['taxonomy-3', 'taxonomy-4', 'taxonomy-5']])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_taxonomy' => ['taxonomy-5']])->create();

        $entries = Entry::query()->whereJsonLength('test_taxonomy', 1)->orWhereJsonLength('test_taxonomy', 3)->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 2', 'Post 5', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_json_overlaps()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-3']])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_taxonomy' => ['taxonomy-3', 'taxonomy-4']])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_taxonomy' => ['taxonomy-5']])->create();

        $entries = Entry::query()->whereJsonOverlaps('test_taxonomy', ['taxonomy-1', 'taxonomy-5'])->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 3', 'Post 5'], $entries->map->title->all());

        $entries = Entry::query()->whereJsonOverlaps('test_taxonomy', 'taxonomy-1')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_json_doesnt_overlap()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-3']])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_taxonomy' => ['taxonomy-3', 'taxonomy-4']])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_taxonomy' => ['taxonomy-5']])->create();

        $entries = Entry::query()->whereJsonDoesntOverlap('test_taxonomy', ['taxonomy-1'])->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 2', 'Post 4', 'Post 5'], $entries->map->title->all());

        $entries = Entry::query()->whereJsonDoesntOverlap('test_taxonomy', 'taxonomy-1')->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 2', 'Post 4', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_json_overlaps()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-3']])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_taxonomy' => ['taxonomy-3', 'taxonomy-4']])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_taxonomy' => ['taxonomy-5']])->create();

        $entries = Entry::query()->whereJsonOverlaps('test_taxonomy', ['taxonomy-1'])->orWhereJsonOverlaps('test_taxonomy', ['taxonomy-5'])->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 3', 'Post 5'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_or_where_json_doesnt_overlap()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-2']])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'test_taxonomy' => ['taxonomy-3']])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'test_taxonomy' => ['taxonomy-1', 'taxonomy-3']])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'test_taxonomy' => ['taxonomy-3', 'taxonomy-4']])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'test_taxonomy' => ['taxonomy-5']])->create();

        $entries = Entry::query()->whereJsonOverlaps('test_taxonomy', ['taxonomy-1'])->orWhereJsonDoesntOverlap('test_taxonomy', ['taxonomy-5'])->get();

        $this->assertCount(4, $entries);
        $this->assertEquals(['Post 1', 'Post 3', 'Post 2', 'Post 4'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_array_of_wheres()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'content' => 'Test'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'content' => 'Test two'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'content' => 'Test'])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'content' => 'Test two'])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'content' => 'Test'])->create();
        EntryFactory::id('6')->slug('post-6')->collection('posts')->data(['title' => 'Post 6', 'content' => 'Test two'])->create();

        $entries = Entry::query()
            ->where([
                'content' => 'Test',
                ['title', '<>', 'Post 1'],
            ])
            ->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['3', '5'], $entries->map->id()->all());
    }

    #[Test]
    public function entries_are_found_using_where_with_json_value()
    {
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1', 'content' => ['value' => 1]])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2', 'content' => ['value' => 2]])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3', 'content' => ['value' => 3]])->create();
        EntryFactory::id('4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4', 'content' => ['value' => 2]])->create();
        EntryFactory::id('5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5', 'content' => ['value' => 1]])->create();
        // the following two entries use scalars for the content field to test that they get successfully ignored.
        EntryFactory::id('6')->slug('post-6')->collection('posts')->data(['title' => 'Post 6', 'content' => 'string'])->create();
        EntryFactory::id('7')->slug('post-7')->collection('posts')->data(['title' => 'Post 7', 'content' => 123])->create();

        $entries = Entry::query()->where('content->value', 1)->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 5'], $entries->map->title->all());

        $entries = Entry::query()->where('content->value', '<>', 1)->get();

        $this->assertCount(5, $entries);
        $this->assertEquals(['Post 2', 'Post 3', 'Post 4', 'Post 6', 'Post 7'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_when()
    {
        $this->createDummyCollectionAndEntries();

        $entries = Entry::query()->when(true, function ($query) {
            $query->where('title', 'Post 1');
        })->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 1'], $entries->map->title->all());

        $entries = Entry::query()->when(false, function ($query) {
            $query->where('title', 'Post 1');
        })->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 2', 'Post 3'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_unless()
    {
        $this->createDummyCollectionAndEntries();

        $entries = Entry::query()->unless(true, function ($query) {
            $query->where('title', 'Post 1');
        })->get();

        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 2', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->unless(false, function ($query) {
            $query->where('title', 'Post 1');
        })->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 1'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_tap()
    {
        $this->createDummyCollectionAndEntries();

        $entries = Entry::query()->tap(function ($query) {
            $query->where('title', 'Post 1');
        })->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 1'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_by_id_in_any_collection()
    {
        Collection::make('posts')->save();
        Collection::make('pages')->save();
        EntryFactory::id('post-a')->slug('a')->collection('posts')->data(['title' => 'Post A'])->create();
        EntryFactory::id('page-a')->slug('a')->collection('pages')->data(['title' => 'Page A'])->create();

        $this->assertSame('page-a', Entry::find('page-a')->id());
        $this->assertSame('post-a', Entry::query()->where('id', 'post-a')->where('title', 'Post A')->first()->id());
        $this->assertNull(Entry::query()->where('collection', 'posts')->where('id', 'page-a')->first());
        $this->assertNull(Entry::query()->where('id', 'post-a')->where('title', 'Page A')->first());
        $this->assertNull(Entry::find('missing'));
        $this->assertSame(['page-a', 'post-a'], Entry::query()->where('id', 'page-a')->orWhere('id', 'post-a')->get()->map->id()->sort()->values()->all());
    }

    #[Test]
    public function entries_of_a_collection_queried_twice_are_found_once()
    {
        $this->createDummyCollectionAndEntries();

        $this->assertSame(1, Entry::query()->whereIn('collection', ['posts', 'posts'])->where('title', 'Post 1')->count());
        $this->assertSame(1, Entry::query()->whereIn('collection', ['posts', 'posts'])->where('id', 'id-1')->count());
        $this->assertSame(2, Entry::query()->whereIn('collection', ['posts', 'posts'])->whereIn('title', ['Post 1', 'Post 2'])->count());
    }

    #[Test]
    public function ids_are_compared_case_insensitively()
    {
        Collection::make('posts')->save();
        EntryFactory::id('Mixed-Case')->slug('a')->collection('posts')->create();

        $this->assertSame('Mixed-Case', Entry::query()->where('id', 'mixed-case')->first()?->id());
        $this->assertSame('Mixed-Case', Entry::query()->where('id', 'Mixed-Case')->first()?->id());
    }

    #[Test]
    public function it_substitutes_entries_by_id()
    {
        Collection::make('posts')->routes('/posts/{slug}')->save();
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create();

        $substitute = EntryFactory::id('2')->slug('replaced-post-2')->collection('posts')->data(['title' => 'Replaced Post 2'])->make();

        $found = Entry::query()->where('id', 2)->first();
        $this->assertNotNull($found);
        $this->assertNotSame($found, $substitute);

        Entry::substitute($substitute);

        $found = Entry::query()->where('id', 2)->first();
        $this->assertNotNull($found);
        $this->assertSame($found, $substitute);
    }

    #[Test]
    public function it_substitutes_entries_by_uri()
    {
        Collection::make('posts')->routes('/posts/{slug}')->save();
        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->create();
        EntryFactory::id('3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->create();

        $substitute = EntryFactory::id('2')->slug('replaced-post-2')->collection('posts')->data(['title' => 'Replaced Post 2'])->make();

        $found = Entry::findByUri('/posts/post-2');
        $this->assertNotNull($found);
        $this->assertNotSame($found, $substitute);

        $this->assertNull(Entry::findByUri('/posts/replaced-post-2'));

        Entry::substitute($substitute);

        $found = Entry::findByUri('/posts/replaced-post-2');
        $this->assertNotNull($found);
        $this->assertSame($found, $substitute);
    }

    #[Test]
    public function it_substitutes_entries_by_uri_and_site()
    {
        $this->setSites([
            'en' => ['url' => 'http://localhost/', 'locale' => 'en'],
            'fr' => ['url' => 'http://localhost/fr/', 'locale' => 'fr'],
        ]);

        Collection::make('posts')->routes('/posts/{slug}')->sites(['en', 'fr'])->save();
        EntryFactory::id('en-1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->locale('en')->create();
        EntryFactory::id('en-2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->locale('en')->create();
        EntryFactory::id('en-3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->locale('en')->create();
        EntryFactory::id('fr-1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->locale('fr')->create();
        EntryFactory::id('fr-2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->locale('fr')->create();
        EntryFactory::id('fr-3')->slug('post-3')->collection('posts')->data(['title' => 'Post 3'])->locale('fr')->create();

        $substituteEn = EntryFactory::id('en-2')->slug('replaced-post-2')->collection('posts')->data(['title' => 'Replaced Post 2'])->locale('en')->make();
        $substituteFr = EntryFactory::id('fr-2')->slug('replaced-post-2')->collection('posts')->data(['title' => 'Replaced Post 2'])->locale('fr')->make();

        $found = Entry::findByUri('/posts/post-2');
        $this->assertNotNull($found);
        $this->assertNotSame($found, $substituteEn);

        $found = Entry::findByUri('/posts/post-2', 'en');
        $this->assertNotNull($found);
        $this->assertNotSame($found, $substituteEn);

        $found = Entry::findByUri('/posts/post-2', 'fr');
        $this->assertNotNull($found);
        $this->assertNotSame($found, $substituteFr);

        $this->assertNull(Entry::findByUri('/posts/replaced-post-2'));
        $this->assertNull(Entry::findByUri('/posts/replaced-post-2', 'en'));
        $this->assertNull(Entry::findByUri('/posts/replaced-post-2', 'fr'));

        Entry::substitute($substituteEn);
        Entry::substitute($substituteFr);

        $found = Entry::findByUri('/posts/replaced-post-2');
        $this->assertNotNull($found);
        $this->assertSame($found, $substituteEn);

        $found = Entry::findByUri('/posts/replaced-post-2', 'en');
        $this->assertNotNull($found);
        $this->assertSame($found, $substituteEn);

        $found = Entry::findByUri('/posts/replaced-post-2', 'fr');
        $this->assertNotNull($found);
        $this->assertSame($found, $substituteFr);
    }

    #[Test]
    public function entries_are_found_using_scopes()
    {
        CustomScope::register();
        Entry::allowQueryScope(CustomScope::class);
        Entry::allowQueryScope(CustomScope::class, 'whereCustom');

        EntryFactory::id('1')->slug('post-1')->collection('posts')->data(['title' => 'Post 1'])->create();
        EntryFactory::id('2')->slug('post-2')->collection('posts')->data(['title' => 'Post 2'])->create();

        $this->assertCount(1, Entry::query()->customScope(['title' => 'Post 1'])->get());
        $this->assertCount(1, Entry::query()->whereCustom(['title' => 'Post 1'])->get());
    }

    #[Test]
    public function entries_are_found_using_offset()
    {
        $this->createDummyCollectionAndEntries();

        $entries = Entry::query()->get();
        $this->assertCount(3, $entries);
        $this->assertEquals(['Post 1', 'Post 2', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->offset(1)->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 2', 'Post 3'], $entries->map->title->all());
    }

    #[Test]
    public function it_returns_an_empty_page_when_the_offset_overflows()
    {
        $this->createDummyCollectionAndEntries();

        // A page number large enough to overflow the offset arithmetic used to crash
        // array_slice() with a float; it should just yield an empty page.
        $entries = Entry::query()->forPage(PHP_INT_MAX, 6)->get();

        $this->assertCount(0, $entries);
    }

    #[Test]
    public function entries_are_found_using_where_has_when_max_items_1()
    {
        $blueprint = Blueprint::makeFromFields(['entries_field' => ['type' => 'entries', 'max_items' => 1]]);
        Blueprint::shouldReceive('in')->with('collections/posts')->andReturn(collect(['posts' => $blueprint]));

        $this->createDummyCollectionAndEntries();

        Entry::find('id-1')
            ->merge([
                'entries_field' => 'id-2',
            ])
            ->save();

        Entry::find('id-3')
            ->merge([
                'entries_field' => 'id-1',
            ])
            ->save();

        $entries = Entry::query()->whereHas('entries_field')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->whereHas('entries_field', function ($subquery) {
            $subquery->where('title', 'Post 2');
        })
            ->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 1'], $entries->map->title->all());

        $entries = Entry::query()->whereDoesntHave('entries_field', function ($subquery) {
            $subquery->where('title', 'Post 2');
        })
            ->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 2', 'Post 3'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_has_when_max_items_not_1()
    {
        $blueprint = Blueprint::makeFromFields(['entries_field' => ['type' => 'entries']]);
        Blueprint::shouldReceive('in')->with('collections/posts')->andReturn(collect(['posts' => $blueprint]));

        $this->createDummyCollectionAndEntries();

        Entry::find('id-1')
            ->merge([
                'entries_field' => ['id-2', 'id-1'],
            ])
            ->save();

        Entry::find('id-3')
            ->merge([
                'entries_field' => ['id-1', 'id-2'],
            ])
            ->save();

        $entries = Entry::query()->whereHas('entries_field')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->whereHas('entries_field', function ($subquery) {
            $subquery->where('title', 'Post 2');
        })
            ->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());

        $entries = Entry::query()->whereDoesntHave('entries_field', function ($subquery) {
            $subquery->where('title', 'Post 2');
        })
            ->get();

        $this->assertCount(1, $entries);
        $this->assertEquals(['Post 2'], $entries->map->title->all());
    }

    #[Test]
    public function entries_are_found_using_where_relation()
    {
        $blueprint = Blueprint::makeFromFields(['entries_field' => ['type' => 'entries']]);
        Blueprint::shouldReceive('in')->with('collections/posts')->andReturn(collect(['posts' => $blueprint]));

        $this->createDummyCollectionAndEntries();

        Entry::find('id-1')
            ->merge([
                'entries_field' => ['id-2', 'id-1'],
            ])
            ->save();

        Entry::find('id-3')
            ->merge([
                'entries_field' => ['id-1', 'id-2'],
            ])
            ->save();

        $entries = Entry::query()->whereRelation('entries_field', 'title', 'Post 2')->get();

        $this->assertCount(2, $entries);
        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());
    }

    #[Test]
    public function where_relation_with_three_arguments_treats_an_operator_like_value_as_the_value()
    {
        $blueprint = Blueprint::makeFromFields(['entries_field' => ['type' => 'entries']]);
        Blueprint::shouldReceive('in')->with('collections/posts')->andReturn(collect(['posts' => $blueprint]));

        $this->createDummyCollectionAndEntries();

        Entry::find('id-1')->merge(['entries_field' => ['id-2']])->save();
        Entry::find('id-3')->merge(['entries_field' => ['id-1']])->save();

        $this->assertCount(0, Entry::query()->whereRelation('entries_field', 'title', '<>')->get());
        $this->assertCount(0, Entry::query()->where('title', 'nope')->orWhereRelation('entries_field', 'title', '<>')->get());
        $this->assertEquals(['Post 1'], Entry::query()->whereRelation('entries_field', 'title', '<>', 'Post 1')->get()->map->title->all());
    }

    #[Test]
    #[DataProvider('likeProvider')]
    public function entries_are_found_using_like($like, $expected)
    {
        Collection::make('posts')->save();

        collect([
            'on',
            'only',
            'foo',
            'food',
            'boo',
            'foo bar',
            'foo_bar',
            'foodbar',
            'hello world',
            'waterworld',
            'world of warcraft',
            '20%',
            '20% of the time',
            '20 something',
            'Pi is 3.14159',
            'Pi is not 3x14159',
            'Use a [4.x] prefix for PRs',
            '/',
            '/ test',
            'test /',
            'test / test',
            'Über dem Meer',
            'über dem meer',
            'Ärger',
        ])->each(function ($val, $i) {
            EntryFactory::id($i)
                ->slug('post-'.$i)
                ->collection('posts')
                ->data(['title' => $val])
                ->create();
        });

        $this->assertEquals($expected, Entry::query()->where('title', 'like', $like)->get()->map->title->all());
    }

    public static function likeProvider()
    {
        return collect([
            'foo' => ['foo'],
            'foo%' => ['foo', 'food', 'foo bar', 'foo_bar', 'foodbar'],
            '%world' => ['hello world', 'waterworld'],
            '%world%' => ['hello world', 'waterworld', 'world of warcraft'],
            '_oo' => ['foo', 'boo'],
            'o_' => ['on'],
            'foo_bar' => ['foo bar', 'foo_bar', 'foodbar'],
            'foo__bar' => [],
            'fo__bar' => ['foo bar', 'foo_bar', 'foodbar'],
            'foo\_bar' => ['foo_bar'],
            '20\%' => ['20%'],
            '20\%%' => ['20%', '20% of the time'],
            '%3.14%' => ['Pi is 3.14159'],
            '%[4%' => ['Use a [4.x] prefix for PRs'],
            '/' => ['/'],
            '%/' => ['/', 'test /'],
            '/%' => ['/', '/ test'],
            '%/%' => ['/', '/ test', 'test /', 'test / test'],
            '%über%' => ['Über dem Meer', 'über dem meer'],
            '%Über%' => ['Über dem Meer', 'über dem meer'],
            '%ärger%' => ['Ärger'],
            '%Ärger%' => ['Ärger'],
        ])->mapWithKeys(function ($expected, $like) {
            return [$like => [$like, $expected]];
        });
    }

    #[Test]
    public function entries_are_found_using_chunk()
    {
        $this->createDummyCollectionAndEntries();

        $chunks = 0;

        Entry::query()->chunk(2, function ($entries, $page) use (&$chunks) {
            if ($page === 1) {
                $this->assertCount(2, $entries);
                $this->assertEquals(['Post 1', 'Post 2'], $entries->map->title->all());
            } else {
                $this->assertCount(1, $entries);
                $this->assertEquals(['Post 3'], $entries->map->title->all());
            }

            $chunks++;
        });

        $this->assertEquals(2, $chunks);
    }

    #[Test]
    public function entries_are_found_using_chunk_with_limits_where_limit_is_less_than_total()
    {
        $this->createDummyCollectionAndEntries();

        $chunks = 0;

        Entry::query()->limit(2)->chunk(1, function ($entries, $page) use (&$chunks) {
            if ($page === 1) {
                $this->assertCount(1, $entries);
                $this->assertEquals(['Post 1'], $entries->map->title->all());
            } else {
                $this->assertCount(1, $entries);
                $this->assertEquals(['Post 2'], $entries->map->title->all());
            }

            $chunks++;
        });

        $this->assertEquals(2, $chunks);
    }

    #[Test]
    public function entries_are_found_using_chunk_with_limits_where_limit_is_more_than_total()
    {
        $this->createDummyCollectionAndEntries();

        $chunks = 0;

        Entry::query()->limit(10)->chunk(2, function ($entries, $page) use (&$chunks) {
            if ($page === 1) {
                $this->assertCount(2, $entries);
                $this->assertEquals(['Post 1', 'Post 2'], $entries->map->title->all());
            } elseif ($page === 2) {
                $this->assertCount(1, $entries);
                $this->assertEquals(['Post 3'], $entries->map->title->all());
            } else {
                $this->fail('Should have had two pages.');
            }

            $chunks++;
        });

        $this->assertEquals(2, $chunks);
    }

    #[Test]
    public function entries_are_found_using_chunk_with_offset()
    {
        $this->createDummyCollectionAndEntries();

        $chunks = 0;

        Entry::query()->offset(1)->chunk(2, function ($entries, $page) use (&$chunks) {
            if ($page === 1) {
                $this->assertCount(2, $entries);
                $this->assertEquals(['Post 2', 'Post 3'], $entries->map->title->all());
            } else {
                $this->fail('Should only have had one page.');
            }

            $chunks++;
        });

        $this->assertEquals(1, $chunks);
    }

    #[Test]
    public function entries_are_found_using_chunk_with_offset_where_more_than_total()
    {
        $this->createDummyCollectionAndEntries();

        $chunks = 0;

        Entry::query()->offset(3)->chunk(2, function ($entries, $page) use (&$chunks) {
            $chunks++;
        });

        $this->assertEquals(0, $chunks);
    }

    #[Test]
    public function entries_are_found_using_chunk_with_limits_and_offsets()
    {
        $this->createDummyCollectionAndEntries();

        EntryFactory::id('id-4')->slug('post-4')->collection('posts')->data(['title' => 'Post 4'])->create();
        EntryFactory::id('id-5')->slug('post-5')->collection('posts')->data(['title' => 'Post 5'])->create();
        EntryFactory::id('id-6')->slug('post-6')->collection('posts')->data(['title' => 'Post 6'])->create();
        EntryFactory::id('id-7')->slug('post-7')->collection('posts')->data(['title' => 'Post 7'])->create();

        $chunks = 0;

        Entry::query()->orderBy('id', 'asc')->offset(2)->limit(3)->chunk(2, function ($entries, $page) use (&$chunks) {
            if ($page === 1) {
                $this->assertCount(2, $entries);
                $this->assertEquals(['Post 3', 'Post 4'], $entries->map->title->all());
            } elseif ($page === 2) {
                $this->assertCount(1, $entries);
                $this->assertEquals(['Post 5'], $entries->map->title->all());
            } else {
                $this->fail('Should only have had two pages.');
            }

            $chunks++;
        });

        $this->assertEquals(2, $chunks);
    }

    #[Test]
    public function entries_are_found_using_lazy()
    {
        $this->createDummyCollectionAndEntries();

        $entries = Entry::query()->lazy();

        $this->assertInstanceOf(\Illuminate\Support\LazyCollection::class, $entries);
        $this->assertCount(3, $entries);
    }

    #[Test]
    public function entries_can_be_reordered()
    {
        $this->createDummyCollectionAndEntries();

        $this->assertSame(['post-3', 'post-2', 'post-1'], Entry::query()->orderBy('title', 'desc')->get()->map->slug()->all());

        $this->assertSame(['post-1', 'post-2', 'post-3'], Entry::query()->orderBy('title', 'desc')->reorder()->orderBy('asc', 'desc')->get()->map->slug()->all());
    }

    #[Test]
    public function entries_are_sorted_naturally()
    {
        Collection::make('headings')->save();
        EntryFactory::id('a')->slug('heading-10')->collection('headings')->data(['title' => 'Heading 10'])->create();
        EntryFactory::id('b')->slug('heading-2')->collection('headings')->data(['title' => 'Heading 2'])->create();
        EntryFactory::id('c')->slug('heading-1')->collection('headings')->data(['title' => 'Heading 1'])->create();

        $this->assertSame(['heading-1', 'heading-2', 'heading-10'], Entry::query()->where('collection', 'headings')->orderBy('title')->get()->map->slug()->all());
        $this->assertSame(['heading-10', 'heading-2', 'heading-1'], Entry::query()->where('collection', 'headings')->orderBy('title', 'desc')->get()->map->slug()->all());
    }

    #[Test]
    public function filtering_using_where_status_column_throws_exception()
    {
        $this->withoutDeprecationHandling();
        $this->expectException(StatusFilterNotSupportedException::class);
        $this->expectExceptionMessage('Filtering by status is not supported. Use whereStatus() instead.');

        $this->createDummyCollectionAndEntries();

        Entry::query()->where('collection', 'posts')->where('status', 'published')->get();
    }

    #[Test]
    public function filtering_using_whereIn_status_column_throws_exception()
    {
        $this->withoutDeprecationHandling();
        $this->expectException(StatusFilterNotSupportedException::class);
        $this->expectExceptionMessage('Filtering by status is not supported. Use whereStatus() instead.');

        $this->createDummyCollectionAndEntries();

        Entry::query()->where('collection', 'posts')->whereIn('status', ['published'])->get();
    }

    #[Test]
    public function filtering_by_unexpected_status_throws_exception()
    {
        $this->expectExceptionMessage('Invalid status [foo]');

        Entry::query()->whereStatus('foo')->get();
    }

    #[Test]
    #[DataProvider('filterByStatusProvider')]
    public function it_filters_by_status($status, $expected)
    {
        Collection::make('pages')->dated(false)->save();
        EntryFactory::collection('pages')->id('page')->published(true)->create();
        EntryFactory::collection('pages')->id('page-draft')->published(false)->create();

        Collection::make('blog')->dated(true)->futureDateBehavior('private')->pastDateBehavior('public')->save();
        EntryFactory::collection('blog')->id('blog-future')->published(true)->date(now()->addDay())->create();
        EntryFactory::collection('blog')->id('blog-future-draft')->published(false)->date(now()->addDay())->create();
        EntryFactory::collection('blog')->id('blog-past')->published(true)->date(now()->subDay())->create();
        EntryFactory::collection('blog')->id('blog-past-draft')->published(false)->date(now()->subDay())->create();

        Collection::make('events')->dated(true)->futureDateBehavior('public')->pastDateBehavior('private')->save();
        EntryFactory::collection('events')->id('event-future')->published(true)->date(now()->addDay())->create();
        EntryFactory::collection('events')->id('event-future-draft')->published(false)->date(now()->addDay())->create();
        EntryFactory::collection('events')->id('event-past')->published(true)->date(now()->subDay())->create();
        EntryFactory::collection('events')->id('event-past-draft')->published(false)->date(now()->subDay())->create();

        Collection::make('calendar')->dated(true)->futureDateBehavior('public')->pastDateBehavior('public')->save();
        EntryFactory::collection('calendar')->id('calendar-future')->published(true)->date(now()->addDay())->create();
        EntryFactory::collection('calendar')->id('calendar-future-draft')->published(false)->date(now()->addDay())->create();
        EntryFactory::collection('calendar')->id('calendar-past')->published(true)->date(now()->subDay())->create();
        EntryFactory::collection('calendar')->id('calendar-past-draft')->published(false)->date(now()->subDay())->create();

        Collection::make('news')->dated(true)->futureDateBehavior('unlisted')->pastDateBehavior('public')->save();
        EntryFactory::collection('news')->id('news-future')->published(true)->date(now()->addDay())->create();
        EntryFactory::collection('news')->id('news-future-draft')->published(false)->date(now()->addDay())->create();
        EntryFactory::collection('news')->id('news-past')->published(true)->date(now()->subDay())->create();
        EntryFactory::collection('news')->id('news-past-draft')->published(false)->date(now()->subDay())->create();

        Collection::make('alerts')->dated(true)->futureDateBehavior('public')->pastDateBehavior('unlisted')->save();
        EntryFactory::collection('alerts')->id('alerts-future')->published(true)->date(now()->addDay())->create();
        EntryFactory::collection('alerts')->id('alerts-future-draft')->published(false)->date(now()->addDay())->create();
        EntryFactory::collection('alerts')->id('alerts-past')->published(true)->date(now()->subDay())->create();
        EntryFactory::collection('alerts')->id('alerts-past-draft')->published(false)->date(now()->subDay())->create();

        Collection::make('promos')->dated(true)->futureDateBehavior('private')->pastDateBehavior('private')->save();
        EntryFactory::collection('promos')->id('promo-future')->published(true)->date(now()->addDay())->create();
        EntryFactory::collection('promos')->id('promo-future-draft')->published(false)->date(now()->addDay())->create();
        EntryFactory::collection('promos')->id('promo-past')->published(true)->date(now()->subDay())->create();
        EntryFactory::collection('promos')->id('promo-past-draft')->published(false)->date(now()->subDay())->create();

        // Undated, but with customized date behavior. Nonsensical situation, but it can happen.
        // See https://github.com/statamic/eloquent-driver/issues/288
        Collection::make('undated')->dated(false)->futureDateBehavior('private')->pastDateBehavior('private')->save();
        EntryFactory::collection('undated')->id('undated')->published(true)->create();
        EntryFactory::collection('undated')->id('undated-draft')->published(false)->create();

        $this->assertEquals($expected, Entry::query()->whereStatus($status)->get()->map->id->all());
    }

    public static function filterByStatusProvider()
    {
        return [
            'draft' => ['draft', [
                'page-draft',
                'blog-future-draft',
                'blog-past-draft',
                'event-future-draft',
                'event-past-draft',
                'calendar-future-draft',
                'calendar-past-draft',
                'news-future-draft',
                'news-past-draft',
                'alerts-future-draft',
                'alerts-past-draft',
                'promo-future-draft',
                'promo-past-draft',
                'undated-draft',
            ]],
            'published' => ['published', [
                'page',
                'blog-past',
                'event-future',
                'calendar-future',
                'calendar-past',
                'news-future',
                'news-past',
                'alerts-future',
                'alerts-past',
                'undated',
            ]],
            'scheduled' => ['scheduled', [
                'blog-future',
                'promo-future',
            ]],
            'expired' => ['expired', [
                'event-past',
                'promo-past',
            ]],
        ];
    }

    #[Test]
    public function values_can_be_plucked()
    {
        $this->createDummyCollectionAndEntries();
        Entry::find('id-2')->set('type', 'b')->save();
        Entry::find('id-3')->set('type', 'b')->save();
        Collection::make('things')->save();
        EntryFactory::id('id-4')->slug('thing-1')->collection('things')->data(['title' => 'Thing 1', 'type' => 'a'])->create();
        EntryFactory::id('id-5')->slug('thing-2')->collection('things')->data(['title' => 'Thing 2', 'type' => 'b'])->create();

        $this->assertEquals([
            'id-1' => 'post-1',
            'id-2' => 'post-2',
            'id-3' => 'post-3',
            'id-4' => 'thing-1',
            'id-5' => 'thing-2',
        ], Entry::query()->pluck('slug', 'id')->all());

        $this->assertEquals([
            'post-1',
            'post-2',
            'post-3',
            'thing-1',
            'thing-2',
        ], Entry::query()->pluck('slug')->all());

        // Assert only queried values are plucked.
        $this->assertSame([
            'post-2',
            'post-3',
            'thing-2',
        ], Entry::query()->where('type', 'b')->pluck('slug')->all());
    }

    #[Test]
    public function can_get_min_value()
    {
        $this->createDummyCollectionAndEntries();
        Entry::find('id-2')->set('type', 'b')->set('quantity', 2)->save();
        Entry::find('id-3')->set('type', 'b')->set('quantity', 3)->save();
        Collection::make('things')->save();
        EntryFactory::id('id-4')->slug('thing-1')->collection('things')->data(['type' => 'a', 'quantity' => 4])->create();
        EntryFactory::id('id-5')->slug('thing-2')->collection('things')->data(['type' => 'b', 'quantity' => 5])->create();

        $this->assertEquals(2, Entry::query()->min('quantity'));

        // Assert only queried values are plucked.
        $this->assertEquals(4, Entry::query()->where('type', 'a')->min('quantity'));

        // Assert returns null when there's no results.
        $this->assertNull(Entry::query()->where('type', 'c')->min('quantity'));
    }

    #[Test]
    public function can_get_max_value()
    {
        $this->createDummyCollectionAndEntries();
        Entry::find('id-2')->set('type', 'b')->set('quantity', 2)->save();
        Entry::find('id-3')->set('type', 'b')->set('quantity', 3)->save();
        Collection::make('things')->save();
        EntryFactory::id('id-4')->slug('thing-1')->collection('things')->data(['type' => 'a', 'quantity' => 4])->create();
        EntryFactory::id('id-5')->slug('thing-2')->collection('things')->data(['type' => 'b', 'quantity' => 5])->create();

        $this->assertEquals(5, Entry::query()->max('quantity'));

        // Assert only queried values are plucked.
        $this->assertEquals(4, Entry::query()->where('type', 'a')->max('quantity'));

        // Assert returns null when there's no results.
        $this->assertNull(Entry::query()->where('type', 'c')->max('quantity'));
    }

    #[Test]
    public function can_sum_values()
    {
        $this->createDummyCollectionAndEntries();
        Entry::find('id-2')->set('type', 'b')->set('quantity', 2)->save();
        Entry::find('id-3')->set('type', 'b')->set('quantity', 3)->save();
        Collection::make('things')->save();
        EntryFactory::id('id-4')->slug('thing-1')->collection('things')->data(['type' => 'a', 'quantity' => 4])->create();
        EntryFactory::id('id-5')->slug('thing-2')->collection('things')->data(['type' => 'b', 'quantity' => 5])->create();

        $this->assertEquals(14, Entry::query()->sum('quantity'));

        // Assert only queried values are plucked.
        $this->assertEquals(10, Entry::query()->where('type', 'b')->sum('quantity'));

        // Assert falls back to 0 when there's no results.
        $this->assertEquals(0, Entry::query()->where('type', 'c')->sum('quantity'));
    }

    #[Test]
    public function can_get_average_value()
    {
        $this->createDummyCollectionAndEntries();
        Entry::find('id-2')->set('type', 'b')->set('quantity', 2)->save();
        Entry::find('id-3')->set('type', 'b')->set('quantity', 3)->save();
        Collection::make('things')->save();
        EntryFactory::id('id-4')->slug('thing-1')->collection('things')->data(['type' => 'a', 'quantity' => 4])->create();
        EntryFactory::id('id-5')->slug('thing-2')->collection('things')->data(['type' => 'b', 'quantity' => 5])->create();

        $this->assertEquals(3.5, Entry::query()->average('quantity'));

        // Assert only queried values are plucked.
        $this->assertEquals(4, Entry::query()->where('type', 'a')->average('quantity'));

        // Assert returns null when there's no results.
        $this->assertNull(Entry::query()->where('type', 'c')->average('quantity'));
    }

    #[Test]
    public function entry_can_be_found_using_first_or_fail()
    {
        Collection::make('posts')->save();
        $entry = EntryFactory::collection('posts')->id('hoff')->slug('david-hasselhoff')->data(['title' => 'David Hasselhoff'])->create();

        $firstOrFail = Entry::query()
            ->where('collection', 'posts')
            ->where('id', 'hoff')
            ->firstOrFail();

        $this->assertSame($entry, $firstOrFail);
    }

    #[Test]
    public function exception_is_thrown_when_entry_does_not_exist_using_first_or_fail()
    {
        $this->expectException(RecordsNotFoundException::class);

        Entry::query()
            ->where('collection', 'posts')
            ->where('id', 'ze-hoff')
            ->firstOrFail();
    }

    #[Test]
    public function entry_can_be_found_using_first_or()
    {
        Collection::make('posts')->save();
        $entry = EntryFactory::collection('posts')->id('hoff')->slug('david-hasselhoff')->data(['title' => 'David Hasselhoff'])->create();

        $firstOrFail = Entry::query()
            ->where('collection', 'posts')
            ->where('id', 'hoff')
            ->firstOr(function () {
                return 'fallback';
            });

        $this->assertSame($entry, $firstOrFail);
    }

    #[Test]
    public function callback_is_called_when_entry_does_not_exist_using_first_or()
    {
        $firstOrFail = Entry::query()
            ->where('collection', 'posts')
            ->where('id', 'hoff')
            ->firstOr(function () {
                return 'fallback';
            });

        $this->assertSame('fallback', $firstOrFail);
    }

    #[Test]
    public function sole_entry_is_returned()
    {
        Collection::make('posts')->save();
        $entry = EntryFactory::collection('posts')->id('hoff')->slug('david-hasselhoff')->data(['title' => 'David Hasselhoff'])->create();

        $sole = Entry::query()
            ->where('collection', 'posts')
            ->where('id', 'hoff')
            ->sole();

        $this->assertSame($entry, $sole);
    }

    #[Test]
    public function exception_is_thrown_by_sole_when_multiple_entries_are_returned_from_query()
    {
        Collection::make('posts')->save();
        EntryFactory::collection('posts')->id('hoff')->slug('david-hasselhoff')->data(['title' => 'David Hasselhoff'])->create();
        EntryFactory::collection('posts')->id('smoff')->slug('joe-hasselsmoff')->data(['title' => 'Joe Hasselsmoff'])->create();

        $this->expectException(MultipleRecordsFoundException::class);

        Entry::query()
            ->where('collection', 'posts')
            ->sole();
    }

    #[Test]
    public function exception_is_thrown_by_sole_when_no_entries_are_returned_from_query()
    {
        $this->expectException(RecordsNotFoundException::class);

        Entry::query()
            ->where('collection', 'posts')
            ->sole();
    }

    #[Test]
    public function exists_returns_true_when_results_are_found()
    {
        $this->createDummyCollectionAndEntries();

        $this->assertTrue(Entry::query()->exists());
    }

    #[Test]
    public function exists_returns_false_when_no_results_are_found()
    {
        $this->assertFalse(Entry::query()->exists());
    }

    #[Test]
    public function sorting_by_unsafe_method_does_not_invoke_it()
    {
        $this->createDummyCollectionAndEntries();

        $count = Entry::all()->count();
        $this->assertGreaterThan(0, $count);

        Entry::query()->orderBy('delete', 'asc')->get();

        $this->assertCount($count, Entry::all());
    }

    #[Test]
    #[DataProvider('equalsProvider')]
    public function entries_are_found_by_what_a_value_equals($value, $expected)
    {
        Collection::make('posts')->save();
        collect([
            'a' => 'Red', 'b' => 'red', 'c' => 'RED ', 'd' => null, 'e' => '', 'f' => true, 'g' => false,
            'h' => 1, 'i' => '1', 'j' => 0, 'k' => 1.5, 'l' => '1.5', 'm' => 'Ünï',
        ])->each(fn ($thing, $id) => EntryFactory::id($id)->slug($id)->collection('posts')->data(['thing' => $thing])->create());

        $this->assertEquals($expected, Entry::query()->where('thing', $value)->get()->map->id()->all());
        $this->assertEquals($expected, Entry::query()->where('thing', '=', $value)->get()->map->id()->all());
    }

    public static function equalsProvider()
    {
        return [
            'string' => ['red', ['a', 'b']],
            'string in another case' => ['RED', ['a', 'b']],
            'string with a space' => ['red ', ['c']],
            'empty string' => ['', ['d', 'e', 'g']],
            'null' => [null, ['d', 'e', 'g']],
            'true' => [true, ['f', 'h', 'i']],
            'false' => [false, ['d', 'e', 'g']],
            'one' => [1, ['f', 'h', 'i']],
            'one as a string' => ['1', ['f', 'h', 'i']],
            'zero' => [0, ['j']],
            'float' => [1.5, ['k', 'l']],
            'accented' => ['Ünï', ['m']],
        ];
    }

    #[Test]
    public function a_date_is_found_by_the_date_it_equals()
    {
        Collection::make('posts')->dated(true)->save();
        EntryFactory::id('a')->slug('a')->collection('posts')->date('2021-11-15')->create();
        EntryFactory::id('b')->slug('b')->collection('posts')->date('2021-11-14')->create();

        $this->assertEquals(['a'], Entry::query()->where('date', \Illuminate\Support\Carbon::parse('2021-11-15'))->get()->map->id()->all());
        $this->assertEquals(['a'], Entry::query()->where('date', '2021-11-15 00:00:00')->get()->map->id()->all());
    }

    #[Test]
    public function a_query_builder_with_its_own_idea_of_equal_gets_to_use_it()
    {
        Collection::make('posts')->save();
        EntryFactory::id('a')->slug('a')->collection('posts')->data(['thing' => 'Red'])->create();
        EntryFactory::id('b')->slug('b')->collection('posts')->data(['thing' => 'red'])->create();

        $query = new CaseSensitiveEntryQueryBuilder(app(\Statamic\Stache\Stache::class)->store('entries'));

        $this->assertEquals(['b'], $query->where('thing', 'red')->get()->map->id()->all());
    }

    #[Test]
    public function the_pattern_for_a_like_is_worked_out_once_for_all_the_entries_it_is_tested_against()
    {
        $this->createDummyCollectionAndEntries();

        \Statamic\Facades\Pattern::partialMock()->shouldReceive('sqlLikeToRegex')->with('%post 1%')->once()->passthru();

        $this->assertEquals(['Post 1'], Entry::query()->where('title', 'like', '%post 1%')->get()->map->title->all());
    }

    #[Test]
    public function each_like_in_a_query_looks_for_its_own_thing()
    {
        $this->createDummyCollectionAndEntries();

        $entries = Entry::query()
            ->where('title', 'like', 'post%')
            ->where('title', 'not like', '%2')
            ->where(fn ($query) => $query->where('title', 'like', '%1')->orWhere('title', 'like', '%3'))
            ->get();

        $this->assertEquals(['Post 1', 'Post 3'], $entries->map->title->all());
    }
}

class CaseSensitiveEntryQueryBuilder extends \Statamic\Stache\Query\EntryQueryBuilder
{
    protected function filterTestEquals($item, $value)
    {
        return $item === $value;
    }
}

class CustomScope extends Scope
{
    public function apply($query, $params)
    {
        $query->where('title', $params['title']);
    }
}
