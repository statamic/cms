<?php

namespace Statamic\Auth;

use Statamic\Facades\Addon;
use Statamic\Facades\AssetContainer;
use Statamic\Facades\Collection;
use Statamic\Facades\Form;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Nav;
use Statamic\Facades\Permission;
use Statamic\Facades\Site;
use Statamic\Facades\Taxonomy;
use Statamic\Facades\Utility;

use function Statamic\trans as __;

class CorePermissions
{
    public function boot()
    {
        $this->group('cp', function () {
            $this->register('access cp');
            $this->register('configure sites');
            $this->register('configure fields');
            $this->register('manage preferences');
            // Prototype: whether a role can use AI at all (the AI chat and field suggestions). It's here rather than per content type because the AI acts as the user, so their other permissions already decide what it can see and do. This only decides whether their content may be sent to the AI provider.
            $this->register('use ai');
        });

        $this->group('sites', function () {
            $this->registerSites();
        });

        $this->group('collections', function () {
            $this->registerCollections();
        });

        $this->group('navigation', function () {
            $this->registerNavigation();
        });

        $this->group('globals', function () {
            $this->registerGlobals();
        });

        $this->group('taxonomies', function () {
            $this->registerTaxonomies();
        });

        $this->group('assets', function () {
            $this->registerAssets();
        });

        $this->group('users', function () {
            $this->registerUsers();
        });

        $this->group('updates', function () {
            $this->registerUpdates();
        });

        $this->group('forms', function () {
            $this->registerForms();
        });

        $this->group('addons', function () {
            $this->registerAddons();
        });

        $this->group('utilities', function () {
            $this->registerUtilities();
        });

        $this->register('resolve duplicate ids');
        $this->register('view graphql');
    }

    protected function registerSites()
    {
        if (! Site::multiEnabled()) {
            return;
        }

        $this->register('access {site} site', function ($permission) {
            $permission->replacements('site', function () {
                return Site::all()->map(function ($site) {
                    return ['value' => $site->handle(), 'label' => __($site->name()).' ('.$site->handle().')', 'handle' => $site->handle()];
                });
            });
        });
    }

    protected function registerCollections()
    {
        $this->register('configure collections');

        $this->register('view {collection} entries', function ($permission) {
            $this->permission($permission)->hiddenBy('configure collections')->children([
                $this->permission('edit {collection} entries')->children([
                    $this->permission('create {collection} entries'),
                    $this->permission('delete {collection} entries'),
                    $this->permission('publish {collection} entries'),
                    $this->permission('reorder {collection} entries'),
                    $this->permission('edit other authors {collection} entries')->children([
                        $this->permission('publish other authors {collection} entries'),
                        $this->permission('delete other authors {collection} entries'),
                    ]),
                ]),
            ])->replacements('collection', function () {
                return Collection::all()->map(function ($collection) {
                    return ['value' => $collection->handle(), 'label' => __($collection->title())];
                });
            });
        });
    }

    protected function registerNavigation()
    {
        $this->register('configure navs');

        $this->register('view {nav} nav', function ($permission) {
            $this->permission($permission)->hiddenBy('configure navs')->children([
                $this->permission('edit {nav} nav'),
            ])->replacements('nav', function () {
                return Nav::all()->map(function ($nav) {
                    return ['value' => $nav->handle(), 'label' => __($nav->title())];
                });
            });
        });
    }

    protected function registerGlobals()
    {
        $this->register('configure globals');

        $this->register('edit {global} globals', function ($permission) {
            $permission->hiddenBy('configure globals')->replacements('global', function () {
                return GlobalSet::all()->map(function ($global) {
                    return ['value' => $global->handle(), 'label' => __($global->title())];
                });
            });
        });
    }

    protected function registerTaxonomies()
    {
        $this->register('configure taxonomies');

        $this->register('view {taxonomy} terms', function ($permission) {
            $this->permission($permission)->hiddenBy('configure taxonomies')->children([
                $this->permission('edit {taxonomy} terms')->children([
                    $this->permission('create {taxonomy} terms'),
                    $this->permission('delete {taxonomy} terms'),
                ]),
            ])->replacements('taxonomy', function () {
                return Taxonomy::all()->map(function ($taxonomy) {
                    return ['value' => $taxonomy->handle(), 'label' => __($taxonomy->title())];
                });
            });
        });
    }

