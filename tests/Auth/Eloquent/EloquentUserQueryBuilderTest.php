<?php

namespace Tests\Auth\Eloquent;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\User as Users;
use Statamic\Query\Scopes\Scope;
use Tests\TestCase;

class EloquentUserQueryBuilderTest extends TestCase
{
    public static $migrationsGenerated = false;

    public function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2019, 11, 21, 23, 39, 29));

        config([
            'statamic.users.repository' => 'eloquent',
            'auth.providers.users' => [
                'driver' => 'eloquent',
                'model' => User::class,
            ],
        ]);

        $this->loadMigrationsFrom(static::migrationsDir());

        $tmpDir = static::migrationsDir().'/tmp';

        if (! self::$migrationsGenerated) {
            $this->artisan('statamic:auth:migration', ['--path' => $tmpDir]);

            self::$migrationsGenerated = true;
        }

        $this->loadMigrationsFrom($tmpDir);
    }

    private static function migrationsDir()
    {
        return __DIR__.'/__migrations__';
    }

    public function tearDown(): void
    {
        Users::all()->each->delete();

        parent::tearDown();
    }

    public static function tearDownAfterClass(): void
    {
        // Clean up the orphaned migration file.
        (new Filesystem)->deleteDirectory(static::migrationsDir().'/tmp');

        parent::tearDownAfterClass();
    }

    #[Test]
    public function it_only_selects_one_row_when_getting_the_first_item()
    {
        User::create(['name' => 'Jack', 'email' => 'jack@statamic.com']);
        User::create(['name' => 'Jason', 'email' => 'jason@statamic.com']);
        User::create(['name' => 'Jesse', 'email' => 'jesse@statamic.com']);

        DB::enableQueryLog();

        $user = Users::query()->where('name', 'like', 'J%')->orderBy('name', 'desc')->first();

        $this->assertEquals('Jesse', $user->name());
        $this->assertStringContainsString('limit 1', DB::getQueryLog()[0]['query']);
    }

    #[Test]
    #[DataProvider('operatorValueProvider')]
    public function where_with_two_arguments_treats_an_operator_like_value_as_the_value($value)
    {
        User::create(['name' => 'Jack', 'email' => 'jack@statamic.com']);
        User::create(['name' => $value, 'email' => 'jason@statamic.com']);
        User::create(['name' => 'Bob', 'email' => 'bob@statamic.com']);

        $this->assertEquals(['jason@statamic.com'], Users::query()->where('name', $value)->get()->map->email()->all());
        $this->assertEquals(['jason@statamic.com'], Users::query()->where('name', 'nope')->orWhere('name', $value)->get()->map->email()->all());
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
    public function it_queries_by_scope()
    {
        NameScope::register();
        Users::allowQueryScope(NameScope::class);
        Users::allowQueryScope(NameScope::class, 'byName');

        User::create(['name' => 'Jack', 'email' => 'jack@statamic.com']);
        User::create(['name' => 'Jason', 'email' => 'jason@statamic.com']);
        User::create(['name' => 'Bob Down', 'email' => 'bob@down.com']);
        User::create(['name' => 'Bob Vance', 'email' => 'bob@vancerefridgeration.com']);

        // Scope defined in model ...
        // Eloquent model scopes can pass arguments.
        $this->assertEquals([
            'Jack', 'Jason',
        ], Users::query()->domain('statamic.com')->get()->map->name->all());

        // Statamic style scope ...
        // Statamic scopes require arrays.
        $this->assertEquals([
            'Bob Down', 'Bob Vance',
        ], Users::query()->name(['name' => 'bob'])->get()->map->name->all());

        // Statamic style scope with method ...
        $this->assertEquals([
            'Bob Down', 'Bob Vance',
        ], Users::query()->byName(['name' => 'bob'])->get()->map->name->all());

        // Otherwise calling a non-existent method should throw appropriate exception ...
        try {
            Users::query()->something()->get();
            $this->fail('Undefined method exception was not thrown.');
        } catch (\BadMethodCallException $e) {
            $this->assertEquals('Call to undefined method Illuminate\\Database\\Eloquent\\Builder::something()', $e->getMessage());
        }
    }
}

class NameScope extends Scope
{
    protected static $handle = 'name';

    public function apply($query, $values)
    {
        $query->where('name', 'like', '%'.$values['name'].'%');
    }
}
