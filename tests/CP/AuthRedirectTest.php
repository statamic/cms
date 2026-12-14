<?php

namespace Tests\CP;

use Illuminate\Support\Facades\Route;
use Orchestra\Testbench\Attributes\DefineEnvironment;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Exceptions\AuthorizationException;
use Statamic\Facades\User;
use Statamic\Statamic;
use Tests\Auth\Eloquent\User as EloquentUser;
use Tests\FakesRoles;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class AuthRedirectTest extends TestCase
{
    use FakesRoles;
    use PreventSavingStacheItemsToDisk;

    protected function resolveApplicationConfiguration($app)
    {
        parent::resolveApplicationConfiguration($app);

        Statamic::pushCpRoutes(function () {
            Route::get('hammertime', function () {
                throw new AuthorizationException("Can't touch this.");
            });
        });
    }

    #[Test]
    public function it_redirects_back_to_referrer()
    {
        $this->setTestRoles(['test' => ['access cp']]);
        $user = tap(User::make()->assignRole('test'))->save();

        $this
            ->actingAs($user)
            ->from('/original')
            ->get('/cp/hammertime')
            ->assertRedirect('/original')
            ->assertSessionHas(['error' => "Can't touch this."]);
    }

    #[Test]
    public function it_redirects_to_cp_index_without_referrer()
    {
        $this->setTestRoles(['test' => ['access cp']]);
        $user = tap(User::make()->assignRole('test'))->save();

        $this
            ->actingAs($user)
            ->get('/cp/hammertime')
            ->assertRedirect(cp_route('index'))
            ->assertSessionHas(['error' => "Can't touch this."]);
    }

    #[Test]
    public function it_redirects_somewhere_if_the_referrer_was_the_login_page()
    {
        $this->setTestRoles(['test' => ['access cp']]);
        $user = tap(User::make()->assignRole('test'))->save();

        $this
            ->actingAs($user)
            ->from(cp_route('login'))
            ->get('/cp/hammertime')
            ->assertRedirect(cp_route('index'))
            ->assertSessionHas(['error' => "Can't touch this."]);
    }

    #[Test]
    public function it_does_not_redirect_to_external_referrer()
    {
        $this->setTestRoles(['test' => ['access cp']]);
        $user = tap(User::make()->assignRole('test'))->save();

        $this
            ->actingAs($user)
            ->withHeaders(['referer' => 'https://external.com'])
            ->get('/cp/hammertime')
            ->assertRedirect(cp_route('index'))
            ->assertSessionHas(['error' => "Can't touch this."]);
    }

    #[Test]
    public function it_redirects_to_unauthorized_view_if_there_would_be_a_redirect_loop()
    {
        $this->setTestRoles(['undashboardable' => ['access cp']]);
        $user = tap(User::make()->assignRole('draft_viewer'))->save();

        $this
            ->actingAs($user)
            ->get('/cp')
            ->assertRedirect(cp_route('unauthorized'))
            ->assertSessionHas(['error' => 'Unauthorized.']);
    }

    #[Test]
    #[DefineEnvironment('disableCpAuth')]
    public function it_redirects_back_to_referrer_when_cp_authentication_is_disabled()
    {
        $this->setTestRoles(['test' => ['access cp']]);
        $user = tap(User::make()->assignRole('test'))->save();

        $this
            ->actingAs($user)
            ->from('/original')
            ->get('/cp/hammertime')
            ->assertRedirect('/original')
            ->assertSessionHas(['error' => "Can't touch this."]);
    }

    #[Test]
    #[DefineEnvironment('disableCpAuth')]
    public function it_uses_the_configured_login_url_when_cp_authentication_is_disabled()
    {
        config(['statamic.cp.auth.redirect_to' => '/sign-in']);

        $this
            ->assertGuest()
            ->get(cp_route('unauthorized'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/Unauthorized')
                ->where('isLoggedIn', false)
                ->where('loginUrl', '/sign-in')
                ->where('logoutUrl', cp_route('logout').'?redirect=/sign-in')
            );
    }

    #[Test]
    #[DefineEnvironment('disableCpAuth')]
    public function it_shows_the_unauthorized_page_without_a_configured_login_url()
    {
        $user = tap(User::make())->save();

        $this
            ->actingAs($user)
            ->get(cp_route('unauthorized'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/Unauthorized')
                ->where('isLoggedIn', true)
                ->where('loginUrl', null)
                ->where('logoutUrl', cp_route('logout').'?redirect=/')
            );
    }

    protected function disableCpAuth($app)
    {
        $app['config']->set('statamic.cp.auth.enabled', false);
    }

    #[Test]
    public function it_redirects_to_login_when_authenticated_user_is_not_a_statamic_user()
    {
        $nonStatamicUser = EloquentUser::make();

        $this
            ->actingAs($nonStatamicUser)
            ->get('/cp')
            ->assertRedirect(cp_route('login'));
    }
}
