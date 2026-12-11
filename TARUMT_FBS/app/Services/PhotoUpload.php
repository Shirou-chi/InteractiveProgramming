<?php

/** Author: Ching Yong Le (M2 Facility & Schedule) */

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PhotoUpload
{
    public const MAX_KILOBYTES = 2048;

    public static function rules(): array
    {
        return [
            'bail',
            'nullable',
            'file',
            'image',
            'mimes:jpg,jpeg,png,webp',
            'max:2048',
            function ($attribute, $value, $fail) {
                if (! PhotoUpload::isRealImage($value)) {
                    $fail('The photo must be a real JPG, PNG or WebP image.');
                }
            },
        ];
    }

    public static function isRealImage(UploadedFile $file): bool
    {
        return @getimagesize($file->getRealPath()) !== false;
    }

    public static function store(UploadedFile $file, string $folder, ?string $oldPath = null): string
    {
        $path = $file->storeAs($folder, $file->hashName(), 'local');

        self::delete($oldPath, $folder);

        return $path;
    }

    public static function delete(?string $path, string $folder): void
    {
        if ($path !== null && Str::startsWith($path, $folder . '/')) {
            Storage::disk('local')->delete($path);
        }
    }
}
