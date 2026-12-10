<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Service\MediaStorage;
use App\Support\ByteRange;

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
        $range = ByteRange::parse((string) ($_SERVER['HTTP_RANGE'] ?? ''), $size);
        if ($range === null) {
            http_response_code(416);
            header('Content-Range: bytes */' . $size);
            exit;
        }
        [$start, $end] = $range;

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
}
