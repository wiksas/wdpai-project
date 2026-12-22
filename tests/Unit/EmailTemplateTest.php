<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\EmailTemplate;
use Tests\TestCase;

final class EmailTemplateTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private static function tree(string $name = 'Momiji', int $moisture = 28): array
    {
        return ['id' => 2, 'name' => $name, 'statusLabel' => 'Wymaga działania', 'moisture' => $moisture];
    }

    public function testVerificationHasLinkInBothVersions(): void
    {
        $link = 'https://example.com/verify-email?token=abc';
        $mail = EmailTemplate::verification('Jan', 'jan.k', $link);

        $this->assertStringContains($link, $mail['text']);
        $this->assertStringContains('href="' . $link . '"', $mail['html']);
        $this->assertStringContains('jan.k', $mail['html']);
    }

    public function testWateringListsTreesWithMoisture(): void
    {
        $mail = EmailTemplate::watering('Jan', [self::tree(), self::tree('Zelkova', 18)], 'https://example.com');

        $this->assertStringContains('2 drzewka czekają dziś na wodę', $mail['html']);
        $this->assertStringContains('- Zelkova: Wymaga działania, wilgotność podłoża 18%', $mail['text']);
        $this->assertStringContains('href="https://example.com/collection/2"', $mail['html']);
    }

    public function testWateringInflectsTreeCount(): void
    {
        $this->assertStringContains('1 drzewko czeka dziś', EmailTemplate::watering('Jan', [self::tree()], '')['text']);
        $this->assertStringContains('5 drzewek czeka dziś', EmailTemplate::watering('Jan', array_fill(0, 5, self::tree()), '')['text']);
    }

    public function testUserTextIsEscaped(): void
    {
        $evil = '<img src=x onerror=alert(1)>';

        $this->assertStringNotContains($evil, EmailTemplate::verification($evil, $evil, 'https://example.com')['html']);
        $this->assertStringNotContains($evil, EmailTemplate::watering($evil, [self::tree($evil)], 'https://example.com')['html']);
    }

    public function testBarHasNoEmptySegmentAtLimits(): void
    {
        foreach ([0, 100] as $moisture) {
            $this->assertStringNotContains('width="0%"', EmailTemplate::watering('Jan', [self::tree('Momiji', $moisture)], '')['html']);
        }
    }

    public function testInlineImagesExist(): void
    {
        foreach (EmailTemplate::INLINE_IMAGES as $id => $path) {
            $this->assertTrue(is_file($path), $path);
            $this->assertStringContains('cid:' . $id, EmailTemplate::verification('Jan', 'jan', 'https://example.com')['html']);
        }
    }
}
