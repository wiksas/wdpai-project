<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Usuwa ze zdjęcia metadane (EXIF z położeniem GPS i modelem telefonu, XMP, komentarze), zanim zobaczy je ktoś inny
 * niż właściciel. Obraz zostaje bez zmian; znika też zapisany w EXIF obrót. Przeglądarka z JS czyści zdjęcia już przy
 * wgrywaniu (rysuje je na nowo), więc dotyczy to głównie plików wysłanych bez JS.
 */
final class ImageMetadata
{
    /** @return string|null null, gdy pliku nie da się odczytać do końca (takiego zdjęcia nie pokazujemy) */
    public static function strip(string $bytes): ?string
    {
        return match (true) {
            str_starts_with($bytes, "\xFF\xD8") => self::jpeg($bytes),
            str_starts_with($bytes, "\x89PNG\r\n\x1A\n") => self::png($bytes),
            str_starts_with($bytes, 'RIFF') && substr($bytes, 8, 4) === 'WEBP' => self::webp($bytes),
            default => null,
        };
    }

    private static function jpeg(string $bytes): ?string
    {
        $out = "\xFF\xD8";
        $position = 2;
        $length = strlen($bytes);

        while ($position + 4 <= $length && $bytes[$position] === "\xFF") {
            $marker = ord($bytes[$position + 1]);
            if ($marker === 0xFF) {
                $position++;
                continue;
            }

            // Dane obrazu: do pierwszego znacznika końca. Za nim telefony dopisują drugi obraz z własnym EXIF.
            if ($marker === 0xDA) {
                $end = strpos($bytes, "\xFF\xD9", $position);

                return $end === false ? null : $out . substr($bytes, $position, $end + 2 - $position);
            }

            $size = unpack('n', $bytes, $position + 2)[1] + 2;
            // APP1-APP15 i komentarz, poza APP2 (profil kolorów) i APP14 (sposób zapisu kolorów).
            $metadata = $marker === 0xFE || ($marker >= 0xE1 && $marker <= 0xEF && $marker !== 0xE2 && $marker !== 0xEE);
            if (!$metadata) {
                $out .= substr($bytes, $position, $size);
            }
            $position += $size;
        }

        return null;
    }

    private static function png(string $bytes): ?string
    {
        $out = substr($bytes, 0, 8);
        $position = 8;
        $length = strlen($bytes);

        while ($position + 12 <= $length) {
            $size = unpack('N', $bytes, $position)[1] + 12;
            $type = substr($bytes, $position + 4, 4);
            if (!in_array($type, ['eXIf', 'tEXt', 'zTXt', 'iTXt', 'tIME'], true)) {
                $out .= substr($bytes, $position, $size);
            }
            $position += $size;
            if ($type === 'IEND') {
                return $out;
            }
        }

        return null;
    }

    private static function webp(string $bytes): ?string
    {
        $chunks = '';
        $position = 12;
        $length = strlen($bytes);

        while ($position + 8 <= $length) {
            $type = substr($bytes, $position, 4);
            $size = unpack('V', $bytes, $position + 4)[1];
            $chunk = substr($bytes, $position, 8 + $size + $size % 2);
            if (strlen($chunk) < 8 + $size) {
                return null;
            }
            if ($type === 'VP8X' && $size > 0) {
                // Bity 3 i 2 nagłówka zapowiadają EXIF i XMP, których już nie będzie.
                $chunk[8] = chr(ord($chunk[8]) & ~0x0C);
            }
            if ($type !== 'EXIF' && $type !== 'XMP ') {
                $chunks .= $chunk;
            }
            $position += 8 + $size + $size % 2;
        }

        return $chunks === '' ? null : 'RIFF' . pack('V', strlen($chunks) + 4) . 'WEBP' . $chunks;
    }
}
