<?php

declare(strict_types=1);

namespace App\Controllers;

/**
 * Pliki dla robotów wyszukiwarek: robots.txt i mapa witryny. Adresy bezwzględne buduje z APP_URL.
 */
class SeoController extends AppController
{
    /**
     * Strony do indeksowania: adres => widok, którego czas zmiany trafia do `<lastmod>`.
     * Te same strony podają w kontrolerze `canonicalPath`; reszta dostaje w `<head>` `noindex`.
     */
    private const PUBLIC_PAGES = [
        '/' => 'home',
        '/register' => 'register',
    ];

    /**
     * Wyszukiwarki i boty AI (wyszukiwanie i trening) widzą strony publiczne. Zablokowane jest tylko API czujników.
     * Boty z nazwy stoją w tej samej grupie co `*`, więc reguła dopisana tu obejmie je wszystkie.
     */
    private const USER_AGENTS = [
        '*',
        'Googlebot',
        'Bingbot',
        'OAI-SearchBot',
        'ChatGPT-User',
        'GPTBot',
        'Claude-SearchBot',
        'Claude-User',
        'ClaudeBot',
        'PerplexityBot',
        'Perplexity-User',
        'Google-Extended',
        'Applebot',
        'CCBot',
    ];

    // Obsługa trasy: GET /robots.txt
    public function robots(): void
    {
        $lines = [];
        foreach (self::USER_AGENTS as $agent) {
            $lines[] = 'User-agent: ' . $agent;
        }
        $lines[] = 'Allow: /';
        $lines[] = 'Disallow: /api/';
        $lines[] = '';
        $lines[] = 'Sitemap: ' . $this->appUrl() . '/sitemap.xml';

        header('Content-Type: text/plain; charset=UTF-8');
        echo implode("\n", $lines) . "\n";
    }

    // Obsługa trasy: GET /sitemap.xml
    public function sitemap(): void
    {
        $views = dirname(__DIR__, 2) . '/public/views/';
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

        foreach (self::PUBLIC_PAGES as $path => $view) {
            $modified = filemtime($views . $view . '.html.php');
            $xml .= '  <url><loc>' . htmlspecialchars($this->appUrl() . $path, ENT_XML1, 'UTF-8') . '</loc>'
                . ($modified !== false ? '<lastmod>' . gmdate('Y-m-d', $modified) . '</lastmod>' : '')
                . "</url>\n";
        }

        header('Content-Type: application/xml; charset=UTF-8');
        echo $xml . "</urlset>\n";
    }
}
