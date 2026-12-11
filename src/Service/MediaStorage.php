<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Zdjęcia (i krótkie filmy z galerii okazu) użytkowników trafiają do `storage/uploads/{userId}/` (poza `public/`)
 * i są serwowane tylko właścicielowi przez `GET /media/{nazwa}` (filmy strumieniowo, z obsługą Range).
 * Rozszerzenie oryginalnej nazwy musi być na liście dozwolonych, a typ pliku weryfikujemy po zawartości (finfo);
 * zapisane rozszerzenie wynika z typu MIME, nie z nazwy od klienta.
 */
final class MediaStorage
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    public const MAX_VIDEO_BYTES = 20 * 1024 * 1024;
    private const TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const VIDEO_TYPES = ['video/mp4' => 'mp4', 'video/webm' => 'webm'];
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp'];
    private const VIDEO_EXTENSIONS = ['mp4', 'webm'];
    private const MAX_SIDE = 6000;

    private readonly string $root;

    public function __construct(?string $root = null, private readonly Translator $translator = new Translator())
    {
        $this->root = $root ?? dirname(__DIR__, 2) . '/storage/uploads';
    }

    /**
     * Sprawdza wgrany plik ze `$_FILES` bez zapisywania go. Zwraca ścieżkę pliku tymczasowego albo rzuca wyjątek z komunikatem dla użytkownika.
     *
     * @param array<string, mixed> $file element `$_FILES['pole']`
     */
    public function validateUpload(array $file): string
    {
        return $this->validate($file)['path'];
    }

    /**
     * Zapisuje wgrany plik ze `$_FILES`. Zwraca nazwę pliku (np. `a1b2…c3.jpg`) albo rzuca wyjątek z komunikatem dla użytkownika.
     * `$allowVideo` dopuszcza też film MP4 lub WebM do 20 MB (galeria okazu).
     *
     * @param array<string, mixed> $file element `$_FILES['pole']`
     */
    public function store(int $userId, array $file, bool $allowVideo = false): string
    {
        ['path' => $path, 'mime' => $mime] = $allowVideo && $this->isVideoName((string) ($file['name'] ?? ''))
            ? $this->validateVideo($file)
            : $this->validate($file);

        $directory = $this->directory($userId);
        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new \RuntimeException('Nie można utworzyć katalogu na zdjęcia.');
        }

        $name = bin2hex(random_bytes(12)) . '.' . (self::TYPES[$mime] ?? self::VIDEO_TYPES[$mime]);
        if (!move_uploaded_file($path, $directory . '/' . $name)) {
            throw new \RuntimeException('Nie można zapisać pliku.');
        }

        return $name;
    }

    public static function isVideo(string $name): bool
    {
        return in_array(pathinfo($name, PATHINFO_EXTENSION), self::VIDEO_EXTENSIONS, true);
    }

    /**
     * Pełna ścieżka pliku użytkownika albo null, gdy nazwa jest niepoprawna lub plik nie istnieje.
     */
    public function path(int $userId, string $name): ?string
    {
        if (preg_match('/^[a-f0-9]{24}\.(jpg|png|webp|mp4|webm)$/', $name) !== 1) {
            return null;
        }

        $path = $this->directory($userId) . '/' . $name;

        return is_file($path) ? $path : null;
    }

    public function mime(string $name): string
    {
        return match (pathinfo($name, PATHINFO_EXTENSION)) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            default => 'image/jpeg',
        };
    }

    public function delete(int $userId, string $name): void
    {
        $path = $this->path($userId, $name);
        if ($path !== null) {
            @unlink($path);
        }
    }

    /**
     * Usuwa katalog zdjęć konta (przy usuwaniu konta przez administratora): tylko zwykłe pliki w środku, potem sam katalog.
     */
    public function deleteUser(int $userId): void
    {
        $directory = $this->directory($userId);
        if (!is_dir($directory)) {
            return;
        }

        foreach (scandir($directory) ?: [] as $name) {
            $path = $directory . '/' . $name;
            if (is_file($path) && !is_link($path)) {
                @unlink($path);
            }
        }

        @rmdir($directory);
    }

    /**
     * Kopiuje zapisany plik użytkownika pod nową, losową nazwą (skan ma własny plik, więc usunięcie zdjęcia go nie psuje).
     */
    public function copy(int $userId, string $name): ?string
    {
        $source = $this->path($userId, $name);
        if ($source === null) {
            return null;
        }

        $copy = bin2hex(random_bytes(12)) . '.' . pathinfo($name, PATHINFO_EXTENSION);

        return @copy($source, $this->directory($userId) . '/' . $copy) ? $copy : null;
    }

    /**
     * @param array<string, mixed> $file
     * @return array{path: string, mime: string}
     */
    private function validate(array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            throw new \InvalidArgumentException($this->message('photoTooBig'));
        }

        if ($error !== UPLOAD_ERR_OK || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            throw new \InvalidArgumentException($this->message('photoUploadFailed'));
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new \InvalidArgumentException($this->message('photoTooBig'));
        }

        $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        if (!in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw new \InvalidArgumentException($this->message('photoType'));
        }

        $path = (string) $file['tmp_name'];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        $info = @getimagesize($path);

        if (!is_string($mime) || !isset(self::TYPES[$mime]) || $info === false) {
            throw new \InvalidArgumentException($this->message('photoType'));
        }

        if ($info[0] > self::MAX_SIDE || $info[1] > self::MAX_SIDE) {
            throw new \InvalidArgumentException($this->message('photoResolution'));
        }

        return ['path' => $path, 'mime' => $mime];
    }

    private function isVideoName(string $originalName): bool
    {
        return in_array(strtolower(pathinfo($originalName, PATHINFO_EXTENSION)), self::VIDEO_EXTENSIONS, true);
    }

    /**
     * @param array<string, mixed> $file
     * @return array{path: string, mime: string}
     */
    private function validateVideo(array $file): array
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        $size = (int) ($file['size'] ?? 0);
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE || $size > self::MAX_VIDEO_BYTES) {
            throw new \InvalidArgumentException($this->message('videoTooBig'));
        }

        if ($error !== UPLOAD_ERR_OK || $size <= 0 || !is_uploaded_file((string) ($file['tmp_name'] ?? ''))) {
            throw new \InvalidArgumentException($this->message('videoUploadFailed'));
        }

        $path = (string) $file['tmp_name'];
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($path);
        if (!is_string($mime) || !isset(self::VIDEO_TYPES[$mime])) {
            throw new \InvalidArgumentException($this->message('videoType'));
        }

        return ['path' => $path, 'mime' => $mime];
    }

    /** Komunikat dla użytkownika z katalogu `collection.media`. */
    private function message(string $key): string
    {
        return $this->translator->t('collection.media.' . $key);
    }

    private function directory(int $userId): string
    {
        return $this->root . '/' . $userId;
    }
}
