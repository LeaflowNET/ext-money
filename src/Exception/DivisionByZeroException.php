<?php

declare(strict_types=1);

namespace LeaflowNet\Money\Exception;

use DomainException;

/**
 * Thrown when a Money divisor or rational denominator is zero.
 *
 * Inherits from \DomainException rather than the PHP-native
 * \DivisionByZeroError because the latter is an Error (not Exception) and is
 * awkward to catch in business code. This stays in the standard \Throwable /
 * \Exception hierarchy.
 */
final class DivisionByZeroException extends DomainException
{
    public function __construct(string $operation)
    {
        parent::__construct("Division by zero in Money::{$operation}");
    }
}
