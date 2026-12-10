<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Zakres bajtów z nagłówka `Range: bytes=a-b` (jeden przedział, RFC 9110). Strumieniowanie filmów w `MediaController`.
 */
final class ByteRange
{
    /**
     * Pierwszy i ostatni bajt do wysłania. Bez nagłówka albo przy nagłówku, którego nie rozumiemy (np. kilka przedziałów),
     * cały plik; zakres poza plikiem: null (odpowiedź 416).
     *
     * @return array{0: int, 1: int}|null
     */
    public static function parse(string $header, int $size): ?array
    {
        if ($header === '' || $size === 0) {
            return [0, max(0, $size - 1)];
        }

        if (preg_match('/^bytes=(\d*)-(\d*)$/', $header, $match) !== 1 || ($match[1] === '' && $match[2] === '')) {
            return [0, $size - 1];
        }

        if ($match[1] === '') {
            $start = max(0, $size - (int) $match[2]);
            $end = $size - 1;
        } else {
            $start = (int) $match[1];
            $end = $match[2] === '' ? $size - 1 : min((int) $match[2], $size - 1);
        }

        return $start > $end || $start >= $size ? null : [$start, $end];
    }
}
