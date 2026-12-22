<?php

declare(strict_types=1);

namespace App\Service;

use App\Support\PolishDate;

/**
 * Treść e-maili KOMOREBI (tekst i HTML) we wspólnym układzie ze znakiem marki.
 * Klienty poczty nie znają zmiennych CSS, flexboksa ani SVG, stąd tabele, style inline i kolory palety `--p-*` wpisane wprost.
 */
final class EmailTemplate
{
    /** Obrazy osadzane w wiadomości: identyfikator `cid:` => plik. */
    public const INLINE_IMAGES = ['komorebi-logo' => __DIR__ . '/../../public/images/email-logo.png'];

    private const INK = '#072417';
    private const PAPER = '#fbf9f4';
    private const LINEN = '#e4e2dd';
    private const TEXT = '#1b1c19';
    private const GRAPHITE = '#424843';
    private const MOSS = '#486554';
    private const CLAY = '#944929';

    private const SERIF = "'Noto Serif',Georgia,'Times New Roman',serif";
    private const SANS = "'Zen Kaku Gothic New','Helvetica Neue',Arial,sans-serif";

    /**
     * @return array{text: string, html: string}
     */
    public static function verification(string $name, string $login, string $link): array
    {
        $text = "Cześć {$name},\n\n"
            . "dziękujemy za założenie konta w KOMOREBI (login: {$login}).\n"
            . "Aby je aktywować, otwórz link poniżej:\n\n"
            . "{$link}\n\n"
            . "Link działa 24 godziny i można go użyć raz.\n"
            . "Jeśli to nie Ty zakładałeś konto, zignoruj tę wiadomość.\n\n"
            . "KOMOREBI, dziennik opiekuna bonsai\n";

        // „e-mail” bez zawijania: przeglądarki łamią wiersz po łączniku.
        $email = '<span style="white-space:nowrap;">e-mail</span>';
        $html = self::layout(
            'Potwierdź adres e-mail',
            'Jedno kliknięcie i możesz się zalogować. Link działa 24 godziny.',
            self::heading('Potwierdź adres ' . $email)
            . self::paragraph('Cześć ' . self::e($name) . ', dziękujemy za założenie konta. Twój login to <strong style="color:' . self::INK . ';">' . self::e($login) . '</strong>. Potwierdź adres, aby się zalogować.')
            . self::button('Potwierdź adres e-mail', $link, self::INK)
            . self::note('Link działa 24 godziny i można go użyć raz. Jeśli przycisk nie działa, skopiuj adres:<br>'
                . '<a href="' . self::e($link) . '" style="color:' . self::MOSS . ';word-break:break-all;">' . self::e($link) . '</a>'),
            'Jeśli to nie Ty zakładałeś konto, zignoruj tę wiadomość.',
        );

        return ['text' => $text, 'html' => $html];
    }

    /**
     * @param non-empty-list<array<string, mixed>> $trees okazy z `CollectionService::all()`
     * @return array{text: string, html: string}
     */
    public static function watering(string $name, array $trees, string $appUrl): array
    {
        $url = $appUrl . '/collection';
        $count = count($trees);
        $title = $count . ' ' . PolishDate::plural($count, 'drzewko czeka', 'drzewka czekają', 'drzewek czeka') . ' dziś na wodę';

        $lines = '';
        $rows = '';
        foreach ($trees as $tree) {
            $lines .= sprintf("- %s: %s, wilgotność podłoża %d%%\n", $tree['name'], $tree['statusLabel'], $tree['moisture']);
            $rows .= self::treeRow($tree, $appUrl);
        }

        $text = "Cześć {$name},\n\n{$title}:\n{$lines}\nZapisz podlanie w kolekcji: {$url}\n\nKOMOREBI, dziennik opiekuna bonsai\n";
        $html = self::layout(
            $title,
            implode(', ', array_map(static fn (array $tree): string => $tree['name'] . ' ' . $tree['moisture'] . '%', $trees)),
            self::heading(self::e($title))
            . self::paragraph('Cześć ' . self::e($name) . ', przed podlaniem sprawdź podłoże palcem. Potem zapisz podlanie, żeby stan drzewka i harmonogram były aktualne.')
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 28px;">' . $rows . '</table>'
            . self::button('Zapisz podlanie', $url, self::CLAY),
            'Przypomnienie przychodzi rano, tylko gdy któreś drzewko z Twojej kolekcji czeka na wodę.',
        );

        return ['text' => $text, 'html' => $html];
    }

