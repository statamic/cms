<?php

namespace Tests\Auth;

use Mockery;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Contracts\Auth\Passkey;
use Statamic\Facades\User;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class PasskeysDisabledTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('statamic.users.passkeys_enabled', false);
        $app['config']->set('statamic.webauthn.allow_password_login_with_passkey', false);
    }

    #[Test]
    public function cp_passkey_routes_are_not_registered()
    {
        $this->actingAs($this->userWithPasskey());

        $this->get('/cp/passkeys')->assertNotFound();
        $this->get('/cp/passkeys/create')->assertNotFound();
        $this->get('/cp/auth/passkeys/options')->assertNotFound();
        $this->get('/cp/elevated-session/passkey-options')->assertNotFound();
    }

    #[Test]
    public function frontend_passkey_routes_are_not_registered()
    {
        $this->actingAs($this->userWithPasskey());

        $this->get('/!/auth/passkeys/options')->assertNotFound();
        $this->get('/!/auth/passkeys/create')->assertNotFound();
        $this->get('/!/auth/elevated-session/passkey-options')->assertNotFound();
    }

    #[Test]
    public function the_login_page_does_not_offer_passkeys()
    {
        $this
            ->get(cp_route('login'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->where('passkeysEnabled', false)
                ->where('passkeyOptionsUrl', null)
                ->where('passkeyVerifyUrl', null));
    }

    #[Test]
    public function users_with_passkeys_can_log_in_with_their_password()
    {
        $user = $this->userWithPasskey();

        $this
            ->post(cp_route('login'), [
                'email' => $user->email(),
                'password' => 'secret',
            ])
            ->assertRedirect(cp_route('index'));

        $this->assertAuthenticatedAs($user);
    }

    #[Test]
    public function elevated_sessions_do_not_use_passkeys()
    {
        $user = $this->userWithPasskey();

        $this->assertEquals('password_confirmation', $user->getElevatedSessionMethod());

        $this
            ->actingAs($user)
            ->get(cp_route('confirm-password'))
            ->assertInertia(fn ($page) => $page
                ->where('allowPasskey', false)
                ->where('passkeyOptionsUrl', null));
    }

    private function userWithPasskey()
    {
        $passkey = Mockery::mock(Passkey::class);
        $passkey->shouldReceive('id')->andReturn('passkey-1');

        $user = tap(User::make()->makeSuper()->email('david@hasselhoff.com')->password('secret'))->save();

        return tap($user)->setPasskeys(collect([$passkey]));
    }
}
