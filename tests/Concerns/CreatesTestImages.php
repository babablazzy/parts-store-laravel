<?php

namespace Tests\Concerns;

use Illuminate\Http\UploadedFile;

/**
 * Builds real PNG uploads without the GD extension, so image validation
 * (mime type and dimensions) runs exactly as it does in production.
 */
trait CreatesTestImages
{
    protected function pngUpload(string $name = 'part.png', int $width = 300, int $height = 300): UploadedFile
    {
        $row = "\x00".str_repeat("\x22\x55\xcc", $width);
        $chunk = fn (string $type, string $data): string => pack('N', strlen($data)).$type.$data.pack('N', crc32($type.$data));

        $png = "\x89PNG\r\n\x1a\n"
            .$chunk('IHDR', pack('NNCCCCC', $width, $height, 8, 2, 0, 0, 0))
            .$chunk('IDAT', gzcompress(str_repeat($row, $height)))
            .$chunk('IEND', '');

        return UploadedFile::fake()->createWithContent($name, $png);
    }
}
