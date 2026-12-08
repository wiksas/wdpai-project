<?php

declare(strict_types=1);

namespace App\Service;

/** Odrzucona akcja administratora: komunikat dla użytkownika i status HTTP (404, 409, 422). */
final class AdminActionException extends \RuntimeException
{
    public function __construct(string $message, public readonly int $status)
    {
        parent::__construct($message);
    }
}
