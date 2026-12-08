<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Cienka warstwa nad `$_SESSION`: jedyne miejsce, które dotyka tej tablicy.
 * Sesję startuje front controller (`public/index.php`).
 */
final class Session
{
    /** Po destroy() kolejny zapis (np. token CSRF, flash) zakłada nową sesję z nowym identyfikatorem. */
    private bool $destroyed = false;

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $this->resume();
        $_SESSION[$key] = $value;
    }

    /**
     * Zwraca wartość i od razu ją usuwa (np. komunikaty flash).
     */
    public function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);

        return $value;
    }

    public function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public function regenerate(): void
    {
        // Po destroy() w tym samym żądaniu (np. wygasła sesja przy logowaniu) nie ma aktywnej sesji: nowa ma zawsze nowy identyfikator.
        if ($this->destroyed) {
            $this->resume();
            return;
        }

        session_regenerate_id(true);
    }

    /**
     * Koniec sesji: czyści dane, usuwa je z serwera i każe przeglądarce skasować ciasteczko
     * (te same parametry co przy starcie, data ważności w przeszłości).
     */
    public function destroy(): void
    {
        $_SESSION = [];

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }

        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => 1,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'],
        ]);

        $this->destroyed = true;
    }

    /**
     * Zakłada nową sesję po destroy(), gdy to samo żądanie jeszcze coś zapisuje
     * (np. strona logowania po wygaśnięciu sesji potrzebuje tokenu CSRF). Identyfikator jest zawsze nowy.
     */
    private function resume(): void
    {
        if (!$this->destroyed || session_status() !== PHP_SESSION_NONE || headers_sent()) {
            return;
        }

        session_id((string) session_create_id());
        session_start();
        $this->destroyed = false;
    }
}