    /**
     * Nazwa, stan i wilgotność z paskiem, jak na karcie w kolekcji.
     *
     * @param array<string, mixed> $tree
     */
    private static function treeRow(array $tree, string $appUrl): string
    {
        $percent = max(0, min(100, (int) $tree['moisture']));
        $border = 'border-top:1px solid ' . self::LINEN . ';';
        $bar = '';
        foreach ([[$percent, self::CLAY], [100 - $percent, self::LINEN]] as [$width, $color]) {
            if ($width > 0) {
                $bar .= '<td width="' . $width . '%" height="4" bgcolor="' . $color . '" style="height:4px;font-size:0;line-height:0;">&nbsp;</td>';
            }
        }

        return '<tr>'
            . '<td style="' . $border . 'padding:16px 12px 10px 0;">'
            . '<a href="' . self::e($appUrl . '/collection/' . $tree['id']) . '" style="font-family:' . self::SERIF . ';font-size:20px;line-height:1.3;font-style:italic;color:' . self::INK . ';text-decoration:none;">' . self::e((string) $tree['name']) . '</a>'
            . '<br><span style="font-family:' . self::SANS . ';font-size:14px;line-height:1.6;color:' . self::CLAY . ';">' . self::e((string) $tree['statusLabel']) . '</span></td>'
            . '<td align="right" valign="top" style="' . $border . 'padding:16px 0 10px;white-space:nowrap;">'
            . '<span style="font-family:' . self::SERIF . ';font-size:24px;line-height:1.2;color:' . self::CLAY . ';">' . $percent . '%</span>'
            . '<br><span style="font-family:' . self::SANS . ';font-size:12px;line-height:1.6;color:' . self::GRAPHITE . ';">wilgotność podłoża</span></td>'
            . '</tr><tr><td colspan="2" style="padding:0 0 18px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>' . $bar . '</tr></table>'
            . '</td></tr>';
    }

    /**
     * @param string $content gotowy HTML; pozostałe parametry to zwykły tekst
     */
    private static function layout(string $title, string $preheader, string $content, string $footer): string
    {
        $table = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"';

        return '<!DOCTYPE html><html lang="pl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            . '<meta name="color-scheme" content="light"><title>' . self::e($title) . '</title></head>'
            . '<body style="margin:0;padding:0;background:' . self::PAPER . ';">'
            // Podgląd na liście wiadomości obok tematu.
            . '<div style="display:none;max-height:0;overflow:hidden;">' . self::e($preheader) . '</div>'
            . $table . ' bgcolor="' . self::PAPER . '"><tr><td align="center" style="padding:32px 16px;">'
            . $table . ' style="max-width:560px;text-align:left;">'
            . '<tr><td style="padding:0 0 20px;"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr>'
            . '<td><img src="cid:komorebi-logo" width="48" height="48" alt="" style="display:block;border:0;"></td>'
            . '<td style="padding-left:12px;font-family:' . self::SERIF . ';font-size:22px;line-height:1.2;letter-spacing:1px;color:' . self::INK . ';">KOMOREBI'
            . '<br><span lang="ja" style="font-size:12px;color:' . self::MOSS . ';">木漏れ日</span></td>'
            . '</tr></table></td></tr>'
            . '<tr><td bgcolor="#ffffff" style="padding:36px 32px;background:#ffffff;border:1px solid ' . self::LINEN . ';border-radius:12px;">' . $content . '</td></tr>'
            . '<tr><td style="padding:20px 0 0;font-family:' . self::SANS . ';font-size:13px;line-height:1.6;color:' . self::GRAPHITE . ';">'
            . self::e($footer) . '<br>KOMOREBI, dziennik opiekuna bonsai</td></tr>'
            . '</table></td></tr></table></body></html>';
    }

    private static function heading(string $html): string
    {
        return '<h1 style="margin:0 0 16px;font-family:' . self::SERIF . ';font-size:28px;line-height:1.25;font-weight:normal;color:' . self::INK . ';">' . $html . '</h1>';
    }

    private static function paragraph(string $html): string
    {
        return '<p style="margin:0 0 28px;font-family:' . self::SANS . ';font-size:16px;line-height:1.6;color:' . self::TEXT . ';">' . $html . '</p>';
    }

    private static function note(string $html): string
    {
        return '<p style="margin:28px 0 0;padding:20px 0 0;border-top:1px solid ' . self::LINEN . ';font-family:' . self::SANS . ';font-size:13px;line-height:1.7;color:' . self::GRAPHITE . ';">' . $html . '</p>';
    }

    private static function button(string $label, string $url, string $color): string
    {
        // Tło na komórce, bo Outlook pomija odstępy wewnętrzne linku.
        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td bgcolor="' . $color . '" style="padding:14px 28px;border-radius:2px;">'
            . '<a href="' . self::e($url) . '" style="font-family:' . self::SANS . ';font-size:16px;line-height:1.3;font-weight:bold;color:#ffffff;text-decoration:none;">' . self::e($label) . '</a>'
            . '</td></tr></table>';
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
