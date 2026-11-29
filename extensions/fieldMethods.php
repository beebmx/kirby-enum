<?php

use Beebmx\KirbyEnum\Actions\FieldToEnum;
use Beebmx\KirbyEnum\Actions\FieldToEnumCases;
use Kirby\Content\Field;

return [
    'toEnumCase' => fn (Field $field) => (new FieldToEnum)($field),
    'toEnumCases' => fn (Field $field) => (new FieldToEnumCases)($field),
];
