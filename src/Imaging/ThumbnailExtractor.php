<?php

namespace Statamic\Imaging;

use Statamic\Console\Processes\Ffmpeg;
use Statamic\Contracts\Assets\Asset;
use Statamic\Facades\Path;

class ThumbnailExtractor
{
    public function __construct(private Ffmpeg $ffmpeg)
    {
    }

    public static function enabled()
    {
        return config(
            'statamic.assets.video_thumbnails',
            true
        );
    }

    public static function available()
    {
        return static::enabled() && app(Ffmpeg::class)->available();
    }

    public static function cachePath()
    {
        return config(
            'statamic.assets.ffmpeg.cache_path',
            storage_path('statamic/glide/ffmpeg')
        );
    }

    public static function getFileName(Asset $asset)
    {
        return 'thumb_'.md5($asset->id()).'.jpg';
    }

    public static function getCachePath(Asset $asset)
    {
        $cacheDirectory = static::cachePath();
        $finalPath = Path::tidy($cacheDirectory.'/'.static::getFileName($asset));

        if (! file_exists($cacheDirectory)) {
            mkdir($cacheDirectory, 0755, true);
        }

        return $finalPath;
    }

    public static function clearThumbnail(Asset $asset)
    {
        $path = Path::tidy(static::cachePath().'/'.static::getFileName($asset));

        if (file_exists($path)) {
            unlink($path);
        }
    }

    public static function canGenerateThumbnail(Asset $asset)
    {
        $resolvedPath = $asset->resolvedPath();

        if (file_exists($resolvedPath)) {
            return true;
        }

        return $asset->container()->accessible();
    }

    public function generateThumbnail(Asset $asset)
    {
        if (! static::canGenerateThumbnail($asset)) {
            return '';
        }

        $cachePath = static::getCachePath($asset);

        if (file_exists($cachePath)) {
            return $cachePath;
        }

        $ffmpegInput = match (true) {
            file_exists($asset->resolvedPath()) => $asset->resolvedPath(),
            $asset->container()->accessible() => $asset->absoluteUrl(),
            default => null,
        };

        return $this->ffmpeg->extractThumbnail(
            $ffmpegInput,
            static::getCachePath($asset)
        );
    }
}
