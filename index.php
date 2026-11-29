<?php

use Kirby\Cms\App as Kirby;

@include_once __DIR__.'/vendor/autoload.php';

load([
    'Beebmx\\KirbyEnum\\Actions\\FieldToEnum' => 'src/Actions/FieldToEnum.php',
    'Beebmx\\KirbyEnum\\Actions\\FieldToEnumCases' => 'src/Actions/FieldToEnumCases.php',
    'Beebmx\\KirbyEnum\\Actions\\GetEnumOptions' => 'src/Actions/GetEnumOptions.php',
    'Beebmx\\KirbyEnum\\Contracts\\HasLabel' => 'src/Contracts/HasLabel.php',
    'Beebmx\\KirbyEnum\\Enums\\AvailableFieldType' => 'src/Enums/AvailableFieldType.php',
    'Beebmx\\KirbyEnum\\Exceptions\\InvalidEnumException' => 'src/Exceptions/InvalidEnumException.php',
    'Beebmx\\KirbyEnum\\Exceptions\\InvalidEnumMethodException' => 'src/Exceptions/InvalidEnumMethodException.php',
    'Beebmx\\KirbyEnum\\Fields\\EnumField' => 'src/Fields/EnumField.php',
], __DIR__);

Kirby::plugin('beebmx/enum', [
    'fieldMethods' => require_once __DIR__.'/extensions/fieldMethods.php',
    'fields' => require_once __DIR__.'/extensions/fields.php',
]);
