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
class DeleteGroupTest extends TestCase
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
    public function it_deletes_a_group()
    {
        UserGroup::make()->handle('test')->title('Test')->save();

        $this
            ->actingAsUserWithPermissions(['edit user groups'])
            ->withActiveElevatedSession()
            ->deleteJson(cp_route('user-groups.destroy', 'test'))
            ->assertNoContent();

        $this->assertNull(UserGroup::find('test'));
    }

    #[Test]
    public function it_denies_access_without_active_elevated_session()
    {
        UserGroup::make()->handle('test')->title('Test')->save();

        $this
            ->actingAsUserWithPermissions(['edit user groups'])
            ->deleteJson(cp_route('user-groups.destroy', 'test'))
            ->assertForbidden();

        $this->assertNotNull(UserGroup::find('test'));
    }
}
