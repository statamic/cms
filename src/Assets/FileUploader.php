<?php

namespace Statamic\Assets;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Statamic\Facades\AssetContainer;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * @phpstan-consistent-constructor
 */
class FileUploader extends Uploader
{
    protected $container;

    public function __construct($container)
    {
        $this->container = $container ? AssetContainer::find($container) : null;
    }

    public static function container(?string $container = null)
    {
        return new static($container);
    }

    protected function uploadPath(UploadedFile $file)
    {
        do {
            $path = Str::random(16).'/'.now()->timestamp.'/'.$file->getClientOriginalName();
        } while ($this->disk()->exists($this->uploadPathPrefix().$path));

        return $path;
    }

    protected function uploadPathPrefix()
    {
        return config('statamic.system.file_uploads_path', 'statamic/file-uploads').'/';
    }

    protected function preset()
    {
        return optional($this->container)->sourcePreset();
    }

    protected function disk()
    {
        return Storage::disk(config('statamic.system.file_uploads_disk', 'local'));
    }
}
