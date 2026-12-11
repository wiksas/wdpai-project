<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\PolishDate;
use Tests\TestCase;

final class PolishDateTest extends TestCase
{
    public function tearDown(): void
    {
        PolishDate::useLanguage('pl');
    }

    public function testPluralUsesSingularOnlyForOne(): void
    {
        $this->assertSame('rok', PolishDate::plural(1, 'rok', 'lata', 'lat'));
        $this->assertSame('lat', PolishDate::plural(21, 'rok', 'lata', 'lat'), '21 lat, nie 21 rok');
        $this->assertSame('lat', PolishDate::plural(101, 'rok', 'lata', 'lat'));
    }

    public function testPluralFewForEndingsTwoToFour(): void
    {
        foreach ([2, 3, 4, 22, 34, 104] as $count) {
            $this->assertSame('lata', PolishDate::plural($count, 'rok', 'lata', 'lat'), (string) $count);
        }
    }

    public function testPluralManyForZeroTeensAndOtherEndings(): void
    {
        foreach ([0, 5, 9, 11, 12, 13, 14, 20, 25, 112, 114] as $count) {
            $this->assertSame('lat', PolishDate::plural($count, 'rok', 'lata', 'lat'), (string) $count);
        }
    }

    public function testParseAcceptsCalendarDate(): void
    {
        $date = PolishDate::parse('2026-05-04');

        $this->assertSame('2026-05-04 00:00', $date?->format('Y-m-d H:i'));
        $this->assertSame(PolishDate::TIMEZONE, $date?->getTimezone()->getName());
    }

    public function testParseRejectsInvalidDates(): void
    {
        foreach ([null, '', '2026-02-30', '2026-13-01', '04-05-2026', '2026-5-4', '2026-05-04x'] as $value) {
            $this->assertNull(PolishDate::parse($value), var_export($value, true));
        }
    }

    public function testFormatsDatesInPolishByDefault(): void
    {
        $date = PolishDate::parse('2026-05-03');

        $this->assertSame('Niedziela, 3 maja', PolishDate::full($date));
        $this->assertSame('3 maja 2026', PolishDate::dayMonthYear($date));
        $this->assertSame('ND', PolishDate::dayShort($date));
        $this->assertSame('maju', PolishDate::monthLocative($date));
        $this->assertSame('za 8 dni', PolishDate::inDays(8));
    }

    public function testFormatsDatesInEnglish(): void
    {
        PolishDate::useLanguage('en');
        $date = PolishDate::parse('2026-05-03');

        $this->assertSame('Sunday, May 3', PolishDate::full($date));
        $this->assertSame('May 3, 2026', PolishDate::dayMonthYear($date));
        $this->assertSame('SU', PolishDate::dayShort($date));
        $this->assertSame('May', PolishDate::monthGenitive($date));
        $this->assertSame('May', PolishDate::monthLocative($date));
        $this->assertSame('in 8 days', PolishDate::inDays(8));
        $this->assertSame('tomorrow', PolishDate::inDays(1));
        $this->assertSame('yesterday', PolishDate::ago(PolishDate::today()->modify('-1 day')->getTimestamp()));
        $this->assertSame('3 days ago', PolishDate::ago(PolishDate::today()->modify('-3 days')->getTimestamp()));
    }

    public function testUnknownLanguageFallsBackToPolish(): void
    {
        PolishDate::useLanguage('de');

        $this->assertSame('pl', PolishDate::language());
        $this->assertSame('jutro', PolishDate::inDays(1));
    }
}
