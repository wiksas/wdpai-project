<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Service\MediaStorage;

class MediaController extends AppController
{
    // Obsługa trasy: GET /media/{name}, zdjęcie zalogowanego użytkownika (cudze pliki nie istnieją w jego katalogu)
    public function show(string $name): void
    {
        $user = $this->requireLogin();
        $storage = new MediaStorage();
        $path = $storage->path($user['id'], $name);

        if ($path === null) {
            http_response_code(404);
            exit;
        }

        // Bez kopii w pamięci przeglądarki po wylogowaniu: każde wyświetlenie pyta serwer (sesja), a niezmieniony plik wraca jako 304.
        $etag = '"' . hash('xxh128', $name . filemtime($path) . filesize($path)) . '"';
        header('Cache-Control: private, no-cache');
        header('ETag: ' . $etag);
        header('X-Content-Type-Options: nosniff');
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            exit;
        }

        header('Content-Type: ' . $storage->mime($name));
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        exit;
    }
}
