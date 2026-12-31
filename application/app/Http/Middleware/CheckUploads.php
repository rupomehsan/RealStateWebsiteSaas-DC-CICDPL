<?php

namespace App\Http\Middleware;

use App\Support\SafeUpload;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

/** Every uploaded file is looked at before any form gets it; uploader() checks again when it saves one. */
class CheckUploads
{
    public function handle(Request $request, Closure $next): mixed
    {
        foreach (Arr::dot($request->allFiles()) as $field => $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }
            if (!$file->isValid()) {
                $this->refuse($field, __('The file is too big or did not arrive. Use a file of up to 10 MB.'));
            }
            if (!SafeUpload::extension($file) && !SafeUpload::isSheet($file)) {
                $this->refuse($field, __('This kind of file is not allowed. Use a JPG, PNG, WebP, GIF, AVIF or PDF file.'));
            }
        }

        return $next($request);
    }

    private function refuse(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
