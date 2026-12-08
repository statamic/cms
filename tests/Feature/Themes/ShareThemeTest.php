<?php

namespace Tests\Feature\Themes;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\User;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class ShareThemeTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    private const ENDPOINT = 'https://statamic.com/api/v1/marketplace/cp-themes';

    public function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    private function share()
    {
        return $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->postJson(cp_route('index').'/themes/share', [
                'name' => 'My Theme',
                'colors' => ['primary' => '#ff0000'],
                'darkColors' => ['primary' => '#00ff00'],
            ]);
    }

    #[Test]
    public function it_returns_the_marketplace_url()
    {
        Http::fake([self::ENDPOINT => Http::response(['url' => 'https://statamic.com/themes/abc'])]);

        $this->share()
            ->assertOk()
            ->assertExactJson(['url' => 'https://statamic.com/themes/abc']);

        Http::assertSent(fn (Request $request) => $request->url() === self::ENDPOINT && $request->data() === [
            'name' => 'My Theme',
            'colors' => ['primary' => '#ff0000'],
            'darkColors' => ['primary' => '#00ff00'],
        ]);
    }

    #[Test]
    public function it_forwards_marketplace_validation_errors()
    {
        Http::fake([self::ENDPOINT => Http::response([
            'message' => 'The colors.primary must be a valid CSS color.',
            'errors' => ['colors.primary' => ['The colors.primary must be a valid CSS color.']],
        ], 422)]);

        $this->share()
            ->assertUnprocessable()
            ->assertExactJson([
                'message' => 'The colors.primary must be a valid CSS color.',
                'errors' => ['colors.primary' => ['The colors.primary must be a valid CSS color.']],
            ]);
    }

    #[Test]
    public function it_fails_when_the_marketplace_errors()
    {
        Http::fake([self::ENDPOINT => Http::response(['message' => 'Server Error'], 500)]);

        $this->share()
            ->assertStatus(502)
            ->assertJson(['message' => 'Failed to share the theme. Please try again later.']);
    }

    #[Test]
    public function it_fails_when_the_marketplace_returns_a_non_json_response()
    {
        Http::fake([self::ENDPOINT => Http::response('<html>Bad Gateway</html>', 422)]);

        $this->share()
            ->assertStatus(502)
            ->assertJson(['message' => 'Failed to share the theme. Please try again later.']);
    }

    #[Test]
    public function it_fails_when_the_marketplace_response_has_no_url()
    {
        Http::fake([self::ENDPOINT => Http::response(['foo' => 'bar'])]);

        $this->share()
            ->assertStatus(502)
            ->assertJson(['message' => 'Failed to share the theme. Please try again later.']);
    }

    #[Test]
    public function it_fails_when_the_marketplace_is_unreachable()
    {
        Http::fake([self::ENDPOINT => Http::failedConnection()]);

        $this->share()
            ->assertStatus(502)
            ->assertJson(['message' => 'Failed to share the theme. Please try again later.']);
    }
}
