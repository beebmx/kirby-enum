<?php

use Beebmx\KirbyEnum\Exceptions\InvalidEnumException;
use Beebmx\KirbyEnum\Exceptions\InvalidEnumMethodException;

beforeEach(function () {
    App();
});

it('throws an error if an invalid enum is set', function () {
    enumField([
        'enum' => 'Tests\Fixtures\App\Enums\Invalid',
    ]);
})->throws(InvalidEnumException::class);

it('throws an error if an invalid enum is set with a method', function () {
    enumField([
        'enum' => 'Tests\Fixtures\App\Enums\Status::invalid',
    ]);
})->throws(InvalidEnumMethodException::class);
