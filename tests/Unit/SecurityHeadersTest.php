<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\SecurityHeaders;
use Tests\TestCase;

final class SecurityHeadersTest extends TestCase
{
    /**
     * @return array<string, list<string>> dyrektywa => źródła
     */
    private static function directives(): array
    {
        $directives = [];
        foreach (explode('; ', SecurityHeaders::policy()) as $part) {
            $sources = explode(' ', $part);
            $directives[array_shift($sources)] = $sources;
        }

        return $directives;
    }

    public function testNonceIsRandomBase64AndStableWithinRequest(): void
    {
        $nonce = SecurityHeaders::nonce();

        $this->assertMatches('~^[A-Za-z0-9+/]{22}==$~', $nonce, '16 bajtów w base64');
        $this->assertSame(16, strlen(base64_decode($nonce, true) ?: ''));
        $this->assertSame($nonce, SecurityHeaders::nonce());
    }

    public function testScriptSrcAllowsOnlySelfAndNonce(): void
    {
        $script = self::directives()['script-src'];

        $this->assertSame(["'self'", "'nonce-" . SecurityHeaders::nonce() . "'"], $script);
        $this->assertNotContains("'unsafe-inline'", $script);
        $this->assertNotContains("'unsafe-eval'", $script);
        $this->assertNotContains('*', $script);
    }

    public function testFramesAndEmbeddingAreRestricted(): void
    {
        $directives = self::directives();

        $this->assertSame(['https://www.openstreetmap.org'], $directives['frame-src']);
        $this->assertSame(["'none'"], $directives['frame-ancestors']);
        $this->assertSame(["'none'"], $directives['object-src']);
        $this->assertSame(["'self'"], $directives['default-src']);
    }

    public function testInlineStylesOnlyAsAttributes(): void
    {
        $directives = self::directives();

        $this->assertSame(["'unsafe-inline'"], $directives['style-src-attr']);
        $this->assertNotContains("'unsafe-inline'", $directives['style-src']);
    }
}
