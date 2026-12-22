<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\ProfileInput;
use App\Service\Translator;
use Tests\TestCase;

final class ProfileInputTest extends TestCase
{
    /**
     * @param array<string, mixed> $post
     * @return array{data: array<string, mixed>, errors: array<string, string>, since: string}
     */
    private static function parse(array $post = []): array
    {
        return ProfileInput::parse($post + ['name' => 'Jan', 'level' => 'enthusiast'], new Translator(), 2026);
    }

    public function testOptionalFieldsMayBeEmpty(): void
    {
        $result = self::parse();

        $this->assertSame([], $result['errors']);
        $this->assertSame('', $result['data']['location']);
        $this->assertNull($result['data']['bonsaiSince']);
        $this->assertSame([], $result['data']['species']);
    }

    public function testTextIsCleaned(): void
    {
        $data = self::parse(['location' => "  Nowy \t Targ ", 'bio' => "Pierwszy\r\n\r\n\r\n\r\ndrugi\x00 \xFF"])['data'];

        $this->assertSame('Nowy Targ', $data['location']);
        $this->assertSame("Pierwszy\n\ndrugi ?", $data['bio']);
    }

    public function testLimitsCountCharactersNotBytes(): void
    {
        $this->assertSame([], self::parse(['location' => str_repeat('ż', 60), 'bio' => str_repeat('ą', 300)])['errors']);
        $this->assertSame(['location', 'bio'], array_keys(self::parse(['location' => str_repeat('ż', 61), 'bio' => str_repeat('ą', 301)])['errors']));
    }

    public function testYearRange(): void
    {
        $this->assertSame(1950, self::parse(['since' => '1950'])['data']['bonsaiSince']);
        $this->assertSame(2026, self::parse(['since' => '2026'])['data']['bonsaiSince']);
        foreach (['1949', '2027', '18', '-201', '2018.5', 'dawno'] as $year) {
            $result = self::parse(['since' => $year]);
            $this->assertSame(['since'], array_keys($result['errors']), $year);
            $this->assertSame($year, $result['since']);
        }
    }

    public function testProfileIsHiddenUnlessChecked(): void
    {
        $this->assertFalse(self::parse()['data']['isPublic']);
        $this->assertFalse(self::parse(['public' => ['1']])['data']['isPublic']);
        $this->assertTrue(self::parse(['public' => '1'])['data']['isPublic']);
    }

    public function testUnknownValuesAreRejected(): void
    {
        $this->assertSame(['name', 'level'], array_keys(self::parse(['name' => ['x'], 'level' => 'guru'])['errors']));
        $this->assertSame(['acer'], self::parse(['species' => ['acer', 'dąb', ['pinus']]])['data']['species']);
    }
}
