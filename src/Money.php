<?php

declare(strict_types=1);

namespace LeaflowNet\Money;

use BcMath\Number;
use LeaflowNet\Money\Exception\CurrencyMismatchException;
use LeaflowNet\Money\Exception\DivisionByZeroException;
use LeaflowNet\Money\Exception\InvalidCurrencyCodeException;
use LeaflowNet\Money\Exception\MoneyOverflowException;

/**
 * Immutable monetary value object with 10^-8 micro precision.
 *
 * Internal representation: signed integer micro-units, where 1 unit = 10^-8 of
 * the major currency unit (1 CNY = 10^8 micro). This precision matches the
 * internal accounting used by major cloud vendors and lets us multiply per-second
 * rates by per-month durations without losing precision. The display layer
 * floors micro-units down to cents (10^-2 of the major unit).
 *
 * All arithmetic (add / sub / mul / mulRational / divFloor) goes through
 * PHP 8.4+ BcMath\Number arbitrary-precision arithmetic with explicit int64
 * overflow guards — no silent precision loss, no float fallback. Errors are
 * surfaced as semantically distinct exceptions:
 *
 *   CurrencyMismatchException       cross-currency arithmetic
 *   InvalidCurrencyCodeException    malformed ISO-4217 code
 *   MoneyOverflowException          result exceeds int64
 *   DivisionByZeroException         zero divisor / denominator
 *
 * Invariants:
 *  - micro is a 64-bit signed integer
 *  - currency is an ISO-4217 style 3-letter code, always upper-case
 *  - arithmetic between Money instances requires matching currency
 *  - no floating-point is ever accepted or produced internally
 */
final class Money
{
    private const int MICRO_PER_CENT = 1_000_000;

    private const int MICRO_PER_UNIT = 100_000_000;

    private function __construct(
        public readonly int $micro,
        public readonly string $currency,
    ) {}

    public static function fromMicro(int $micro, string $currency = 'CNY'): self
    {
        return new self($micro, self::normalizeCurrency($currency));
    }

    public static function fromCents(int $cents, string $currency = 'CNY'): self
    {
        return new self($cents * self::MICRO_PER_CENT, self::normalizeCurrency($currency));
    }

    public static function fromMajor(int $major, string $currency = 'CNY'): self
    {
        return new self($major * self::MICRO_PER_UNIT, self::normalizeCurrency($currency));
    }

    public static function zero(string $currency = 'CNY'): self
    {
        return new self(0, self::normalizeCurrency($currency));
    }

    public function add(self $other): self
    {
        $this->assertSameCurrency($other);

        $sum = (new Number($this->micro))->add(new Number($other->micro));

        return new self(self::toInt($sum), $this->currency);
    }

    public function sub(self $other): self
    {
        $this->assertSameCurrency($other);

        $diff = (new Number($this->micro))->sub(new Number($other->micro));

        return new self(self::toInt($diff), $this->currency);
    }

    public function mul(int $factor): self
    {
        $product = (new Number($this->micro))->mul(new Number($factor));

        return new self(self::toInt($product), $this->currency);
    }

    /**
     * Multiply by a rational num/den and floor the result toward negative
     * infinity. Used for "price per second * elapsed seconds / 3600" style
     * conversions where neither operand fits in int after multiplication.
     */
    public function mulRational(int $num, int $den): self
    {
        if ($den === 0) {
            throw new DivisionByZeroException('mulRational');
        }

        $product = (new Number($this->micro))->mul(new Number($num));
        $quotient = self::floorDiv($product, new Number($den));

        return new self(self::toInt($quotient), $this->currency);
    }

    public function divFloor(int $divisor): self
    {
        if ($divisor === 0) {
            throw new DivisionByZeroException('divFloor');
        }

        $quotient = self::floorDiv(new Number($this->micro), new Number($divisor));

        return new self(self::toInt($quotient), $this->currency);
    }

    /** Floor micro-units to whole display cents (10^-2 of the major unit). */
    public function toDisplayCents(): int
    {
        $cents = self::floorDiv(new Number($this->micro), new Number(self::MICRO_PER_CENT));

        return self::toInt($cents);
    }

    /** Render as a decimal string with two fractional digits, e.g. "12.34". */
    public function toDisplayString(): string
    {
        $cents = $this->toDisplayCents();
        $negative = $cents < 0;
        $abs = $negative ? -$cents : $cents;
        $major = intdiv($abs, 100);
        $minor = $abs % 100;
        $sign = $negative ? '-' : '';

        return sprintf('%s%d.%02d', $sign, $major, $minor);
    }

    public function isNegative(): bool
    {
        return $this->micro < 0;
    }

    public function isZero(): bool
    {
        return $this->micro === 0;
    }

    public function compare(self $other): int
    {
        $this->assertSameCurrency($other);

        return $this->micro <=> $other->micro;
    }

    public function equals(self $other): bool
    {
        return $this->currency === $other->currency && $this->micro === $other->micro;
    }

    private function assertSameCurrency(self $other): void
    {
        if ($this->currency !== $other->currency) {
            throw new CurrencyMismatchException($this->currency, $other->currency);
        }
    }

    private static function normalizeCurrency(string $currency): string
    {
        $upper = strtoupper($currency);
        if (preg_match('/^[A-Z]{3}$/', $upper) !== 1) {
            throw new InvalidCurrencyCodeException($currency);
        }

        return $upper;
    }

    /**
     * Convert a BcMath\Number to int with an explicit signed int64 range
     * check. Throws MoneyOverflowException if the value would not fit.
     *
     * Centralises the only place in this class where a Number value crosses
     * into a native PHP int — every arithmetic method routes its final
     * result through here so we never silently lose precision via implicit
     * string → int casts.
     */
    private static function toInt(Number $value): int
    {
        if ($value->compare(new Number((string) PHP_INT_MAX)) === 1
            || $value->compare(new Number((string) PHP_INT_MIN)) === -1) {
            throw new MoneyOverflowException((string) $value);
        }

        return intval((string) $value, 10);
    }

    /**
     * Integer division that floors toward negative infinity (Python // and
     * Math.floor semantics). Number::div truncates toward zero which would
     * silently bias negative balances upward at cent boundaries.
     */
    private static function floorDiv(Number $numerator, Number $denominator): Number
    {
        $quotient = $numerator->div($denominator, 0);
        $remainder = $numerator->mod($denominator);

        $zero = new Number(0);
        if ($remainder->compare($zero) === 0) {
            return $quotient;
        }

        $numNegative = $numerator->compare($zero) === -1;
        $denNegative = $denominator->compare($zero) === -1;

        if ($numNegative !== $denNegative) {
            return $quotient->sub(new Number(1));
        }

        return $quotient;
    }
}
