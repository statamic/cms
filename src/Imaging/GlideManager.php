<?php

namespace Statamic\Imaging;

use Closure;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use League\Glide\ServerFactory;
use Statamic\Events\GlideAssetCacheCleared;
use Statamic\Facades\Config;
use Statamic\Facades\Image;
use Statamic\Facades\Path;
use Statamic\Facades\URL;
use Statamic\Imaging\ResponseFactory as LaravelResponseFactory;
use Statamic\Support\Str;

class GlideManager
{
    private Closure $customHashCallable;

    /**
     * Create glide server.
     *
     * @param  array  $config  Config overrides
     * @return \League\Glide\Server
     */
    public function server(array $config = [])
    {
        $server = ServerFactory::create(array_merge([
            'source' => base_path(), // this gets overridden on the fly by the image generator
            'cache' => $this->cacheDisk()->getDriver(),
            'response' => new LaravelResponseFactory(app('request')),
            'driver' => Config::get('statamic.assets.image_manipulation.driver'),
            'cache_with_file_extensions' => true,
            'presets' => Image::manipulationPresets(),
            'watermarks' => public_path(),
        ], $config));

        $server->setCachePathCallable($this->getCachePathCallable());

        return $server;
    }

    public function cacheDisk()
    {
        return $this->wantsCustomFilesystem()
            ? $this->customCacheFilesystem()
            : $this->localCacheFilesystem();
    }

    private function wantsCustomFilesystem()
    {
        $cache = Config::get('statamic.assets.image_manipulation.cache');

        return is_string($cache) && $cache !== 'hybrid';
    }

    private function localCacheFilesystem()
    {
        if (! $root = $this->cachePath()) {
            throw new \Exception('Image manipulation cache path is not defined.');
        }

        return Storage::build([
            'driver' => 'local',
            'root' => $root,
            'visibility' => 'public',
            'permissions' => [
                'file' => ['public' => Config::get('statamic.assets.image_manipulation.permissions.file', 0644)],
                'dir' => ['public' => Config::get('statamic.assets.image_manipulation.permissions.directory', 0755)],
            ],
        ]);
    }

    private function customCacheFilesystem()
    {
        return Storage::disk(Config::get('statamic.assets.image_manipulation.cache'));
    }

    /**
     * Get glide cache path.
     *
     * @return string
     */
    private function cachePath()
    {
        return ($this->shouldServeDirectly() || $this->isUsingHybridCaching())
            ? Config::get('statamic.assets.image_manipulation.cache_path')
            : storage_path('statamic/glide');
    }

    public function shouldServeDirectly()
    {
        $cache = Config::get('statamic.assets.image_manipulation.cache');

        return $cache === true || $this->wantsCustomFilesystem();
    }

    public function shouldServeByHttp()
    {
        return ! $this->shouldServeDirectly() && ! $this->isUsingHybridCaching();
    }

    public function isUsingHybridCaching()
    {
        return Config::get('statamic.assets.image_manipulation.cache') === 'hybrid';
    }

    public function route()
    {
        return Config::get('statamic.assets.image_manipulation.route');
    }

    public function cachePathIsServedByRoute()
    {
        $publicPath = Path::tidy(public_path());
        $cachePath = Path::tidy(Config::get('statamic.assets.image_manipulation.cache_path'));

        if (! Str::startsWith($cachePath, $publicPath)) {
            return false;
        }

        $servedPath = trim(Str::after($cachePath, $publicPath), '/');

        return $servedPath === trim(URL::makeRelative($this->route()), '/');
    }

    public function url()
    {
        $url = $this->wantsCustomFilesystem()
            ? self::cacheDisk()->url('/')
            : self::route();

        return URL::tidy($url, withTrailingSlash: false, external: true);
    }

    public function cacheStore()
    {
        if (! config()->has('cache.stores.glide')) {
            config(['cache.stores.glide' => [
                'driver' => 'file',
                'path' => storage_path('framework/cache/glide'),
            ]]);
        }

        return Cache::store('glide');
    }

    public function clearAsset($asset, bool $preserveHybridMappings = false)
    {
        $pathPrefix = ImageGenerator::assetCachePathPrefix($asset);
        $manifestKey = ImageGenerator::assetCacheManifestKey($asset);

        // Delete generated glide cache for asset.
        // Make sure to use the default cache path when clearing the cache
        tap($this->server(), function ($server) use ($pathPrefix, $asset) {
            $customCallable = $server->getCachePathCallable();
            $server->setCachePathCallable(null);
            $server->deleteCache($pathPrefix.'/'.$asset->path());

            if ($asset->isVideo()) {
                $server->deleteCache('paths/'.ThumbnailExtractor::getFileName($asset));
            }

            $server->setCachePathCallable($customCallable);
        });

        if ($asset->isVideo()) {
            ThumbnailExtractor::clearThumbnail($asset);
        }

        $remainingKeys = collect($this->cacheStore()->get($manifestKey, []))
            ->filter(function ($key) use ($preserveHybridMappings) {
                if ($preserveHybridMappings && Str::startsWith($key, 'hybrid::')) {
                    return true;
                }

                $this->cacheStore()->forget($key);

                return false;
            })->values()->all();

        if ($remainingKeys) {
            $this->cacheStore()->forever($manifestKey, $remainingKeys);
        } else {
            $this->cacheStore()->forget($manifestKey);
        }

        GlideAssetCacheCleared::dispatch($asset);
    }

    public function normalizeParameters($params)
    {
        $legend = [
            'background' => 'bg',
            'brightness' => 'bri',
            'contrast' => 'con',
            'filter' => 'filt',
            'format' => 'fm',
            'gamma' => 'gam',
            'height' => 'h',
            'orientation' => 'or',
            'pixelate' => 'pixel',
            'quality' => 'q',
            'sharpen' => 'sharp',
            'width' => 'w',
            'watermark' => 'mark',
        ];

        $params = collect($params)->mapWithKeys(function ($value, $param) use ($legend) {
            return [$legend[$param] ?? $param => $value];
        })->all();

        if (isset($params['fm']) && strtolower($params['fm']) === 'jpeg') {
            $params['fm'] = 'jpg';
        }

        return $params;
    }

    private function getCachePathCallable()
    {
        $hashCallable = $this->getHashCallable();

        return function ($path, $params) use ($hashCallable) {
            $qs = Str::contains($path, '?') ? Str::after($path, '?') : null;
            $path = Str::before($path, '?');

            if ($qs) {
                $path = Str::replaceLast('.', '-'.md5($qs).'.', $path);
            }

            $sourcePath = $this->getSourcePath($path);

            if ($this->sourcePathPrefix) {
                $sourcePath = substr($sourcePath, strlen($this->sourcePathPrefix) + 1);
            }

            $params = $this->getAllParams($params);
            unset($params['s'], $params['p']);
            ksort($params);

            $ext = $params['fm'] ?? pathinfo($path, PATHINFO_EXTENSION);
            $ext = $ext === 'pjpg' ? 'jpg' : $ext;
            $ext = $ext ? ".$ext" : '';

            return vsprintf('%s/%s/%s/%s%s', [
                $this->cachePathPrefix,
                $sourcePath,
                $hashCallable($sourcePath, $params),
                pathinfo($path, PATHINFO_FILENAME),
                $ext,
            ]);
        };
    }

    private function getHashCallable()
    {
        return $this->customHashCallable ?? function (string $source, array $params) {
            return md5($source.'?'.http_build_query($params));
        };
    }

    public function generateHashUsing(Closure $callback)
    {
        $this->customHashCallable = $callback;
    }
}
