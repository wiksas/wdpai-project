<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Teksty interfejsu z katalogów `lang/<język>.php`: zagnieżdżone tablice, klucz to ścieżka z kropkami (`auth.login.title`).
 *
 * Język wybiera ciasteczko `lang` (`pl`|`en`, zapisuje je `POST /lang`); bez niego obowiązuje polski. Klucza brakującego
 * w wybranym języku szuka się w polskim katalogu, a brakującego wszędzie zwraca sam klucz (i raz zapisuje go w logu).
 * Wartość może mieć miejsca `{nazwa}` na parametry oraz formy liczby mnogiej (tablica `one`/`few`/`many` po polsku,
 * `one`/`other` po angielsku), wybierane parametrem `count`.
 */
final class Translator
{
    public const LANGUAGES = ['pl', 'en'];
    public const DEFAULT_LANGUAGE = 'pl';
    public const COOKIE = 'lang';

    /** Pełne nazwy języków w ich własnym języku (przełącznik, atrybut title). */
    public const NAMES = ['pl' => 'Polski', 'en' => 'English'];

    /** @var array<string, array<string, mixed>> wczytane katalogi, raz na żądanie */
    private static array $catalogs = [];

    /** @var array<string, true> brakujące klucze już zapisane w logu */
    private static array $reported = [];

    private readonly string $language;

    public function __construct(string $language = self::DEFAULT_LANGUAGE)
    {
        $this->language = in_array($language, self::LANGUAGES, true) ? $language : self::DEFAULT_LANGUAGE;
    }

    /**
     * Język z wartości ciasteczka `lang`; nieznana albo brakująca wartość daje polski.
     */
    public static function fromCookie(mixed $value): self
    {
        return new self(is_string($value) ? $value : self::DEFAULT_LANGUAGE);
    }

    public function language(): string
    {
        return $this->language;
    }

    /**
     * Tekst dla klucza z podstawionymi parametrami `{nazwa}`. Parametr `count` wybiera formę liczby mnogiej.
     *
     * @param array<string, string|int|float> $params
     */
    public function t(string $key, array $params = []): string
    {
        $entry = $this->entry($key);

        if (is_array($entry) && isset($params['count'])) {
            $entry = $entry[self::pluralCategory($this->language, (int) $params['count'])] ?? $entry['other'] ?? $entry['many'] ?? null;
        }

        if (!is_string($entry)) {
            if (!isset(self::$reported[$key])) {
                self::$reported[$key] = true;
                error_log('KOMOREBI: brak tłumaczenia dla klucza ' . $key);
            }

            return $key;
        }

        if ($params === []) {
            return $entry;
        }

        $replacements = [];
        foreach ($params as $name => $value) {
            $replacements['{' . $name . '}'] = (string) $value;
        }

        return strtr($entry, $replacements);
    }

    /**
     * Jak t(), ale wynik jest gotowym HTML: tekst z katalogu jest escapowany, a parametry wstawiane bez zmian,
     * więc muszą być już bezpiecznym HTML (np. `<strong>admin</strong>` albo link złożony w widoku z escapowanych części).
     *
     * @param array<string, string> $html
     */
    public function html(string $key, array $html = []): string
    {
        $text = htmlspecialchars($this->t($key), ENT_QUOTES, 'UTF-8');
        $replacements = [];
        foreach ($html as $name => $value) {
            $replacements['{' . $name . '}'] = $value;
        }

        return strtr($text, $replacements);
    }

    /**
     * Cała gałąź katalogu (np. `js` dla skryptów przeglądarki): wybrany język nałożony na polski, więc brakujący klucz
     * dostaje polski tekst zamiast pustego miejsca.
     *
     * @return array<string, mixed>
     */
    public function group(string $key): array
    {
        $base = self::find(self::catalog(self::DEFAULT_LANGUAGE), $key);
        $local = $this->language === self::DEFAULT_LANGUAGE ? null : self::find(self::catalog($this->language), $key);

        return array_replace_recursive(is_array($base) ? $base : [], is_array($local) ? $local : []);
    }

    /**
     * Kategoria liczby mnogiej: po polsku 1 = one, 2-4 (bez 12-14) = few, reszta many; po angielsku 1 = one, reszta other.
     */
    public static function pluralCategory(string $language, int $count): string
    {
        if ($language !== 'pl') {
            return $count === 1 ? 'one' : 'other';
        }

        if ($count === 1) {
            return 'one';
        }

        $lastDigit = $count % 10;
        $lastTwo = $count % 100;

        return $lastDigit >= 2 && $lastDigit <= 4 && ($lastTwo < 12 || $lastTwo > 14) ? 'few' : 'many';
    }

    private function entry(string $key): mixed
    {
        $entry = self::find(self::catalog($this->language), $key);
        if ($entry === null && $this->language !== self::DEFAULT_LANGUAGE) {
            $entry = self::find(self::catalog(self::DEFAULT_LANGUAGE), $key);
        }

        return $entry;
    }

    /**
     * @param array<string, mixed> $catalog
     */
    private static function find(array $catalog, string $key): mixed
    {
        $node = $catalog;
        foreach (explode('.', $key) as $part) {
            if (!is_array($node) || !array_key_exists($part, $node)) {
                return null;
            }
            $node = $node[$part];
        }

        return $node;
    }

    /**
     * Teksty dla skryptów przeglądarki: gałąź `js` katalogu głównego i gałęzie `js` obszarów aplikacji pod kluczem obszaru
     * (`Komorebi.t('collection.saved')` czyta `lang/<język>/collection.php` -> `js.saved`).
     *
     * @return array<string, mixed>
     */
    public function clientMessages(): array
    {
        $messages = $this->group('js');
        foreach (array_keys(self::catalog(self::DEFAULT_LANGUAGE)) as $area) {
            if (is_file(dirname(__DIR__, 2) . '/lang/' . self::DEFAULT_LANGUAGE . '/' . $area . '.php')) {
                $js = $this->group($area . '.js');
                if ($js !== []) {
                    $messages[$area] = $js;
                }
            }
        }

        return $messages;
    }

    /**
     * Katalog języka: `lang/<język>.php` (strony publiczne, wspólne elementy) oraz pliki obszarów aplikacji
     * `lang/<język>/<obszar>.php`, dostępne pod kluczem obszaru (np. `lang/en/collection.php` -> `collection.…`).
     *
     * @return array<string, mixed>
     */
    private static function catalog(string $language): array
    {
        if (!isset(self::$catalogs[$language])) {
            $root = dirname(__DIR__, 2) . '/lang/';
            $catalog = require $root . $language . '.php';
            $catalog = is_array($catalog) ? $catalog : [];
            foreach (glob($root . $language . '/*.php') ?: [] as $file) {
                $area = require $file;
                if (is_array($area)) {
                    $catalog[basename($file, '.php')] = $area;
                }
            }
            self::$catalogs[$language] = $catalog;
        }

        return self::$catalogs[$language];
    }
}
