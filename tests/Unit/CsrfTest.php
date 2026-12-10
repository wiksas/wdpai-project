<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Service\Csrf;
use App\Service\Session;
use Tests\TestCase;

final class CsrfTest extends TestCase
{
    private Csrf $csrf;

    public function setUp(): void
    {
        $_SESSION = [];
        $this->csrf = new Csrf(new Session());
    }

    public function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testTokenIsGeneratedOnceAndStoredInSession(): void
    {
        $token = $this->csrf->token();

        $this->assertMatches('/^[0-9a-f]{64}$/', $token);
        $this->assertSame($token, $this->csrf->token());
        $this->assertSame($token, $_SESSION['csrf_token']);
    }

    public function testValidTokenIsAccepted(): void
    {
        $token = $this->csrf->token();

        $this->assertTrue($this->csrf->isValid($token));
        $this->assertTrue((new Csrf(new Session()))->isValid($token), 'ten sam token w kolejnym żądaniu tej sesji');
    }

    public function testMissingOrWrongTokenIsRejected(): void
    {
        $token = $this->csrf->token();

        $this->assertFalse($this->csrf->isValid(null));
        $this->assertFalse($this->csrf->isValid(''));
        $this->assertFalse($this->csrf->isValid(strtoupper($token)));
        $this->assertFalse($this->csrf->isValid(substr($token, 0, 63)));
        $this->assertFalse($this->csrf->isValid(str_repeat('0', 64)));
    }

    public function testTokenFromAnotherSessionIsRejected(): void
    {
        $foreign = $this->csrf->token();
        $_SESSION = [];

        $this->assertFalse($this->csrf->isValid($foreign));
        $this->assertNotSame($foreign, $this->csrf->token());
    }

    public function testRotateInvalidatesPreviousToken(): void
    {
        $old = $this->csrf->token();
        $new = $this->csrf->rotate();

        $this->assertNotSame($old, $new);
        $this->assertFalse($this->csrf->isValid($old));
        $this->assertTrue($this->csrf->isValid($new));
    }
}
