<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ImageMetadata;
use Tests\TestCase;

final class ImageMetadataTest extends TestCase
{
    private static function segment(int $marker, string $data): string
    {
        return "\xFF" . chr($marker) . pack('n', strlen($data) + 2) . $data;
    }

    private static function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
    }

    private static function webpChunk(string $type, string $data): string
    {
        return $type . pack('V', strlen($data)) . $data . (strlen($data) % 2 === 1 ? "\0" : '');
    }

    private static function webp(string $chunks): string
    {
        return 'RIFF' . pack('V', strlen($chunks) + 4) . 'WEBP' . $chunks;
    }

    public function testJpegLosesExifAndDataAfterEnd(): void
    {
        $head = "\xFF\xD8" . self::segment(0xE0, "JFIF\0");
        $color = self::segment(0xE2, "ICC_PROFILE\0kolor");
        $image = self::segment(0xDB, 'tablica') . self::segment(0xDA, 'x') . "dane\xFF\x00obrazu\xFF\xD9";
        $source = $head . self::segment(0xE1, "Exif\0\0GPS 50.06") . $color . self::segment(0xFE, 'komentarz') . $image . 'drugi obraz z GPS';

        $this->assertSame($head . $color . $image, ImageMetadata::strip($source));
    }

    public function testPngLosesTextChunks(): void
    {
        $signature = "\x89PNG\r\n\x1A\n";
        $image = self::pngChunk('IHDR', 'rozmiar') . self::pngChunk('IDAT', 'piksele');
        $end = self::pngChunk('IEND', '');

        $this->assertSame($signature . $image . $end, ImageMetadata::strip($signature . $image . self::pngChunk('eXIf', 'GPS') . self::pngChunk('tEXt', 'autor') . $end . 'ogon'));
    }

    public function testWebpLosesExifAndItsFlags(): void
    {
        $image = self::webpChunk('VP8 ', 'abc');
        $source = self::webp(self::webpChunk('VP8X', "\x1C" . str_repeat("\0", 9)) . $image . self::webpChunk('EXIF', 'GPS') . self::webpChunk('XMP ', '<x/>'));

        $this->assertSame(self::webp(self::webpChunk('VP8X', "\x10" . str_repeat("\0", 9)) . $image), ImageMetadata::strip($source));
    }

    public function testBrokenFilesAreNotShown(): void
    {
        $this->assertNull(ImageMetadata::strip('to nie obraz'));
        $this->assertNull(ImageMetadata::strip("\xFF\xD8" . self::segment(0xE0, 'JFIF')));
        $this->assertNull(ImageMetadata::strip("\x89PNG\r\n\x1A\n" . self::pngChunk('IHDR', 'x')));
        $this->assertNull(ImageMetadata::strip(self::webp("VP8 \xFF\x00\x00\x00abc")));
    }
}
