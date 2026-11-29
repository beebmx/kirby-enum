<?php

use Beebmx\KirbyEnum\Actions\FieldToEnum;
use Beebmx\KirbyEnum\Actions\FieldToEnumCases;
use Kirby\Content\Field;

return [
    'toCase' => fn (Field $field) => (new FieldToEnum)($field),
    'toCases' => fn (Field $field) => (new FieldToEnumCases)($field),

    // Aliases kept for compatibility with 2.0.0
    'toEnumCase' => fn (Field $field) => $field->toCase(),
    'toEnumCases' => fn (Field $field) => $field->toCases(),
];
