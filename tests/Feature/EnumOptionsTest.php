<?php

use Beebmx\KirbyEnum\Actions\GetEnumOptions;

beforeEach(function () {
    App();
});

it('wont throw an error with a valid enum', function () {
    enumField([
        'enum' => 'Tests\Fixtures\App\Enums\Status',
    ]);
})->throwsNoExceptions();

it('returns an array of options formated', function () {
    expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\Status'))
        ->toBeArray()
        ->toHaveCount(3);
});

it('can default cases method to retrieve enum options', function () {
    expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\Status::cases'))
        ->toBeArray()
        ->toHaveCount(3);
});

it('can call a static method to retrieve enum options', function () {
    expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\Status::published'))
        ->toBeArray()
        ->toHaveCount(2);
});

it('can call a static method with parentheses to retrieve enum options', function () {
    expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\Status::published()'))
        ->toBeArray()
        ->toHaveCount(2);
});

it('returns a valid options for fields', function () {
    expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\Status'))
        ->each
        ->toHaveKeys(['value', 'text']);
});

it('can implements HasLabel to transform output', function () {
    expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\Network'))
        ->each(
            fn ($item) => expect($item->value['text'])->toStartWith('Network')
        );
});
