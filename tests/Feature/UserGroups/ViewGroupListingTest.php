<?php

namespace Tests\Feature\UserGroups;

use PHPUnit\Framework\Attributes\Test;
use Statamic\Facades\User;
use Statamic\Facades\UserGroup;
use Tests\PreventSavingStacheItemsToDisk;
use Tests\TestCase;

class ViewGroupListingTest extends TestCase
{
    use PreventSavingStacheItemsToDisk;

    public function setUp(): void
    {
        parent::setUp();

        UserGroup::all()->each->delete();
    }

    #[Test]
    public function it_renders_the_page_without_the_groups()
    {
        UserGroup::make()->handle('editors')->title('Editors')->save();

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->get(cp_route('user-groups.index'))
            ->assertSuccessful()
            ->assertInertia(fn ($page) => $page
                ->component('user-groups/Index')
                ->where('hasGroups', true)
                ->where('listingUrl', cp_route('user-groups.index'))
                ->missing('groups')
            );
    }

    #[Test]
    public function it_tells_the_page_when_there_are_no_groups()
    {
        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->get(cp_route('user-groups.index'))
            ->assertInertia(fn ($page) => $page->where('hasGroups', false));
    }

    #[Test]
    public function it_paginates_groups_sorted_by_title()
    {
        collect(range(1, 12))->each(fn ($i) => UserGroup::make()->handle("group_{$i}")->title("Group {$i}")->save());

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->getJson(cp_route('user-groups.index', ['perPage' => 5, 'page' => 2]))
            ->assertSuccessful()
            ->assertJsonPath('meta.total', 12)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.from', 6)
            ->assertJsonPath('data.*.handle', ['group_6', 'group_7', 'group_8', 'group_9', 'group_10']);
    }

    #[Test]
    public function it_searches_groups_by_title_and_handle()
    {
        UserGroup::make()->handle('editors')->title('Editors')->save();
        UserGroup::make()->handle('writers')->title('Content Writers')->save();
        UserGroup::make()->handle('admins')->title('Administrators')->save();

        $user = tap(User::make()->makeSuper())->save();

        $this->actingAs($user)
            ->getJson(cp_route('user-groups.index', ['search' => 'content']))
            ->assertJsonPath('data.*.handle', ['writers']);

        $this->actingAs($user)
            ->getJson(cp_route('user-groups.index', ['search' => 'ADMINS']))
            ->assertJsonPath('data.*.handle', ['admins']);
    }

    #[Test]
    public function it_counts_the_users_in_each_group()
    {
        UserGroup::make()->handle('editors')->title('Editors')->save();
        UserGroup::make()->handle('writers')->title('Writers')->save();
        User::make()->email('one@example.com')->addToGroup('editors')->save();
        User::make()->email('two@example.com')->addToGroup('editors')->save();

        $this
            ->actingAs(tap(User::make()->makeSuper())->save())
            ->getJson(cp_route('user-groups.index'))
            ->assertJsonPath('data.0.handle', 'editors')
            ->assertJsonPath('data.0.users', 2)
            ->assertJsonPath('data.1.users', 0);
    }
}
