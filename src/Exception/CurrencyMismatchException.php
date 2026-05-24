<?php

declare(strict_types=1);

namespace LeaflowNet\Money\Exception;

use DomainException;

final class CurrencyMismatchException extends DomainException
{
    public function __construct(string $a, string $b)
    {
        parent::__construct("Currency mismatch: {$a} vs {$b}");
    }
}
