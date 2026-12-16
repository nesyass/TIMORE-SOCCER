<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

final class PublicImage
{
    // Call only after checking that the record is still public.
    public static function serve(string $path): Response
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        // Uploads have unique paths. Also account for files replaced in place.
        $version = hash('sha256', $path.'|'.$disk->lastModified($path).'|'.$disk->size($path));
        $headers = [
            'ETag' => '"'.$version.'"',
            'Cache-Control' => 'public, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ];
        $check = response('', 200, $headers);
        if ($check->isNotModified(request())) {
            return $check;
        }

        return $disk->response($path, headers: $headers);
    }
}
