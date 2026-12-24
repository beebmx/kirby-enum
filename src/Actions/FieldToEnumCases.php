<?php

namespace Beebmx\KirbyEnum\Actions;

use Beebmx\KirbyEnum\Enums\AvailableFieldType;
use Beebmx\KirbyEnum\Exceptions\InvalidEnumException;
use Kirby\Content\Field;
use Kirby\Toolkit\Str;
use ReflectionException;
use UnitEnum;

class FieldToEnumCases
{
    /**
     * @return array<UnitEnum>
     *
     * @throws InvalidEnumException|ReflectionException
     */
    public function __invoke(Field $field): array
    {
        $action = new FieldToEnum;
        $blueprint = $action->getField($field->parent(), $field);

        if ($field->isEmpty() || $blueprint === null) {
            return [];
        }

        return array_values(array_filter(array_map(
            fn ($value) => $action->getCaseBy($blueprint['enum'] ?? null, $value),
            $field->split($this->getSeparator($blueprint))
        )));
    }

    protected function getSeparator(array $blueprint): string
    {
        return match (AvailableFieldType::guess(Str::lower($blueprint['as'] ?? 'select'))) {
            'multiselect', 'tags' => $blueprint['separator'] ?? ',',
            default => ',',
        };
    }
}
