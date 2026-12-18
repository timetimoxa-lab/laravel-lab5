<?php

namespace App\Support\Api;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/** Постер приводится к 400×600 и сохраняется в storage/app/public/posters (как в веб-версии) */
class PosterStorage
{
    public static function store(UploadedFile $file): string
    {
        $image = (new ImageManager(new Driver()))
            ->read($file->getRealPath())
            ->cover(400, 600);

        $path = 'posters/' . Str::uuid() . '.jpg';
        Storage::disk('public')->put($path, (string) $image->toJpeg(85));

        return $path;
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
