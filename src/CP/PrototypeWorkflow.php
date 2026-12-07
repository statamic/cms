<?php

namespace Statamic\CP;

use Illuminate\Support\Facades\Cache;
use Statamic\Facades\Role;
use Statamic\Facades\User;

/**
 * Prototype: a collection's editorial workflow settings. Kept in the cache, like the AI branch's settings, so nothing's
 * written to the collection's YAML. Needs revisions, as suggestions wait in the working copy.
 */
class PrototypeWorkflow
{
    protected static function key($collection)
    {
        return "prototype.workflow.{$collection}";
    }

    public static function get($collection): array
    {
        return Cache::get(static::key($collection), []) + ['enabled' => false, 'roles' => [], 'users' => []];
    }

    public static function set($collection, array $values): void
    {
        Cache::forever(static::key($collection), [
            'enabled' => (bool) ($values['workflow'] ?? false),
            'roles' => $values['workflow_reviewer_roles'] ?? [],
            'users' => $values['workflow_reviewers'] ?? [],
        ]);
    }

    // What the entry screen needs: whether it's on, and who reviews (roles first, then named people)
    public static function forEntry($entry): array
    {
        $settings = static::get($entry->collectionHandle());

        $roles = collect($settings['roles'])
            ->map(fn ($handle) => Role::find($handle))
            ->filter()
            ->map(fn ($role) => [
                'type' => 'role',
                'name' => $role->title(),
                // Who has the role, for showing their faces beside it
                'members' => User::all()->filter(fn ($user) => $user->hasRole($role))
                    ->map(fn ($user) => ['name' => $user->name(), 'avatar' => $user->avatar()])->values()->all(),
            ]);

        $users = collect($settings['users'])
            ->map(fn ($id) => User::find($id))
            ->filter()
            ->map(fn ($user) => ['type' => 'user', 'name' => $user->name(), 'avatar' => $user->avatar()]);

        return [
            'enabled' => $settings['enabled'] && $entry->revisionsEnabled(),
            'reviewers' => $roles->merge($users)->values()->all(),
        ];
    }
}
