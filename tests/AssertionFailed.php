<?php

declare(strict_types=1);

namespace Tests;

use RuntimeException;

/** Niespełniona asercja: runner liczy ją jako FAIL (każdy inny wyjątek to ERROR). */
final class AssertionFailed extends RuntimeException
{
}
