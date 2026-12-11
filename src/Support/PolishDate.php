<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Nazwy dni i miesięcy po polsku i angielsku (bez zależności od locale systemowego). Język wybiera
 * `useLanguage()` raz na żądanie (AppController według ciasteczka `lang`); domyślnie polski.
 */
final class PolishDate
{
    public const TIMEZONE = 'Europe/Warsaw';

    private const NAMES = [
        'pl' => [
            'days' => [1 => 'Poniedziałek', 'Wtorek', 'Środa', 'Czwartek', 'Piątek', 'Sobota', 'Niedziela'],
            'daysShort' => [1 => 'PN', 'WT', 'ŚR', 'CZ', 'PT', 'SO', 'ND'],
            'months' => [1 => 'Styczeń', 'Luty', 'Marzec', 'Kwiecień', 'Maj', 'Czerwiec', 'Lipiec', 'Sierpień', 'Wrzesień', 'Październik', 'Listopad', 'Grudzień'],
            'monthsGenitive' => [1 => 'stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'],
            'monthsLocative' => [1 => 'styczniu', 'lutym', 'marcu', 'kwietniu', 'maju', 'czerwcu', 'lipcu', 'sierpniu', 'wrześniu', 'październiku', 'listopadzie', 'grudniu'],
        ],
        'en' => [
            'days' => [1 => 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'],
            'daysShort' => [1 => 'MO', 'TU', 'WE', 'TH', 'FR', 'SA', 'SU'],
            'months' => [1 => 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
        ],
    ];

    private static string $language = 'pl';

    /**
     * Język nazw i opisów (`pl`|`en`); nieznany kod daje polski.
     */
    public static function useLanguage(string $language): void
    {
        self::$language = isset(self::NAMES[$language]) ? $language : 'pl';
    }

    public static function language(): string
    {
        return self::$language;
    }

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone(self::TIMEZONE));
    }

    public static function today(): DateTimeImmutable
    {
        return self::now()->setTime(0, 0);
    }

    /**
     * Parsuje datę `Y-m-d` (np. z parametru `?date=`); przy błędnej wartości zwraca null.
     */
    public static function parse(?string $value): ?DateTimeImmutable
    {
        if ($value === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone(self::TIMEZONE));
        $errors = DateTimeImmutable::getLastErrors();
        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        return $date;
    }

    public static function dayName(DateTimeImmutable $date): string
    {
        return self::NAMES[self::$language]['days'][(int) $date->format('N')];
    }

    public static function dayShort(DateTimeImmutable $date): string
    {
        return self::NAMES[self::$language]['daysShort'][(int) $date->format('N')];
    }

    public static function month(DateTimeImmutable $date): string
    {
        return self::NAMES[self::$language]['months'][(int) $date->format('n')];
    }

    /** Po polsku „maja” (4 maja), po angielsku sama nazwa miesiąca. */
    public static function monthGenitive(DateTimeImmutable $date): string
    {
        return self::NAMES[self::$language]['monthsGenitive'][(int) $date->format('n')] ?? self::month($date);
    }

    /** Po polsku „maju” (w maju), po angielsku sama nazwa miesiąca. */
    public static function monthLocative(DateTimeImmutable $date): string
    {
        return self::NAMES[self::$language]['monthsLocative'][(int) $date->format('n')] ?? self::month($date);
    }

    /** „4 maja”, „May 4” */
    public static function dayMonth(DateTimeImmutable $date): string
    {
        return self::$language === 'en'
            ? self::month($date) . ' ' . (int) $date->format('j')
            : (int) $date->format('j') . ' ' . self::monthGenitive($date);
    }

    /** „4 maja 2026”, „May 4, 2026” */
    public static function dayMonthYear(DateTimeImmutable $date): string
    {
        return self::dayMonth($date) . (self::$language === 'en' ? ', ' : ' ') . $date->format('Y');
    }

    /** „Niedziela, 4 maja”, „Sunday, May 4” */
    public static function full(DateTimeImmutable $date): string
    {
        return self::dayName($date) . ', ' . self::dayMonth($date);
    }

    /** Odmiana rzeczownika po liczbie: 1 zabieg, 2 zabiegi, 5 zabiegów. */
    public static function plural(int $count, string $one, string $few, string $many): string
    {
        if ($count === 1) {
            return $one;
        }

        $lastTwo = $count % 100;
        $last = $count % 10;

        return ($last >= 2 && $last <= 4 && ($lastTwo < 12 || $lastTwo > 14)) ? $few : $many;
    }

    /** „dziś”, „wczoraj”, „5 dni temu” (today, yesterday, 5 days ago) dla znacznika czasu z przeszłości. */
    public static function ago(int $timestamp): string
    {
        $then = self::now()->setTimestamp($timestamp)->setTime(0, 0);
        $days = (int) $then->diff(self::today())->days;

        if (self::$language === 'en') {
            return match (true) {
                $days <= 0 => 'today',
                $days === 1 => 'yesterday',
                default => $days . ' days ago',
            };
        }

        return match (true) {
            $days <= 0 => 'dziś',
            $days === 1 => 'wczoraj',
            default => $days . ' dni temu',
        };
    }

    /** „za 8 dni”, „jutro”, „dziś” (in 8 days, tomorrow, today) */
    public static function inDays(int $days): string
    {
        if (self::$language === 'en') {
            return match (true) {
                $days <= 0 => 'today',
                $days === 1 => 'tomorrow',
                default => 'in ' . $days . ' days',
            };
        }

        return match (true) {
            $days <= 0 => 'dziś',
            $days === 1 => 'jutro',
            default => 'za ' . $days . ' ' . self::plural($days, 'dzień', 'dni', 'dni'),
        };
    }
}
