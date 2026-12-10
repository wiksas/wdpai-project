<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Service\MediaStorage;

class MediaController extends AppController
{
    /** Porcja wysyłanego pliku: film nie jest wczytywany do pamięci w całości. */
    private const CHUNK = 256 * 1024;

    // Obsługa trasy: GET /media/{name}, zdjęcie lub film zalogowanego użytkownika (cudze pliki nie istnieją w jego katalogu)
    public function show(string $name): void
    {
        $user = $this->requireLogin();
        $storage = new MediaStorage();
        $path = $storage->path($user['id'], $name);

        if ($path === null) {
            http_response_code(404);
            exit;
        }

        $size = (int) filesize($path);
        // Bez kopii w pamięci przeglądarki po wylogowaniu: każde wyświetlenie pyta serwer (sesja), a niezmieniony plik wraca jako 304.
        $etag = '"' . hash('xxh128', $name . filemtime($path) . $size) . '"';
        header('Cache-Control: private, no-cache');
        header('ETag: ' . $etag);
        header('X-Content-Type-Options: nosniff');
        header('Accept-Ranges: bytes');
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            exit;
        }

        header('Content-Type: ' . $storage->mime($name));

        // Strumieniowanie filmu: przeglądarka pobiera fragmenty (Range), więc przewijanie działa bez pobierania całości.
        [$start, $end] = $this->range((string) ($_SERVER['HTTP_RANGE'] ?? ''), $size);
        if ($start === null) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            exit;
        }

        if ($start > 0 || $end < $size - 1) {
            http_response_code(206);
            header('Content-Range: bytes ' . $start . '-' . $end . '/' . $size);
        }
        header('Content-Length: ' . (string) ($end - $start + 1));

        $handle = fopen($path, 'rb');
        fseek($handle, $start);
        $left = $end - $start + 1;
        while ($left > 0 && !feof($handle)) {
            $chunk = fread($handle, min(self::CHUNK, $left));
            echo $chunk;
            $left -= strlen($chunk);
            flush();
        }
        fclose($handle);
        exit;
    }

    /**
     * Zakres z nagłówka `Range: bytes=a-b` (jeden przedział). Bez nagłówka cały plik; zakres poza plikiem: [null, null].
     *
     * @return array{0: int|null, 1: int|null}
     */
    private function range(string $header, int $size): array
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

        return $start > $end || $start >= $size ? [null, null] : [$start, $end];
    }
}
