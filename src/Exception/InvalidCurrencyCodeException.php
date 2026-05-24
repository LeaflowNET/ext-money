<?php

declare(strict_types=1);

namespace LeaflowNet\Money\Exception;

use DomainException;

/**
 * Thrown when a string passed as a currency code does not match the ISO-4217
 * three uppercase letter format (e.g. "CN", "cny1", "Yen").
 */
final class InvalidCurrencyCodeException extends DomainException
{
    public function __construct(string $code)
    {
        parent::__construct("Invalid currency code: {$code}");
    }
}
