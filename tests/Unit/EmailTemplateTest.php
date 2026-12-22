<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\EmailTemplate;
use App\Service\Translator;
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
        // Odstępy przycisku należą do linku: inaczej klika się tylko sam napis.
        $this->assertStringContains('href="' . $link . '" style="display:inline-block;padding:', $mail['html']);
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

    public function testPolishPluralCategories(): void
    {
        $counts = ['one' => [1], 'few' => [2, 3, 4, 22, 34, 104], 'many' => [0, 5, 9, 11, 12, 13, 14, 20, 21, 25, 101, 112, 114]];
        foreach ($counts as $category => $numbers) {
            foreach ($numbers as $count) {
                $this->assertSame($category, Translator::pluralCategory('pl', $count), (string) $count);
            }
        }
    }

    public function testEnglishMailsHaveNoPolishText(): void
    {
        $english = new Translator('en');
        $tree = ['statusLabel' => 'Needs action'] + self::tree();
        $verification = EmailTemplate::verification('Jan', 'jan.k', 'https://example.com/verify-email?token=abc', $english);
        $one = EmailTemplate::watering('Jan', [$tree], 'https://example.com', $english);
        $two = EmailTemplate::watering('Jan', [$tree, $tree], 'https://example.com', $english);

        $this->assertStringContains('Confirm your email', $verification['subject']);
        $this->assertStringContains('<html lang="en">', $verification['html']);
        $this->assertStringContains('1 tree needs water today', $one['text']);
        $this->assertStringContains('2 trees need water today', $two['html']);
        foreach ([$verification, $one, $two] as $mail) {
            $this->assertSame(0, preg_match('/[ąćęłńóśźż]|\bemail\.\w+\./iu', implode(' ', $mail)));
        }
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
