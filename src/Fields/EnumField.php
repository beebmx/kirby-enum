<?php

namespace Beebmx\KirbyEnum\Fields;

use Beebmx\KirbyEnum\Actions\GetEnumOptions;
use Beebmx\KirbyEnum\Enums\AvailableFieldType;
use Beebmx\KirbyEnum\Exceptions\InvalidEnumException;
use Beebmx\KirbyEnum\Exceptions\InvalidEnumMethodException;
use Kirby\Cms\ModelWithContent;
use Kirby\Form\Field;
use Kirby\Form\Field\InputField;
use Kirby\Form\Fields;
use Kirby\Toolkit\Str;
use ReflectionException;

class EnumField extends InputField
{
    protected string $as;

    protected ?string $enum;

    protected InputField $input;

    protected array|string $value = '';

    /**
     * @throws InvalidEnumException|InvalidEnumMethodException|ReflectionException
     */
    public function __construct(?ModelWithContent $model = null, ?Fields $siblings = null, mixed ...$args)
    {
        $this->as = $args['as'] ?? 'select';
        $this->enum = $args['enum'] ?? null;

        $this->input = $this->makeInput($model, $siblings, $args);

        parent::__construct($model, $siblings, ...$args);
    }

    public function guessFieldType(): string
    {
        return AvailableFieldType::guess(Str::lower($this->as));
    }

    public function fieldType(): AvailableFieldType
    {
        return AvailableFieldType::from($this->guessFieldType());
    }

    public function field(): string
    {
        return $this->fieldType()->toComponent();
    }

    /**
     * @throws InvalidEnumException|InvalidEnumMethodException|ReflectionException
     */
    public function options(): array
    {
        return (new GetEnumOptions)($this->enum);
    }

    public function props(): array
    {
        return [
            ...$this->input->props(),
            'as' => $this->as,
            'enum' => $this->enum,
            'field' => $this->field(),
            'guessFieldType' => $this->guessFieldType(),
            'type' => $this->type(),
        ];
    }

    public function default(): mixed
    {
        return $this->input->default();
    }

    public function emptyValue(): mixed
    {
        return $this->input->emptyValue();
    }

    public function errors(): array
    {
        return $this->input->errors();
    }

    public function fill(mixed $value): static
    {
        $this->input->fill($value);

        return $this;
    }

    public function reset(): static
    {
        $this->input->reset();

        return $this;
    }

    public function toFormValue(): mixed
    {
        return $this->input->toFormValue();
    }

    public function toStoredValue(): mixed
    {
        return $this->input->toStoredValue();
    }

    /**
     * @throws InvalidEnumException|InvalidEnumMethodException|ReflectionException
     */
    protected function makeInput(?ModelWithContent $model, ?Fields $siblings, array $args): InputField
    {
        $class = Field::resolve($this->guessFieldType());

        return new $class(...[
            'accept' => 'options',
            ...$args,
            'model' => $model,
            'siblings' => $siblings,
            'type' => $this->guessFieldType(),
            'options' => $this->options(),
        ]);
    }
}
