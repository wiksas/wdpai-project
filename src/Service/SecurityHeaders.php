<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Content Security Policy wysyłana przez PHP, bo zawiera jednorazowy nonce (osobny dla każdego żądania).
 * Pozostałe nagłówki bezpieczeństwa (nosniff, Referrer-Policy, Permissions-Policy, COOP) dodaje nginx
 * (`docker/nginx/security-headers.conf`) do każdej odpowiedzi, także do plików statycznych.
 *
 * Skrypty działają tylko z własnej domeny albo z atrybutem `nonce` (skrypt motywu i JSON-LD w `components/head.html.php`),
 * więc wstrzyknięty `<script>` ani atrybut `on…=` się nie wykona. `style-src-attr 'unsafe-inline'` zostaje,
 * bo widoki przekazują wartości do CSS przez `style="--value: …"`; arkusze `<style>` z zewnątrz nadal są blokowane.
 */
final class SecurityHeaders
{
    /** Źródła ramek `<iframe>`: mapa stanowiska okazu na karcie okazu (osadzenie OpenStreetMap). */
    private const FRAME_SOURCES = ['https://www.openstreetmap.org'];

    /** Polityka dla odpowiedzi bez HTML (JSON, obrazy, robots.txt, mapa witryny): niczego nie ładują ani nie osadzają. */
    private const MINIMAL_POLICY = "default-src 'none'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'";

    private static ?string $nonce = null;
    private static bool $htmlPolicySent = false;

    /**
     * Nonce bieżącego żądania (base64 z 16 losowych bajtów) dla atrybutu `nonce` skryptów inline.
     */
    public static function nonce(): string
    {
        return self::$nonce ??= base64_encode(random_bytes(16));
    }

    /**
     * Polityka dla stron HTML. Wywołanie po sendMinimal() ją zastępuje (np. strona błędu pod adresem `api/…`),
     * a kolejne wywołania nic nie zmieniają, więc nonce w nagłówku i w widoku jest ten sam.
     */
    public static function send(): void
    {
        if (self::$htmlPolicySent || headers_sent()) {
            return;
        }

        header('Content-Security-Policy: ' . self::policy());
        self::$htmlPolicySent = true;
    }

    /**
     * Polityka dla odpowiedzi bez HTML. Domyślnie nie nadpisuje już wysłanej polityki strony;
     * `force` zastępuje ją zawsze (odpowiedź JSON pod adresem strony, np. `fetch` na POST /theme).
     */
    public static function sendMinimal(bool $force = false): void
    {
        if ((self::$htmlPolicySent && !$force) || headers_sent()) {
            return;
        }

        header('Content-Security-Policy: ' . self::MINIMAL_POLICY);
        self::$htmlPolicySent = false;
    }

    public static function policy(): string
    {
        $directives = [
            'default-src' => ["'self'"],
            'script-src' => ["'self'", "'nonce-" . self::nonce() . "'"],
            'style-src' => ["'self'", 'https://fonts.googleapis.com'],
            'style-src-attr' => ["'unsafe-inline'"],
            'font-src' => ["'self'", 'https://fonts.gstatic.com'],
            'img-src' => ["'self'", 'data:', 'blob:'],
            'connect-src' => ["'self'"],
            'media-src' => ["'self'", 'blob:'],
            'frame-src' => self::FRAME_SOURCES,
            'object-src' => ["'none'"],
            'base-uri' => ["'self'"],
            'form-action' => ["'self'"],
            'frame-ancestors' => ["'none'"],
        ];

        $parts = [];
        foreach ($directives as $name => $sources) {
            $parts[] = $name . ' ' . implode(' ', $sources);
        }

        return implode('; ', $parts);
    }
}
