<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * Turns a stored image path into a URL. Seeded images live in public/images
 * (absolute paths), admin uploads live on the public disk (relative paths).
 */
class Media
{
    public static function url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, '/') || str_starts_with($path, 'http')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * @param  list<string>|null  $paths
     * @return list<string>
     */
    public static function urls(?array $paths): array
    {
        return array_values(array_filter(array_map(self::url(...), $paths ?? [])));
    }
}
