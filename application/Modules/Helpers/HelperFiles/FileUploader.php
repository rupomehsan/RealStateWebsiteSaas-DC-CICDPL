<?php

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Facades\Image;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| uploader
|--------------------------------------------------------------------------
*/

if (!function_exists('uploader')) {
    function uploader($source, $path, $width = null, $height = null, $file_name = null)
    {
        $mime_type   = $source->getMimeType();
        $ext         = \App\Support\SafeUpload::extension($source);   // from the content: the name may lie
        if (!$ext) {
            throw new \RuntimeException(__('This kind of file is not allowed. Use a JPG, PNG, WebP, GIF, AVIF or PDF file.'));
        }
        $storagePath = tenant_upload_path($path ?: 'uploads');
        $dir         = public_path($storagePath);

        if (!file_exists($dir)) {
            mkdir($dir, 0775, true);
        }

        if (!$file_name) {
            $file_name = Str::slug(Carbon::now()->toDateTimeString()) . '-' . strtolower(Str::random(10)) . '.' . $ext;
        } else {
            $file_name = Str::slug($file_name) . '.' . $ext;
        }

        $full_name = $storagePath . '/' . $file_name;

        // Use Intervention Image for JPEG/PNG only when a resize is requested
        $interventionTypes = ['image/png', 'image/jpeg', 'image/jpg'];
        if (in_array($mime_type, $interventionTypes) && ($width || $height)) {
            $image = Image::make($source);
            $image->fit($width, $height, function ($constraint) {
                $constraint->aspectRatio();
            });
            $image->save(public_path($full_name));
        } else {
            // WebP, GIF, SVG, PDF, and everything else:
            // move directly into public/ so the file is web-accessible.
            $source->move($dir, $file_name);
        }

        return $full_name;
    }
}
