<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\ByteRange;
use Tests\TestCase;

final class ByteRangeTest extends TestCase
{
    private const SIZE = 1000;

    public function testWithoutHeaderReturnsWholeFile(): void
    {
        $this->assertSame([0, 999], ByteRange::parse('', self::SIZE));
    }

    public function testClosedRange(): void
    {
        $this->assertSame([0, 99], ByteRange::parse('bytes=0-99', self::SIZE));
        $this->assertSame([200, 200], ByteRange::parse('bytes=200-200', self::SIZE));
    }

    public function testEndBeyondFileIsClampedToLastByte(): void
    {
        $this->assertSame([900, 999], ByteRange::parse('bytes=900-5000', self::SIZE));
    }

    public function testOpenEndedRangeRunsToEndOfFile(): void
    {
        $this->assertSame([500, 999], ByteRange::parse('bytes=500-', self::SIZE));
    }

    public function testSuffixRangeReturnsLastBytes(): void
    {
        $this->assertSame([800, 999], ByteRange::parse('bytes=-200', self::SIZE));
    }

    public function testSuffixLongerThanFileReturnsWholeFile(): void
    {
        $this->assertSame([0, 999], ByteRange::parse('bytes=-5000', self::SIZE));
    }

    public function testRangeOutsideFileIsUnsatisfiable(): void
    {
        $this->assertNull(ByteRange::parse('bytes=1000-', self::SIZE), 'start równy rozmiarowi');
        $this->assertNull(ByteRange::parse('bytes=1000-1200', self::SIZE), 'cały przedział za końcem pliku');
        $this->assertNull(ByteRange::parse('bytes=50-10', self::SIZE), 'start za końcem przedziału');
        $this->assertNull(ByteRange::parse('bytes=-0', self::SIZE), 'pusty sufiks');
    }

    public function testMalformedHeaderFallsBackToWholeFile(): void
    {
        foreach (['bytes=abc', 'items=0-10', 'bytes=-', 'bytes=0-10,20-30', 'bytes= 0-10'] as $header) {
            $this->assertSame([0, 999], ByteRange::parse($header, self::SIZE), $header);
        }
    }
}
