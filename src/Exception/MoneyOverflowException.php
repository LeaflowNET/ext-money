<?php

declare(strict_types=1);

namespace LeaflowNet\Money\Exception;

use OverflowException;

/**
 * Thrown when an arithmetic result would exceed signed int64 (PHP_INT_MIN ..
 * PHP_INT_MAX) micro-units.
 *
 * Inherits from \OverflowException (which is itself \RuntimeException),
 * matching the PHP SPL convention for "value too large to represent".
 */
final class MoneyOverflowException extends OverflowException
{
    public function __construct(string $value)
    {
        parent::__construct("Money overflow: {$value}");
    }
}
