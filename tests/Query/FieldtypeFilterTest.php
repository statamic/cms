<?php

namespace Tests\Query;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Blueprint;
use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\Site;
use Statamic\Facades\Taxonomy;
use Statamic\Facades\Term;
use Statamic\Fields\Field;
use Statamic\Fieldtypes\Date as DateFieldtype;
use Statamic\Fieldtypes\Entries as EntriesFieldtype;
use Statamic\Fieldtypes\Integer as IntegerFieldtype;
use Statamic\Fieldtypes\Terms as TermsFieldtype;
use Statamic\Fieldtypes\Text;
use Statamic\Query\Scopes\Filters\Fields\Dimensions;
use Tests\Factories\EntryFactory;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class FieldtypeFilterTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    #[Test]
    #[DataProvider('completenessProvider')]
    public function it_determines_if_a_filter_is_complete($values, $expected)
    {
        $filter = (new Text)->setField(new Field('test', ['type' => 'text']))->filter();

        $this->assertEquals($expected, $filter->isComplete($values));
    }

    public static function completenessProvider()
    {
        return [
            'no operator' => [['value' => 'foo'], false],
            'operator but no value' => [['operator' => '='], false],
            'operator and value' => [['operator' => '=', 'value' => 'foo'], true],
            'zero string value' => [['operator' => '=', 'value' => '0'], true],
            'zero integer value' => [['operator' => '=', 'value' => 0], true],
            'null value' => [['operator' => '=', 'value' => null], false],
            'empty string value' => [['operator' => '=', 'value' => ''], false],
            'null operator without value' => [['operator' => 'null'], true],
            'not-null operator without value' => [['operator' => 'not-null'], true],
        ];
    }

    #[Test]
    #[DataProvider('dimensionsCompletenessProvider')]
    public function it_determines_if_a_dimensions_filter_is_complete($values, $expected)
    {
        $fieldtype = (new IntegerFieldtype)->setField(new Field('test', ['type' => 'integer']));
        $filter = new Dimensions($fieldtype);

        $this->assertEquals($expected, $filter->isComplete($values));
    }

    public static function dimensionsCompletenessProvider()
    {
        return [
            'all fields present' => [['dimension' => 'width', 'operator' => '=', 'value' => '100'], true],
            'zero value' => [['dimension' => 'width', 'operator' => '=', 'value' => 0], true],
            'zero string value' => [['dimension' => 'width', 'operator' => '=', 'value' => '0'], true],
            'null value' => [['dimension' => 'width', 'operator' => '=', 'value' => null], false],
            'missing value' => [['dimension' => 'width', 'operator' => '='], false],
            'missing dimension' => [['operator' => '=', 'value' => '100'], false],
        ];
    }

    #[Test]
    public function it_shows_the_terms_filter_badge_in_the_selected_site()
    {
        $this->setSites([
            'en' => ['url' => 'http://localhost/', 'locale' => 'en'],
            'fr' => ['url' => 'http://localhost/fr/', 'locale' => 'fr'],
        ]);

        Taxonomy::make('tags')->sites(['en', 'fr'])->save();

        Term::make('one')->taxonomy('tags')
            ->dataForLocale('en', ['title' => 'One'])
            ->dataForLocale('fr', ['title' => 'Un'])
            ->save();

        $filter = (new TermsFieldtype)
            ->setField(new Field('tags', ['type' => 'terms', 'taxonomies' => 'tags']))
            ->filter();

        Site::setSelected('fr');
        $this->assertEquals('Tags: Un', $filter->badge(['operator' => 'like', 'term' => 'one']));

        Site::setSelected('en');
        $this->assertEquals('Tags: One', $filter->badge(['operator' => 'like', 'term' => 'one']));
    }

    #[Test]
    #[DataProvider('entriesFilterProvider')]
    public function it_applies_the_entries_filter($maxItems, $values, $expected)
    {
        Collection::make('pages')->save();
        Collection::make('topics')->save();

        (new EntryFactory)->collection('topics')->id('topic-1')->slug('topic-one')->data(['title' => 'Topic One'])->create();
        (new EntryFactory)->collection('topics')->id('topic-2')->slug('topic-two')->data(['title' => 'Topic Two'])->create();

        if ($maxItems === 1) {
            (new EntryFactory)->collection('pages')->id('page-a')->slug('page-a')->data(['related' => 'topic-1'])->create();
            (new EntryFactory)->collection('pages')->id('page-b')->slug('page-b')->data(['related' => 'topic-2'])->create();
        } else {
            (new EntryFactory)->collection('pages')->id('page-a')->slug('page-a')->data(['related' => ['topic-1']])->create();
            (new EntryFactory)->collection('pages')->id('page-b')->slug('page-b')->data(['related' => ['topic-1', 'topic-2']])->create();
        }

        (new EntryFactory)->collection('pages')->id('page-c')->slug('page-c')->create();

        $filter = (new EntriesFieldtype)
            ->setField(new Field('related', ['type' => 'entries', 'max_items' => $maxItems]))
            ->filter();

        $query = Entry::query()->where('collection', 'pages');
        $filter->apply($query, 'related', $values);

        $this->assertEquals($expected, $query->get()->map->id()->sort()->values()->all());
    }

    public static function entriesFilterProvider()
    {
        return [
            'single: is' => [1, ['operator' => '=', 'value' => 'topic-1'], ['page-a']],
            'single: isnt' => [1, ['operator' => '!=', 'value' => 'topic-1'], ['page-b', 'page-c']],
            'single: empty' => [1, ['operator' => 'null', 'value' => null], ['page-c']],
            'single: not empty' => [1, ['operator' => 'not-null', 'value' => null], ['page-a', 'page-b']],
            'single: no entry selected' => [1, ['operator' => '=', 'value' => null], ['page-a', 'page-b', 'page-c']],
            'multiple: is' => [null, ['operator' => '=', 'value' => 'topic-1'], ['page-a', 'page-b']],
            'multiple: is, only one match' => [null, ['operator' => '=', 'value' => 'topic-2'], ['page-b']],
            'multiple: isnt' => [null, ['operator' => '!=', 'value' => 'topic-1'], ['page-c']],
            'multiple: empty' => [null, ['operator' => 'null', 'value' => null], ['page-c']],
            'multiple: not empty' => [null, ['operator' => 'not-null', 'value' => null], ['page-a', 'page-b']],
        ];
    }

    #[Test]
    #[DataProvider('dateRangeFilterProvider')]
    public function it_applies_the_date_filter_to_a_date_range($values, $expected)
    {
        Collection::make('events')->save();

        $blueprint = Blueprint::makeFromFields(['dates' => ['type' => 'date', 'mode' => 'range']]);
        Blueprint::shouldReceive('in')->with('collections/events')->andReturn(collect(['events' => $blueprint]));

        (new EntryFactory)->collection('events')->id('july')->slug('july')->data(['dates' => ['start' => '2026-07-21', 'end' => '2026-07-22']])->create();
        (new EntryFactory)->collection('events')->id('august')->slug('august')->data(['dates' => ['start' => '2026-08-10', 'end' => '2026-08-20']])->create();

        $this->travelTo('2026-08-20 12:00');

        $filter = (new DateFieldtype)
            ->setField(new Field('dates', ['type' => 'date', 'mode' => 'range']))
            ->filter();

        $query = Entry::query()->where('collection', 'events');
        $filter->apply($query, 'dates', $values);

        $this->assertEquals($expected, $query->get()->map->id()->sort()->values()->all());
    }

    public static function dateRangeFilterProvider()
    {
        return [
            'before the start' => [['operator' => '<', 'value' => '2026-07-21'], []],
            'before the end' => [['operator' => '<', 'value' => '2026-07-22'], ['july']],
            'after the start' => [['operator' => '>', 'value' => '2026-08-15'], ['august']],
            'after the end' => [['operator' => '>', 'value' => '2026-08-20'], []],
            'between, containing the range' => [['operator' => 'between', 'range_value' => ['start' => '2026-07-20', 'end' => '2026-07-26']], ['july']],
            'between, overlapping the start' => [['operator' => 'between', 'range_value' => ['start' => '2026-07-01', 'end' => '2026-08-10']], ['august', 'july']],
            'between, overlapping the end' => [['operator' => 'between', 'range_value' => ['start' => '2026-07-22', 'end' => '2026-07-30']], ['july']],
            'between, inside the range' => [['operator' => 'between', 'range_value' => ['start' => '2026-08-12', 'end' => '2026-08-14']], ['august']],
            'between, outside the range' => [['operator' => 'between', 'range_value' => ['start' => '2026-07-23', 'end' => '2026-08-09']], []],
            'past, ended before today' => [['operator' => 'past'], ['july']],
            'future, ends today' => [['operator' => 'future'], ['august']],
        ];
    }

    #[Test]
    #[DataProvider('datePastFutureFilterProvider')]
    public function it_applies_the_past_and_future_date_filters($timeEnabled, $values, $expected)
    {
        Collection::make('events')->save();

        $config = ['type' => 'date', 'time_enabled' => $timeEnabled];
        $blueprint = Blueprint::makeFromFields(['starts_at' => $config]);
        Blueprint::shouldReceive('in')->with('collections/events')->andReturn(collect(['events' => $blueprint]));

        $dates = $timeEnabled
            ? ['yesterday' => '2026-08-19 18:00', 'this-morning' => '2026-08-20 11:00', 'this-afternoon' => '2026-08-20 13:00']
            : ['yesterday' => '2026-08-19', 'today' => '2026-08-20', 'tomorrow' => '2026-08-21'];

        foreach ($dates as $id => $date) {
            (new EntryFactory)->collection('events')->id($id)->slug($id)->data(['starts_at' => $date])->create();
        }

        (new EntryFactory)->collection('events')->id('undated')->slug('undated')->create();

        $this->travelTo('2026-08-20 12:00');

        $filter = (new DateFieldtype)->setField(new Field('starts_at', $config))->filter();

        $this->assertTrue($filter->isComplete($values));

        $query = Entry::query()->where('collection', 'events');
        $filter->apply($query, 'starts_at', $values);

        $this->assertEquals($expected, $query->get()->map->id()->sort()->values()->all());
    }

    public static function datePastFutureFilterProvider()
    {
        return [
            'date: past' => [false, ['operator' => 'past'], ['yesterday']],
            'date: future includes today' => [false, ['operator' => 'future'], ['today', 'tomorrow']],
            'datetime: past' => [true, ['operator' => 'past'], ['this-morning', 'yesterday']],
            'datetime: future' => [true, ['operator' => 'future'], ['this-afternoon']],
        ];
    }

    #[Test]
    public function it_shows_the_entries_filter_badge()
    {
        Collection::make('topics')->save();

        (new EntryFactory)->collection('topics')->id('topic-1')->slug('topic-one')->data(['title' => 'Topic One'])->create();

        $filter = (new EntriesFieldtype)
            ->setField(new Field('related', ['type' => 'entries', 'display' => 'Related']))
            ->filter();

        $this->assertEquals('Related is Topic One', $filter->badge(['operator' => '=', 'value' => 'topic-1']));
        $this->assertEquals("Related isn't Topic One", $filter->badge(['operator' => '!=', 'value' => 'topic-1']));
        $this->assertEquals('Related empty', $filter->badge(['operator' => 'null', 'value' => null]));
        $this->assertEquals('Related not empty', $filter->badge(['operator' => 'not-null', 'value' => null]));
    }
}
