<?php

namespace Statamic\Sites;

use Statamic\Contracts\Data\Augmentable;
use Statamic\Contracts\Query\QueryableValue;
use Statamic\Data\HasAugmentedData;
use Statamic\Facades\Parse;
use Statamic\Facades\URL;
use Statamic\Support\Arr;
use Statamic\Support\Str;
use Statamic\Support\TextDirection;
use Statamic\View\Antlers\Language\Runtime\GlobalRuntimeState;
use Statamic\View\Antlers\Language\Runtime\RuntimeParser;
use Statamic\View\Antlers\Language\Utilities\StringUtilities;
use Statamic\View\Cascade;

class Site implements Augmentable, QueryableValue
{
    use HasAugmentedData;

    protected $handle;
    protected $config;
    protected $rawConfig;
    protected $isDefault;

    public function __construct($handle, $config, $isDefault = false)
    {
        $this->handle = $handle;
        $this->config = $this->resolveAntlers($config);
        $this->rawConfig = $config;
        $this->isDefault = $isDefault;
    }

    public function handle()
    {
        return $this->handle;
    }

    public function name()
    {
        return $this->config['name'] ?? $this->handle();
    }

    public function locale()
    {
        return $this->config['locale'];
    }

    public function shortLocale()
    {
        return explode('-', str_replace('_', '-', $this->locale()))[0];
    }

    public function lang()
    {
        return $this->config['lang'] ?? $this->shortLocale();
    }

    public function group(): ?string
    {
        $group = $this->config['group'] ?? null;

        return is_string($group) && $group !== '' ? $group : null;
    }

    public function groupHandle(): ?string
    {
        $handle = $this->config['group_handle'] ?? null;

        return is_string($handle) && $handle !== '' ? $handle : null;
    }

    public function url()
    {
        return URL::tidy($this->config['url'], true);
    }

    public function direction()
    {
        return TextDirection::of($this->lang());
    }

    public function attributes()
    {
        return $this->config['attributes'] ?? [];
    }

    public function attribute($key, $default = null)
    {
        return Arr::get($this->attributes(), $key, $default);
    }

    public function absoluteUrl()
    {
        return URL::makeAbsolute($this->url());
    }

    public function relativePath($url)
    {
        $absoluteUrl = Str::removeRight($this->absoluteUrl(), '/');

        return URL::makeRelative(Str::removeLeft($url, $absoluteUrl));
    }

    public function isDefault()
    {
        return $this->isDefault;
    }

    public function set($key, $value)
    {
        $this->config[$key] = $this->resolveAntlersValue($value);
        $this->rawConfig[$key] = $value;

        if ($key === 'url') {
            $this->absoluteUrlCache = null;
        }

        return $this;
    }

    public function resolveAntlers($config)
    {
        return collect($config)
            ->map(fn ($value) => $this->resolveAntlersValue($value))
            ->all();
    }

    protected function resolveAntlersValue($value)
    {
        if (is_array($value)) {
            return collect($value)
                ->map(fn ($element) => $this->resolveAntlersValue($element))
                ->all();
        }

        if (! is_string($value) || ! Str::contains($value, ['{', '@'])) {
            return is_string($value) ? StringUtilities::sanitizePhp($value) : $value;
        }

        $value = Parse::config($value);

        // A value that was only config, as a site's name and URL usually are, has nothing left for Antlers.
        if (! Str::contains($value, ['{', '@', '<'])) {
            return StringUtilities::sanitizePhp($value);
        }

        $isEvaluatingUserData = GlobalRuntimeState::$isEvaluatingUserData;
        GlobalRuntimeState::$isEvaluatingUserData = true;

        try {
            return (string) app(RuntimeParser::class)->parse($value, ['config' => Cascade::config()]);
        } finally {
            GlobalRuntimeState::$isEvaluatingUserData = $isEvaluatingUserData;
        }
    }

    private function removePath($url)
    {
        $parsed = parse_url($url);

        return $parsed['scheme'].'://'.$parsed['host'];
    }

    public function augmentedArrayData()
    {
        return [
            'handle' => $this->handle(),
            'name' => $this->name(),
            'lang' => $this->lang(),
            'locale' => $this->locale(),
            'short_locale' => $this->shortLocale(),
            'url' => $this->url(),
            'permalink' => $this->absoluteUrl(),
            'direction' => $this->direction(),
            'group' => $this->group(),
            'group_handle' => $this->groupHandle(),
            'attributes' => $this->attributes(),
        ];
    }

    public function rawConfig()
    {
        return $this->rawConfig;
    }

    public function toQueryableValue()
    {
        return $this->handle();
    }

    public function __toString()
    {
        return $this->handle();
    }
}
