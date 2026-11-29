<?php

use Beebmx\KirbyEnum\Fields\EnumField;
use Kirby\Form\Field;
use Kirby\Form\Form;
use Tests\Fixtures\App\Enums\Status;

beforeEach(function () {
    App();
});

it('registers the enum field class', function () {
    expect(Field::resolve('enum'))->toBe(EnumField::class);
});

it('exports the component and the enum options', function (string $as) {
    $props = enumField([
        'enum' => Status::class,
        'as' => $as,
        'label' => 'Status',
    ])->toArray();

    expect($props['type'])->toBe('enum')
        ->and($props['field'])->toBe('k-'.$as.'-field')
        ->and($props['label'])->toBe('Status')
        ->and(array_column($props['options'], 'value'))->toBe(['draft', 'published', 'archived']);
})->with(['select', 'radio', 'toggles', 'checkboxes', 'multiselect', 'tags']);

it('uses select as default and for unknown types', function (?string $as) {
    expect(enumField(['enum' => Status::class, 'as' => $as])->toArray()['field'])
        ->toBe('k-select-field');
})->with([null, 'unknown']);

it('guess the field type without case sensitivity', function () {
    expect(enumField(['enum' => Status::class, 'as' => 'RADIO'])->toArray()['field'])
        ->toBe('k-radio-field');
});

it('stores and fills values like the selected field', function (string $as, string $stored, string|array $value) {
    $form = new Form(fields: [
        'status' => ['type' => 'enum', 'enum' => Status::class, 'as' => $as],
    ]);

    $form->fill(['status' => $stored]);
    expect($form->toFormValues()['status'])->toBe($value);

    $form->submit(['status' => $value]);
    expect($form->toStoredValues()['status'])->toBe($stored);
})->with([
    ['select', 'published', 'published'],
    ['radio', 'published', 'published'],
    ['toggles', 'published', 'published'],
    ['checkboxes', 'draft, published', ['draft', 'published']],
    ['multiselect', 'draft, published', ['draft', 'published']],
    ['tags', 'draft, published', ['draft', 'published']],
]);

it('validates like the selected field', function () {
    $field = enumField([
        'enum' => Status::class,
        'as' => 'multiselect',
        'max' => 1,
        'required' => true,
        'value' => ['draft', 'published'],
    ]);

    expect($field->errors())->toHaveKey('max');

    $field->fill(['invalid']);
    expect($field->errors())->toHaveKey('accepted');

    $field->fill([]);
    expect($field->errors())->toHaveKey('required');
});

it('only accepts enum cases as tags', function () {
    $field = enumField(['enum' => Status::class, 'as' => 'tags']);

    expect($field->props()['accept'])->toBe('options');

    $field->fill(['draft', 'invalid']);
    expect($field->errors())->toHaveKey('accepted');
});

it('keeps the accept setting of the tags field', function () {
    $field = enumField(['enum' => Status::class, 'as' => 'tags', 'accept' => 'all']);

    expect($field->props()['accept'])->toBe('all');
});

it('works inside structure and object fields', function (string $type) {
    $form = new Form(fields: [
        'entries' => [
            'type' => $type,
            'fields' => ['state' => ['type' => 'enum', 'enum' => Status::class]],
        ],
    ]);

    $value = $type === 'structure' ? [['state' => 'published']] : ['state' => 'published'];

    $form->fill(['entries' => $value]);

    expect($form->toFormValues()['entries'])->toBe($value)
        ->and($form->fields()->get('entries')->props()['fields']['state']['options'])->toHaveCount(3);
})->with(['structure', 'object']);
