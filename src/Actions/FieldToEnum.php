<?php

namespace Beebmx\KirbyEnum\Actions;

use Beebmx\KirbyEnum\Exceptions\InvalidEnumException;
use Kirby\Blueprint\Blueprint;
use Kirby\Cms\App;
use Kirby\Cms\Fieldsets;
use Kirby\Cms\File;
use Kirby\Cms\Page;
use Kirby\Cms\Site;
use Kirby\Cms\User;
use Kirby\Content\Field;
use Kirby\Toolkit\Str;
use ReflectionEnum;
use ReflectionException;
use UnitEnum;

class FieldToEnum
{
    /**
     * @throws InvalidEnumException|ReflectionException
     */
    public function __invoke(Field $field): ?UnitEnum
    {
        if ($field->isEmpty()) {
            return null;
        }

        $blueprint = $this->getField($field->parent(), $field);

        if ($blueprint === null) {
            return null;
        }

        return $this->getCaseBy($blueprint['enum'] ?? null, $field->value);
    }

    public function getField(Page|Site|File|User|null $page, Field $field): ?array
    {
        if ($page === null) {
            return null;
        }

        return $this->findField($page->blueprint()->fields(), Str::lower($field->key()));
    }

    protected function findField(array $fields, string $key, array $parents = []): ?array
    {
        $fields = array_map(fn ($props) => $this->extend($props), $fields);

        if (in_array($fields, $parents, true)) {
            return null;
        }

        $field = array_find($fields, function ($value, $name) use ($key) {
            return Str::lower($name) === $key && isset($value['enum']);
        });

        if ($field !== null) {
            return $field;
        }

        foreach ($fields as $props) {
            foreach ($this->getNestedFields($props) as $nested) {
                if ($field = $this->findField($nested, $key, [...$parents, $fields])) {
                    return $field;
                }
            }
        }

        return null;
    }

    protected function getNestedFields(array $props): array
    {
        $nested = [$props['fields'] ?? []];

        foreach ($props['tabs'] ?? [] as $tab) {
            $nested[] = $this->extend($tab)['fields'] ?? [];
        }

        if (isset($props['settings'])) {
            $nested = [...$nested, ...$this->getNestedFields($this->extend($props['settings']))];
        }

        foreach ($this->getFieldsets($props) as $type => $fieldset) {
            $fieldset = match (true) {
                is_int($type) && is_string($fieldset) => 'blocks/'.$fieldset,
                $fieldset === true => 'blocks/'.$type,
                default => $fieldset,
            };

            $nested = [...$nested, ...$this->getNestedFields($this->extend($fieldset))];
        }

        return array_filter($nested, fn ($fields) => is_array($fields) && $fields !== []);
    }

    protected function getFieldsets(array $props): array
    {
        if (isset($props['fieldsets']) || ! in_array($props['type'] ?? null, ['blocks', 'layout'], true)) {
            return $props['fieldsets'] ?? [];
        }

        return App::instance()->option('blocks.fieldsets', Fieldsets::DEFAULT);
    }

    protected function extend(mixed $props): array
    {
        return is_array($props) || is_string($props)
            ? Blueprint::extend($props)
            : [];
    }

    /**
     * @throws InvalidEnumException|ReflectionException
     */
    public function getCaseBy(?string $enum, string|int $value): ?UnitEnum
    {
        if ($enum === null) {
            return null;
        }

        [$enum, $method] = array_pad(
            explode('::', $enum),
            2,
            null
        );

        if (! enum_exists($enum)) {
            throw new InvalidEnumException(
                "The given enum {$enum} does not exist or is not a valid enum."
            );
        }

        return $this->getCaseFrom(new ReflectionEnum($enum), $value);
    }

    /**
     * @throws ReflectionException
     */
    protected function getCaseFrom(ReflectionEnum $enum, string|int $value): ?UnitEnum
    {
        if ((string) $enum->getBackingType() === 'int') {
            $value = filter_var($value, FILTER_VALIDATE_INT);

            if ($value === false) {
                return null;
            }
        }

        return $enum->implementsInterface('BackedEnum')
            ? $enum
                ->getMethod('tryFrom')
                ->invoke(null, $value)
            : array_find(
                $enum->getMethod('cases')->invoke(null),
                fn ($case) => $case->name === $value
            );
    }
}
