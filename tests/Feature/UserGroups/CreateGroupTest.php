<?php

namespace Tests\Feature\UserGroups;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\Role;
use Statamic\Facades\User;
use Statamic\Facades\UserGroup;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

#[Group('elevated-session')]
class CreateGroupTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    public function setUp(): void
    {
        parent::setUp();
        UserGroup::all()->each->delete();
        Role::all()->each->delete();
    }

    private function actingAsUserWithPermissions($permissions)
    {
        Role::make('user')->permissions(['access cp', ...$permissions])->save();

        return $this->actingAs(tap(User::make()->assignRole('user'))->save());
    }

    private function withActiveElevatedSession()
    {
        return $this->session(['statamic_elevated_session' => now()->timestamp]);
    }

    #[Test]
    public function it_shows_the_create_form()
    {
        $this
            ->actingAsUserWithPermissions(['edit user groups'])
            ->withActiveElevatedSession()
            ->get(cp_route('user-groups.create'))
            ->assertOk();
    }

    #[Test]
    public function it_redirects_to_confirm_password_without_active_elevated_session()
    {
        $this
            ->actingAsUserWithPermissions(['edit user groups'])
            ->get(cp_route('user-groups.create'))
            ->assertRedirect(cp_route('confirm-password'));
    }

    #[Test]
    public function it_denies_access_without_active_elevated_session_via_json()
    {
        $this
            ->actingAsUserWithPermissions(['edit user groups'])
            ->getJson(cp_route('user-groups.create'))
            ->assertForbidden();
    }
}
