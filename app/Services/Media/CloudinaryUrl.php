<?php

namespace App\Services\Media;

/**
 * Builds Cloudinary delivery URLs with on-the-fly transformations.
 */
class CloudinaryUrl
{
    /**
     * Width-limited, automatically optimised image (format and quality chosen per browser).
     */
    public static function forImage(string $publicId, int $width, ?string $format = null): string
    {
        $cloudName = config('services.cloudinary.cloud_name');
        $transformation = "c_limit,w_{$width},f_auto,q_auto";
        $path = implode('/', array_map('rawurlencode', explode('/', $publicId)));

        return "https://res.cloudinary.com/{$cloudName}/image/upload/{$transformation}/{$path}";
    }
}
