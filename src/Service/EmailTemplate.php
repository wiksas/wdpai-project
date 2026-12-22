<?php

declare(strict_types=1);

namespace App\Service;

/**
 * Treść e-maili KOMOREBI (temat, tekst i HTML) we wspólnym układzie ze znakiem marki; teksty z `lang/<język>/email.php`.
 * Klienty poczty nie znają zmiennych CSS, flexboksa ani SVG, stąd tabele, style inline i kolory palety `--p-*` wpisane wprost.
 */
final class EmailTemplate
{
    /** Obrazy osadzane w wiadomości: identyfikator `cid:` => plik. */
    public const INLINE_IMAGES = ['komorebi-logo' => __DIR__ . '/../../public/images/email-logo.png'];

    private const INK = '#072417';
    private const PAPER = '#fbf9f4';
    private const LINEN = '#e4e2dd';
    private const TEXT = '#141512';
    private const GRAPHITE = '#424843';
    private const MOSS = '#486554';
    private const CLAY = '#944929';

    private const SERIF = "'Noto Serif',Georgia,'Times New Roman',serif";
    private const SANS = "'Zen Kaku Gothic New','Helvetica Neue',Arial,sans-serif";

    /**
     * @return array{subject: string, text: string, html: string}
     */
    public static function verification(string $name, string $login, string $link, Translator $translator = new Translator()): array
    {
        $t = static fn (string $key): string => $translator->t('email.verification.' . $key);

        $text = $translator->t('email.verification.intro', ['name' => $name, 'login' => $login]) . "\n\n"
            . "{$link}\n\n"
            . $t('expiry') . "\n"
            . $t('ignore') . "\n\n"
            . $translator->t('email.signature') . "\n";

        $html = self::layout(
            $translator,
            $t('title'),
            $t('preheader'),
            // „e-mail” bez zawijania: przeglądarki łamią wiersz po łączniku.
            self::heading(str_replace('e-mail', '<span style="white-space:nowrap;">e-mail</span>', self::e($t('title'))))
            . self::paragraph($translator->html('email.verification.intro', [
                'name' => self::e($name),
                'login' => '<strong style="color:' . self::INK . ';">' . self::e($login) . '</strong>',
            ]))
            . self::button($t('button'), $link, self::INK)
            . self::note(self::e($t('expiry') . ' ' . $t('fallback')) . '<br>'
                . '<a href="' . self::e($link) . '" style="color:' . self::MOSS . ';word-break:break-all;">' . self::e($link) . '</a>'),
            $t('ignore'),
        );

        return ['subject' => $t('subject'), 'text' => $text, 'html' => $html];
    }

    /**
     * @param non-empty-list<array<string, mixed>> $trees okazy z `CollectionService::all()` w tym samym języku co `$translator`
     * @return array{subject: string, text: string, html: string}
     */
    public static function watering(string $name, array $trees, string $appUrl, Translator $translator = new Translator()): array
    {
        $t = static fn (string $key, array $params = []): string => $translator->t('email.watering.' . $key, $params);
        $url = $appUrl . '/collection';
        $title = $t('title', ['count' => count($trees)]);

        $lines = '';
        $rows = '';
        foreach ($trees as $tree) {
            $lines .= sprintf("- %s: %s, %s %d%%\n", $tree['name'], $tree['statusLabel'], $t('moisture'), $tree['moisture']);
            $rows .= self::treeRow($tree, $appUrl, $t('moisture'));
        }

        $intro = $t('intro', ['name' => $name]);
        $text = "{$title}:\n{$lines}\n{$intro}\n\n{$t('button')}: {$url}\n\n{$translator->t('email.signature')}\n";
        $html = self::layout(
            $translator,
            $title,
            implode(', ', array_map(static fn (array $tree): string => $tree['name'] . ' ' . $tree['moisture'] . '%', $trees)),
            self::heading(self::e($title))
            . self::paragraph(self::e($intro))
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 28px;">' . $rows . '</table>'
            . self::button($t('button'), $url, self::CLAY),
            $t('footer'),
        );

        return ['subject' => $t('subject'), 'text' => $text, 'html' => $html];
    }

    /**
     * Nazwa, stan i wilgotność z paskiem, jak na karcie w kolekcji.
     *
     * @param array<string, mixed> $tree
     */
    private static function treeRow(array $tree, string $appUrl, string $moistureLabel): string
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
            . '<br><span style="font-family:' . self::SANS . ';font-size:12px;line-height:1.6;color:' . self::GRAPHITE . ';">' . self::e($moistureLabel) . '</span></td>'
            . '</tr><tr><td colspan="2" style="padding:0 0 18px;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"><tr>' . $bar . '</tr></table>'
            . '</td></tr>';
    }

    /**
     * @param string $content gotowy HTML; pozostałe parametry to zwykły tekst
     */
    private static function layout(Translator $translator, string $title, string $preheader, string $content, string $footer): string
    {
        $table = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0"';

        return '<!DOCTYPE html><html lang="' . $translator->language() . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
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
            . self::e($footer) . '<br>' . self::e($translator->t('email.signature')) . '</td></tr>'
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
        // Odstępy ma link, żeby klikał się cały przycisk; Outlook je pomija, więc dla niego powtarza je komórka (mso-padding-alt).
        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td bgcolor="' . $color . '" style="border-radius:2px;mso-padding-alt:14px 28px;">'
            . '<a href="' . self::e($url) . '" style="display:inline-block;padding:14px 28px;font-family:' . self::SANS . ';font-size:16px;line-height:1.3;font-weight:bold;color:#ffffff;text-decoration:none;">' . self::e($label) . '</a>'
            . '</td></tr></table>';
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
