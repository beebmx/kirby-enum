# Enum fields inside other fields

An `enum` field works inside `structure`, `object`, `blocks` and `layout`, at any depth, and in the `settings` of a `layout`. `toCase()` and `toCases()` are the same there:

```yaml
fields:
  tasks:
    type: structure
    fields:
      title:
        type: text
      phase:
        type: enum
        enum: App\Enums\Stage
```

```php
foreach ($page->tasks()->toStructure() as $task) {
    echo esc($task->phase()->toCase()?->toLabel() ?? '');
}

$page->details()->toObject()->phase()->toCase();        // object
$block->tone()->toCase();                               // In the snippet of a block
$layout->background()->toCase();                        // A setting of a layout
```

- Blocks can be defined in the `fieldsets` of the field, in `site/blueprints/blocks/*.yml`, or in Kirby's `blocks.fieldsets` option. A block that the field doesn't list isn't found, so its cases are `null`.
- Don't name a field of a block `type` or `id`: they're methods of the block.
- Filter items with the value, like pages: `$page->tasks()->toStructure()->filterBy('phase', Stage::Active->value)`.

## Equal names

A nested value only knows its page (or site, file or user), not the field that contains it. So the plugin looks for **the name of the field** in the whole blueprint:

1. An `enum` field with that name at the top level.
2. The first `enum` field with that name inside the others, in the order of the blueprint.

Only `enum` fields count. This matters when a name is repeated:

| In the same blueprint                                   | Result                                                       |
|:--------------------------------------------------------|:-------------------------------------------------------------|
| Same name, same enum                                    | Works. With several values, use the same `separator` too     |
| Same name, **different enums**                          | The enum of the first one is used for all: `null`, or a case of the wrong enum |
| A `text` field and a nested `enum` with the same name   | `toCase()` in the text field uses the nested enum            |

**Give fields with different enums different names**: `task_phase` and `invoice_phase`, not `phase` in both. If the content already exists and the names can't change, use Kirby's method with the right enum: `$task->phase()->toEnum(Stage::class)`.

The Panel isn't affected: each field always shows its own options.

## Reusing a field

A field in its own blueprint can be used at any level:

```yaml
# site/blueprints/fields/stage.yml
type: enum
enum: App\Enums\Stage
label: Stage
```

```yaml
fields:
  stage: fields/stage
  tasks:
    type: structure
    fields:
      phase:
        extends: fields/stage
        label: Phase
```

## The `entries` field

Kirby's `entries` only accepts a fixed list of its own field types, and `enum` can't be added: the Panel shows `"enum" field type is not supported for the entries field`. Use one of these:

- **A list of cases without repetition:** a single `enum` field with `as: multiselect`, `tags` or `checkboxes`, and `toCases()`.
- **A list that can repeat cases, or needs more data for each one:** a `structure` with an `enum` field.
