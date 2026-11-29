<?php

use Beebmx\KirbyEnum\Actions\GetEnumOptions;

beforeEach(function () {
    App();
});

describe('string', function () {
    it('wont throw an exception', function () {
        enumField([
            'enum' => 'Tests\Fixtures\App\Enums\Status',
        ]);
    })->throwsNoExceptions();

    it('returns an array of options', function () {
        expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\Status'))
            ->toBeArray()
            ->toHaveCount(3);
    });

    it('returns key value as string', function () {
        expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\Status'))
            ->each(
                fn ($item) => expect($item->value['value'])
                    ->not->toBeNull()
                    ->toBeString()
                    ->toBeIn(['draft', 'published', 'archived'])
            );
    });
});

describe('int', function () {
    it('wont throw an exception', function () {
        enumField([
            'enum' => 'Tests\Fixtures\App\Enums\StatusInt',
        ]);
    })->throwsNoExceptions();

    it('returns an array of options', function () {
        expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\StatusInt'))
            ->toBeArray()
            ->toHaveCount(3);
    });

    it('returns key value as int', function () {
        expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\StatusInt'))
            ->each(
                fn ($item) => expect($item->value['value'])
                    ->not->toBeNull()
                    ->toBeString()
                    ->toBeIn(['0', '1', '2'])
            );
    });
});

describe('plain', function () {
    it('wont throw an exception', function () {
        enumField([
            'enum' => 'Tests\Fixtures\App\Enums\StatusPlain',
        ]);
    })->throwsNoExceptions();

    it('returns an array of options', function () {
        expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\StatusPlain'))
            ->toBeArray()
            ->toHaveCount(3);
    });

    it('returns key value as string', function () {
        expect((new GetEnumOptions)('Tests\Fixtures\App\Enums\StatusPlain'))
            ->each(
                fn ($item) => expect($item->value['value'])
                    ->not->toBeNull()
                    ->toBeString()
                    ->toBeIn(['Draft', 'Published', 'Archived'])
            );
    });
});
