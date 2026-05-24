<?php

declare(strict_types=1);

use LeaflowNet\Money\Exception\CurrencyMismatchException;
use LeaflowNet\Money\Exception\DivisionByZeroException;
use LeaflowNet\Money\Exception\InvalidCurrencyCodeException;
use LeaflowNet\Money\Exception\MoneyOverflowException;
use LeaflowNet\Money\Money;

it('从 micro 构造并暴露 micro 与 currency', function () {
    $m = Money::fromMicro(123_456_789, 'CNY');

    expect($m->micro)->toBe(123_456_789);
    expect($m->currency)->toBe('CNY');
});

it('从 cents 构造时换算为 micro', function () {
    $m = Money::fromCents(1234, 'usd');

    expect($m->micro)->toBe(1234 * 1_000_000);
    expect($m->currency)->toBe('USD');
});

it('从 major 构造时换算为 micro', function () {
    $m = Money::fromMajor(5, 'CNY');

    expect($m->micro)->toBe(5 * 100_000_000);
});

it('add 与 sub 操作保留 currency', function () {
    $a = Money::fromCents(100);
    $b = Money::fromCents(50);

    expect($a->add($b)->micro)->toBe(150 * 1_000_000);
    expect($a->sub($b)->micro)->toBe(50 * 1_000_000);
});

it('不同 currency 算术抛 CurrencyMismatchException', function () {
    $cny = Money::fromCents(100, 'CNY');
    $usd = Money::fromCents(100, 'USD');

    expect(fn () => $cny->add($usd))->toThrow(CurrencyMismatchException::class);
});

it('mul 与 mulRational 处理大数不溢出 int64', function () {
    $perSecond = Money::fromMicro(1_000);
    $secondsInMonth = 30 * 24 * 3600;

    $monthly = $perSecond->mul($secondsInMonth);
    expect($monthly->micro)->toBe(1_000 * $secondsInMonth);

    $rational = Money::fromMicro(100_000_000)->mulRational(7, 24);
    expect($rational->micro)->toBe(intdiv(100_000_000 * 7, 24));
});

it('toDisplayString 给两位小数', function () {
    expect(Money::fromCents(1234)->toDisplayString())->toBe('12.34');
    expect(Money::fromCents(-1234)->toDisplayString())->toBe('-12.34');
    expect(Money::zero()->toDisplayString())->toBe('0.00');
});

it('compare 与 equals 判断金额', function () {
    $a = Money::fromCents(100);
    $b = Money::fromCents(200);

    expect($a->compare($b))->toBe(-1);
    expect($b->compare($a))->toBe(1);
    expect($a->equals(Money::fromCents(100)))->toBeTrue();
});

it('非法 currency 抛 InvalidCurrencyCodeException', function () {
    expect(fn () => Money::fromMicro(0, 'CN'))->toThrow(InvalidCurrencyCodeException::class);
    expect(fn () => Money::fromMicro(0, 'cny1'))->toThrow(InvalidCurrencyCodeException::class);
});

it('add 在结果溢出 int64 时抛 MoneyOverflowException', function () {
    $a = Money::fromMicro(PHP_INT_MAX, 'CNY');
    $b = Money::fromMicro(1, 'CNY');

    expect(fn () => $a->add($b))->toThrow(MoneyOverflowException::class);
});

it('sub 在结果低于 int64 下限时抛 MoneyOverflowException', function () {
    $a = Money::fromMicro(PHP_INT_MIN, 'CNY');
    $b = Money::fromMicro(1, 'CNY');

    expect(fn () => $a->sub($b))->toThrow(MoneyOverflowException::class);
});

it('mulRational 除数 0 时抛 DivisionByZeroException', function () {
    $m = Money::fromCents(100);

    expect(fn () => $m->mulRational(1, 0))->toThrow(DivisionByZeroException::class);
});

it('divFloor 除数 0 时抛 DivisionByZeroException', function () {
    $m = Money::fromCents(100);

    expect(fn () => $m->divFloor(0))->toThrow(DivisionByZeroException::class);
});
