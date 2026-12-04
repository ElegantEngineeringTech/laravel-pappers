<?php

declare(strict_types=1);
use Elegantly\Pappers\Rules\ValidLuhnSirenNumber;

it('checks that a SIREN number respects the Luhn algorithm', function (string $siren, bool $expected) {

    expect(
        ValidLuhnSirenNumber::check($siren)
    )->toBe($expected);

})->with([
    ['897962361', true],
    ['939507851', true],
    ['939507752', true],
    ['123456789', false],
    ['000000000', false], // edge case
    ['939507753', false],
    ['897962362', false],
    ['897862361', false],
    ['abcdefghi', false],
    ['8979623612', false],
    ['0897962361', false],
    // numeric strings that are not only digits
    ['-12345678', false],
    ['+12345678', false],
    ['1.2345678', false],
    [' 12345678', false],
    ['1e3456789', false],
]);

it('computes the checksum of an int like the checksum of its digits', function (int $value) {
    expect(ValidLuhnSirenNumber::checksum($value))->toBe(ValidLuhnSirenNumber::checksum((string) $value));
})->with([5, 50, 255, 12345678]);

it('refuses to compute the checksum of non-digits', function (int|string $value) {
    ValidLuhnSirenNumber::checksum($value);
})->with(['-1234567', '1.234567', -5])->throws(InvalidArgumentException::class);
