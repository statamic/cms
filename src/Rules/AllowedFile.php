<?php

namespace Statamic\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

class AllowedFile implements ValidationRule
{
    private const EXTENSIONS = [
        '7z',
        'aac',
        'aiff',
        'asc',
        'asf',
        'avi',
        'avif',
        'bmp',
        'cap',
        'cin',
        'csv',
        'dfxp',
        'doc',
        'docx',
        'dotm',
        'dotx',
        'fla',
        'flac',
        'flv',
        'gif',
        'gz',
        'gzip',
        'h264',
        'heic',
        'heif',
        'hevc',
        'itt',
        'jp2',
        'jpeg',
        'jpg',
        'jpx',
        'js',
        'json',
        'lrc',
        'm2t',
        'm4a',
        'm4v',
        'mcc',
        'md',
        'mid',
        'mkv',
        'mov',
        'mp3',
        'mp4',
        'mpc',
        'mpeg',
        'mpg',
        'mpsub',
        'ods',
        'odt',
        'ogg',
        'ogv',
        'pdf',
        'png',
        'potx',
        'pps',
        'ppsm',
        'ppsx',
        'ppt',
        'pptm',
        'pptx',
        'ppz',
        'pxd',
        'qt',
        'ram',
        'rar',
        'rm',
        'rmi',
        'rmvb',
        'rt',
        'rtf',
        'sami',
        'sbv',
        'scc',
        'sdc',
        'sitd',
        'smi',
        'srt',
        'stl',
        'sub',
        'svg',
        'swf',
        'sxc',
        'sxw',
        'tar',
        'tds',
        'tgz',
        'tif',
        'tiff',
        'ttml',
        'txt',
        'vob',
        'vsd',
        'vtt',
        'wav',
        'webm',
        'webp',
        'wma',
        'wmv',
        'xls',
        'xlsx',
        'zip',
    ];

    public function __construct(public ?array $allowedExtensions = null)
    {
    }

    /** @internal */
    public static function defaultExtensions(): array
    {
        return array_merge(static::EXTENSIONS, config('statamic.assets.additional_uploadable_extensions', []));
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $this->isAllowedExtension($value)) {
            $fail('statamic::validation.uploaded')->translate();
        }
    }

    private function isAllowedExtension(mixed $file): bool
    {
        if (! $file instanceof UploadedFile) {
            return false;
        }

        $extensions = $this->allowedExtensions ?? static::defaultExtensions();

        return in_array(trim(strtolower($file->getClientOriginalExtension())), $extensions);
    }
}