    protected function registerAssets()
    {
        $this->register('configure asset containers');

        $this->register('view {container} assets', function ($permission) {
            $this->permission($permission)->hiddenBy('configure asset containers')->children([
                $this->permission('upload {container} assets'),
                $this->permission('edit {container} folders'),
                $this->permission('edit {container} assets')->children([
                    $this->permission('move {container} assets'),
                    $this->permission('rename {container} assets'),
                    $this->permission('delete {container} assets'),
                ]),
            ])->replacements('container', function () {
                return AssetContainer::all()->map(function ($container) {
                    return ['value' => $container->handle(), 'label' => __($container->title())];
                });
            });
        });
    }

    protected function registerUpdates()
    {
        $this->register('view updates');
    }

    protected function registerUsers()
    {
        $this->register('view users', function ($permission) {
            $this->permission($permission)->children([
                $this->permission('edit users')->children([
                    $this->permission('create users'),
                    $this->permission('delete users'),
                    $this->permission('change passwords'),
                    $this->permission('assign user groups'),
                    $this->permission('assign roles'),
                ]),
            ]);
        });

        $this->register('edit user groups');
        $this->register('edit roles');
        $this->register('impersonate users');
    }

    protected function registerForms()
    {
        $this->register('configure forms');

        $this->register('edit forms', function ($permission) {
            $this->permission($permission)->hiddenBy('configure forms')->children([
                $this->permission('create forms'),
                $this->permission('delete forms'),
            ]);
        });

        $this->register('view form submissions', function ($permission) {
            $this->permission($permission)->hiddenBy('configure forms')->children([
                $this->permission('delete form submissions'),
                $this->permission('manage form spam'),
            ]);
        });

        $this->register('edit {form} form', function ($permission) {
            $this->permission($permission)->hiddenBy(['configure forms', 'edit forms'])->replacements('form', function () {
                return Form::all()->map(function ($form) {
                    return ['value' => $form->handle(), 'label' => __($form->title())];
                });
            });
        });

        $this->register('view {form} form submissions', function ($permission) {
            $this->permission($permission)->hiddenBy(['configure forms', 'view form submissions'])->children([
                $this->permission('delete {form} form submissions'),
                $this->permission('manage {form} form spam'),
            ])->replacements('form', function () {
                return Form::all()->map(function ($form) {
                    return ['value' => $form->handle(), 'label' => __($form->title())];
                });
            });
        });
    }

    protected function registerAddons()
    {
        $this->register('configure addons');

        Addon::all()
            ->filter->hasSettingsBlueprint()
            ->each(function ($addon) {
                Permission::register("edit {$addon->package()} settings", function ($permission) use ($addon) {
                    return $permission
                        ->label(__('statamic::permissions.edit_addon_settings', ['addon' => __($addon->name())]));
                });
            });
    }

    protected function registerUtilities()
    {
        Utility::boot()->all()->each(function ($utility) {
            Permission::register("access {$utility->handle()} utility", function ($perm) use ($utility) {
                return $perm
                    ->label(__('statamic::permissions.access_utility', ['title' => $utility->title()]))
                    ->description(__('statamic::permissions.access_utility_desc', ['title' => $utility->title()]));
            });
        });
    }

    protected function register($permission, $callback = null)
    {
        $permission = $this->permission($permission);

        return Permission::register($permission, $callback);
    }

    protected function permission($permission)
    {
        if (is_string($permission)) {
            $permission = Permission::make($permission);
        }

        $label = __('statamic::permissions.'.str_replace(' ', '_', $permission->value()));
        $description = __($descKey = 'statamic::permissions.'.str_replace(' ', '_', $permission->value().'_desc'));
        $description = $description === $descKey ? null : $description;

        return $permission->label($label)->description($description);
    }

    protected function group($name, $callback)
    {
        Permission::group($name, __('statamic::permissions.group_'.$name), $callback);
    }
}
