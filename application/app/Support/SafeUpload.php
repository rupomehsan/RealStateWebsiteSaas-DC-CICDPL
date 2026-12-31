<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * What may be uploaded, judged by what is IN the file: the name and the type the browser sends can be anything.
 * Public folders only ever get these, under an extension that belongs to the content. No SVG: it can carry scripts.
 */
class SafeUpload
{
    public const PUBLIC_TYPES = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/avif' => 'avif',
        'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico', 'application/pdf' => 'pdf',
    ];

    /** The extension to save under, or null for a file that may not be saved. */
    public static function extension(UploadedFile $file): ?string
    {
        return self::PUBLIC_TYPES[(string) $file->getMimeType()] ?? null;
    }

    /** A list to import (read once, never saved). */
    public static function isSheet(UploadedFile $file): bool
    {
        return in_array(strtolower($file->getClientOriginalExtension()), ['csv', 'txt'], true)
            && (str_starts_with((string) $file->getMimeType(), 'text/') || $file->getMimeType() === 'application/csv' || $file->getSize() === 0);
    }
}
