<?php

declare(strict_types=1);

use Broken\Core\ValidationException;
use Broken\Core\Validator;

test('validator: slug accepts and rejects', function () {
    assert_equal('anarchy-plus', Validator::slug('Anarchy-Plus'));
    assert_throws(ValidationException::class, fn () => Validator::slug('Invalid Slug!'), 'space rejected');
    assert_throws(ValidationException::class, fn () => Validator::slug('a'), 'too short rejected');
});

test('validator: int bounds', function () {
    assert_equal(5, Validator::int('5', 1, 10));
    assert_throws(ValidationException::class, fn () => Validator::int(11, 1, 10));
    assert_throws(ValidationException::class, fn () => Validator::int('abc', 1, 10));
    assert_true(Validator::nullableInt('', 1, 10) === null);
});

test('validator: url accepts internal and https, rejects scripts', function () {
    assert_equal('/support', Validator::url('/support'));
    assert_equal('https://krai.network', Validator::url('https://krai.network'));
    assert_throws(ValidationException::class, fn () => Validator::url('javascript:alert(1)'));
    assert_throws(ValidationException::class, fn () => Validator::url('//evil.example'));
});

test('validator: enum and boolean', function () {
    assert_equal('draft', Validator::enum('draft', ['draft', 'published']));
    assert_throws(ValidationException::class, fn () => Validator::enum('nope', ['draft']));
    assert_true(Validator::boolean('1'));
    assert_true(Validator::boolean(true));
    assert_true(!Validator::boolean('0'));
});

test('validator: string list trims, filters and caps', function () {
    $list = Validator::stringList([' a ', '', 'b', 'c'], 2, 10);
    assert_equal(['a', 'b'], $list);
});

test('validator: int list dedupes and caps', function () {
    assert_equal([1, 2, 3], Validator::intList([1, 2, 2, 3, 4], 1, 100, 3));
});
