<?php

namespace App\Contracts;

use App\Data\StoredMedia;
use Illuminate\Http\UploadedFile;

/**
 * Stores and removes uploaded images. Bound in AppServiceProvider to the
 * Cloudinary driver when credentials exist, otherwise to local storage.
 */
interface MediaStorage
{
    public function store(UploadedFile $file, string $folder): StoredMedia;

    /**
     * Permanently remove a stored file. $reference is the Cloudinary public ID
     * or the local disk path, depending on the driver that stored it.
     */
    public function delete(string $reference): void;

    public function disk(): string;
}
