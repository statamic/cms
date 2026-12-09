<?php

namespace Statamic\Http\View\Composers;

use Facades\Statamic\Fields\FieldtypeRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Statamic\Assets\CropAspectRatios;
use Statamic\CommandPalette\Category;
use Statamic\CP\Assets\CropProcessor;
use Statamic\CP\Color;
use Statamic\Facades\CommandPalette;
use Statamic\Facades\CP\Toast;
use Statamic\Facades\Icon;
use Statamic\Facades\Preference;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\Fieldtypes\Sets;
use Statamic\Icons\IconSet;
use Statamic\Statamic;
use Statamic\Support\Str;
use voku\helper\ASCII;

class JavascriptComposer
{
    const VIEWS = ['statamic::partials.scripts'];

    public function compose(View $view)
    {
        $variables = $this->commonVariables();

        if (Gate::allows('access cp')) {
            $variables = array_merge($variables, $this->protectedVariables());
        }

        Statamic::provideToScript($variables);
    }

    private function commonVariables()
    {
        return [
            'csrfToken' => csrf_token(),
            'cpUrl' => cp_route('index'),
            'cpRoot' => Str::start(config('statamic.cp.route'), '/'),
            'urlPath' => Str::after(request()->getRequestUri(), config('statamic.cp.route').'/'),
            'resourceUrl' => Statamic::cpAssetUrl(),
            'flash' => Statamic::flash(),
            'toasts' => Toast::toArray(),
            'translationLocale' => app('translator')->locale(),
            'translations' => $this->translations(),
            'locale' => Statamic::cpLocale(),
            'direction' => Statamic::cpDirection(),
            'asciiReplaceExtraSymbols' => $replaceSymbols = config('statamic.system.ascii_replace_extra_symbols'),
            'charmap' => ASCII::charsArray($replaceSymbols),
        ];
    }

    private function protectedVariables()
    {
        $user = User::current();

        return [
            'version' => Statamic::version(),
            'laravelVersion' => app()->version(),
            'locales' => config('statamic.system.locales'),
            'ajaxTimeout' => config('statamic.system.ajax_timeout'),
            'googleDocsViewer' => config('statamic.assets.google_docs_viewer'),
            'focalPointEditorEnabled' => config('statamic.assets.focal_point_editor'),
            'cropAspectRatios' => CropAspectRatios::all(),
            'cropQuality' => CropProcessor::defaultQuality(),
            'elevatedSessionsEnabled' => config('statamic.users.elevated_sessions_enabled'),
            'user' => $this->user($user),
            'defaultPreferences' => Preference::default()->all(),
            'paginationSize' => config('statamic.cp.pagination_size'),
            'paginationSizeOptions' => config('statamic.cp.pagination_size_options'),
            'selectAllLimit' => config('statamic.cp.select_all_limit'),
            'afterSave' => config('statamic.cp.after_save'),
            'multisiteEnabled' => Site::multiEnabled(),
            'sites' => $this->sites(),
            'selectedSite' => Site::selected()->handle(),
            'supportUrl' => config('statamic.cp.support_url'),
            'preloadableFieldtypes' => FieldtypeRepository::preloadable()->keys(),
            'livePreview' => config('statamic.live_preview'),
            'permissions' => $this->permissions($user),
            'customSvgIcons' => $this->icons(),
            'commandPaletteCategories' => Category::order(),
            'commandPalettePreloadedItems' => CommandPalette::getPreloadedItems(),
            'setPreviewImages' => Sets::previewImageConfig(),
            'linkToDocs' => config('statamic.cp.link_to_docs'),
            'defaultTheme' => $this->defaultTheme(),
            'displayTimezone' => Statamic::displayTimezone(),
        ];
    }

    protected function sites()
    {
        return Site::authorized()->map(function ($site) {
            return [
                'name' => $site->name(),
                'handle' => $site->handle(),
                'lang' => $site->lang(),
                'direction' => $site->direction(),
                'group' => $site->group(),
                'group_handle' => $site->groupHandle(),
            ];
        })->values();
    }

    protected function permissions($user)
    {
        $permissions = $user ? $user->permissions() : [];

        return base64_encode(json_encode($permissions));
    }

    protected function user($user)
    {
        if (! $user) {
            return [];
        }

        return $user->toAugmentedCollection()->merge([
            'avatar' => $user->avatar(),
            'preferences' => Preference::all(),
            'permissions' => $user->permissions()->all(),
            'color_mode' => $user->preferredColorMode(),
            'is_impersonating' => session()->has('statamic_impersonated_by'),
        ])->toArray();
    }

    protected function translations(): array
    {
        $translations = app('translator')->toJson();

        if (app('translator')->locale() === 'en') {
            return $translations;
        }

        $fallbackTranslations = tap(app('translator'))->setLocale(app('translator')->getFallback())->toJson();

        return array_merge($fallbackTranslations, $translations);
    }

    private function icons()
    {
        return Icon::sets()->mapWithKeys(fn (IconSet $set) => [
            $set->name() => $set->contents(),
        ]);
    }

    private function defaultTheme()
    {
        return [
            'light' => Color::defaults(),
            'dark' => collect(Color::defaults(dark: true))
                ->keyBy(fn ($value, $key) => str($key)->after('dark-'))
                ->all(),
        ];
    }
}
