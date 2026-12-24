---
name: kirby-enum
description: "How to use PHP enums in Kirby CMS blueprints and templates with the beebmx/kirby-enum plugin. Use when creating or editing a PHP enum for a Kirby project, a blueprint field with type: enum, or a select, radio, toggles, checkboxes, multiselect or tags field with a fixed list of options; when adding labels with HasLabel, reading fields with toCase() or toCases() (or the older toEnumCase(), toEnumCases() and 1.x toEnum()), filtering pages by an enum case, saving enum values from PHP, renaming or removing cases in a site with content, or fixing a null case or a 'The given enum ... does not exist or is not a valid enum' error in the Panel."
---

# Kirby Enum

`beebmx/kirby-enum` adds an `enum` field to the Panel. Its options come from a PHP enum, and `toCase()` converts the stored value back to a case of that enum. The same class is used in the blueprint, the templates and the rest of the code.

This skill describes version 2.2, for Kirby 6 and PHP 8.4 or higher. Kirby 4 and 5 need version 1.x, where [`toCase()` doesn't exist](#tocase-or-kirbys-toenum). Check the installed one with `composer show beebmx/kirby-enum`. Never edit the installed plugin (usually `site/plugins/kirby-enum`).

More detail in:

- [references/content.md](references/content.md): saving values from PHP, and changing an enum in a site that has content
- [references/nested-fields.md](references/nested-fields.md): `structure`, `object`, `blocks`, `layout`, equal names, and why `entries` doesn't work

## When to use it

- **Use an `enum` field** when the options are fixed and the code depends on them: a stage, a type, a color, a size.
- **Use a normal Kirby field with `options`** when the options are only text for the editor, come from a query or an API, or change without a deploy. Also when an option needs an `icon`, `info` or `disabled`: the plugin only sets its value and its text.

The plugin only wraps Kirby's fields. It doesn't create enums, change stored content, or validate more than the wrapped field does.

## Quick start

```php
<?php
// app/Enums/Stage.php

namespace App\Enums;

use Beebmx\KirbyEnum\Contracts\HasLabel;

enum Stage: string implements HasLabel
{
    case Planned = 'planned';
    case Active = 'active';
    case Done = 'done';

    public function toLabel(): string
    {
        return match ($this) {
            self::Planned => 'Planned',
            self::Active => 'In progress',
            self::Done => 'Finished',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Planned => 'gray',
            self::Active => 'blue',
            self::Done => 'green',
        };
    }
}
```

```yaml
# site/blueprints/pages/project.yml
title: Project

fields:
  stage:
    label: Stage
    type: enum
    enum: App\Enums\Stage
    as: toggles
    default: planned
    required: true
```

```php
<?php // site/templates/project.php ?>
<?php if ($stage = $page->stage()->toCase()): ?>
<p class="is-<?= $stage->color() ?>"><?= esc($stage->toLabel()) ?></p>
<?php endif ?>
```

**Don't name a page field `status`, `num`, `template` or `parent`.** They're methods of Kirby's `Page`, so `$page->status()` is the string `draft`, `unlisted` or `listed`, and `$page->status()->toCase()` fails with `Call to a member function toCase() on string`. The same happens with `type` in files and blocks, and with `role`, `name` and `language` in users. If the field already exists, read it with `$page->content()->get('status')->toCase()`.

## The enum class

It can be in any directory, as long as PHP can load it. Follow what the project already does. If there's nothing yet, use one of these:

**Composer:** add this to the project's `composer.json` and run `composer dump-autoload`:

```json
"autoload": {
    "psr-4": {
        "App\\": "app/"
    }
}
```

**Kirby's `load()`**, in a plugin of the project, without Composer:

```php
<?php
// site/plugins/project/index.php

load(['App\Enums\Stage' => 'enums/Stage.php'], __DIR__);
```

## The `enum` property

It's required, and it's the fully qualified name of the enum.

- Write it in YAML without quotes, or with single quotes. In double quotes, `"App\Enums\Stage"` is a YAML error, because `\E` is an escape sequence.
- In a PHP blueprint, use `Stage::class`.

### What is stored

| Enum                                       | Stored in the content     | Example     |
|:-------------------------------------------|:--------------------------|:------------|
| `enum Stage: string` with `Active = 'active'` | The value of the case  | `active`    |
| `enum Level: int` with `High = 1`          | The value, as text        | `1`         |
| `enum Stage` (plain) with `case Active`    | The **name** of the case  | `Active`    |

`default` uses the same format: `default: active`, `default: 1` or `default: Active`.

**Prefer enums with string values.** The case can be renamed later without touching the content, and they work with `tryFrom()` and with Kirby's own `toEnum()`.

### Only some cases

Add a method after the enum to offer only some of its cases:

```yaml
stage:
  type: enum
  enum: App\Enums\Stage::open()
```

```php
public static function open(): array
{
    return [self::Planned, self::Active];
}
```

- The method must be `public static`, without required arguments, and return an **array of cases of the same enum**. The parentheses are optional.
- It limits what the Panel offers and accepts, in the order of the array. It doesn't affect `toCase()`, which finds any case of the enum, so old values that are no longer offered can still be read.

## The `as` property

The Kirby field that is displayed. The default is `select`.

| `as`          | Stores  | Read it with | Useful properties                                       |
|:--------------|:--------|:-------------|:--------------------------------------------------------|
| `select`      | One     | `toCase()`   | `placeholder`, `icon`                                   |
| `radio`       | One     | `toCase()`   | `columns`                                               |
| `toggles`     | One     | `toCase()`   | `grow`, `reset`                                         |
| `checkboxes`  | Several | `toCases()`  | `min`, `max`, `columns`, `batch`                        |
| `multiselect` | Several | `toCases()`  | `min`, `max`, `search`, `sort`, `layout`, `separator`   |
| `tags`        | Several | `toCases()`  | `min`, `max`, `search`, `sort`, `layout`, `separator`, `accept` |

Upper and lower case are the same. **Any other value is a `select`, without an error**, so check the spelling: `checkbox` or `toggle` display a select.

## Other properties

All the properties of the wrapped field work as in Kirby: `label`, `default`, `required`, `disabled`, `help`, `width`, `when`, `translate`, `validate` and the ones above. These are different:

- **`options` is ignored.** The options always come from the enum.
- **`accept` is `options` by default in `tags`**, while Kirby's default is `all`. With `accept: all`, editors can add other tags, but `toCases()` skips them.
- **`separator` is only for `tags` and `multiselect`.** It has no effect in `checkboxes`: Kirby always stores them with commas.
- `labels: false` in `toggles` leaves empty buttons, because the options have no icons.
- With several values, a value can't contain the separator, a comma by default.
- With several values, `default` can be a list: `default: [planned, active]`.

A `when` in another field compares with the stored value: `when: { stage: active }`.

### Where Kirby doesn't accept it

- The dialog that creates pages: `create: fields: [stage]` fails with `Field type "enum" not supported in create dialog`. Set a `default` instead.
- The [`entries` field](references/nested-fields.md#the-entries-field).

In the table of a `structure`, the column shows the stored value instead of the label. Set the type of the column to show the label:

```yaml
tasks:
  type: structure
  columns:
    stage:
      type: select     # Only changes how the column is displayed
  fields:
    stage:
      type: enum
      enum: App\Enums\Stage
```

## Labels

Without labels, the options show the name of the case (`InProgress`). To change it, implement `Beebmx\KirbyEnum\Contracts\HasLabel`, as in the [quick start](#quick-start). Its only method is `toLabel(): string`.

- Without the interface, the Panel ignores a `toLabel()` method.
- `toLabel()` works in templates too, so the same text is used everywhere. It isn't escaped: use `esc()`.
- Add a label to every new case: a `match` without it throws an `UnhandledMatchError`, which replaces the field with an error in the Panel.

### Translated labels

The label runs in each request, so `t()` translates it:

```php
public function toLabel(): string
{
    return t('stage.'.$this->value, $this->name);
}
```

```php
<?php
// site/plugins/project/index.php

Kirby::plugin('project/enums', [
    'translations' => [
        'en' => ['stage.active' => 'In progress'],
        'es' => ['stage.active' => 'En curso'],
    ],
]);
```

The Panel uses the language of the **user**, and the templates the current language of the site. The `translations` of `site/languages/*.php` work too.

The stored value is the same in every language, so usually the field needs `translate: false`.

## Reading values

`toCase()` returns one case or `null`. `toCases()` always returns an array.

| Field                                            | `toCase()`             | `toCases()`          |
|:-------------------------------------------------|:-----------------------|:---------------------|
| One valid value                                  | The case               | `[case]`             |
| Several values                                   | `null`                 | The cases, in the stored order |
| Empty, or it doesn't exist                       | `null`                 | `[]`                 |
| A value that isn't a case, also text in an `int` enum | `null`            | Skipped              |
| Not an `enum` field in the blueprint, or no blueprint | `null`            | `[]`                 |
| The enum of the blueprint doesn't exist          | `InvalidEnumException` | `InvalidEnumException` |

- **`toCase()` can always be `null`**, also in a `required` field. Use `?->` or check it first.
- They read the enum from the blueprint of the page, site, file or user, so they need a blueprint with that field. A page without its own blueprint returns `null`.
- The blueprint is searched in each call. Save the result in a variable instead of repeating `$page->stage()->toCase()`.
- A field name with hyphens (`project-stage`) is only found with `$page->content()->get('project-stage')->toCase()`. Use `project_stage` or `projectStage`.
- `toEnumCase()` and `toEnumCases()` are aliases, kept for compatibility with 2.0. Use `toCase()` and `toCases()`.

### Templates and controllers

```php
use App\Enums\Stage;

$stage = $page->stage()->toCase();

$stage?->value;                     // 'active'. Plain enums only have ->name
$stage?->toLabel();                 // 'In progress'
$stage === Stage::Active;           // Compare cases with ===, never with strings

$message = match ($stage) {
    Stage::Planned => 'Coming soon',
    Stage::Active => 'Working on it',
    Stage::Done => 'Available',
    null => '',                     // Without it, an empty field is an UnhandledMatchError
};

foreach ($page->stages()->toCases() as $stage) {
    echo '<li>'.esc($stage->toLabel()).'</li>';
}

in_array(Stage::Done, $page->stages()->toCases(), true);

Stage::cases();                     // All the cases, for a filter or a form
```

A case can't be printed: `<?= $stage ?>` is an error. Print `$stage->value` or `$stage->toLabel()`.

### Page models

```php
<?php
// site/models/project.php

use App\Enums\Stage;
use Kirby\Cms\Page;

class ProjectPage extends Page
{
    public function isActive(): bool
    {
        return $this->stage()->toCase() === Stage::Active;
    }
}
```

Don't add a method with the name of the field: `$page->stage()` would call it instead of returning the field.

### Filtering pages

Filter with the **value**. With the case itself, `filterBy('stage', Stage::Active)` finds nothing and gives no error:

```php
$projects = $page->children()->listed();

$projects->filterBy('stage', Stage::Active->value);
$projects->filterBy('stage', 'in', [Stage::Planned->value, Stage::Active->value]);
$projects->filterBy('stages', Stage::Active->value, ',');        // A field with several values
$projects->filter(fn ($project) => $project->stage()->toCase()?->color() === 'blue');

foreach (Stage::cases() as $stage) {                             // Groups, in the order of the enum
    $group = $projects->filterBy('stage', $stage->value);
}
```

Prefer that loop to `groupBy('stage')`: its keys are in lower case, so `Stage::tryFrom($key)` fails for values with capitals.

For a plain enum, use `->name` instead of `->value`. For a value from the URL, use `Stage::tryFrom((string) get('stage'))`, which returns `null` when it isn't valid.

### Blueprint queries

Queries in blueprints work, and are empty if there's no case:

```yaml
info: "{{ page.stage.toCase.toLabel }}"
```

## `toCase()` or Kirby's `toEnum()`

Kirby 6 has its own `toEnum()`, which isn't part of this plugin:

|                                   | `toCase()`                    | Kirby's `toEnum(Stage::class)`     |
|:----------------------------------|:------------------------------|:-----------------------------------|
| Enum                              | From the blueprint            | The argument, required             |
| Field in the blueprint            | Must be `type: enum`          | Any type, or none                  |
| Plain enums                       | Yes                           | No: `Call to undefined method ...::tryFrom()` |
| Several values                    | `toCases()`                   | No                                 |
| Empty or unknown value            | `null`                        | `null`. Text in an `int` enum is a `TypeError` |

- **Use `toCase()` and `toCases()` for `enum` fields.**
- Use `toEnum()` for a value of another field (`select`, `text`, `hidden`), or when the blueprint can't find the right enum: [equal names in nested fields](references/nested-fields.md#equal-names) and [policies](#with-other-beebmx-packages).

In version 1.x of the plugin, `toEnum()` without arguments did what `toCase()` does now. In 2.x that call fails, because it's Kirby's method: change `->toEnum()` to `->toCase()`. Leave the calls that have an argument.

## Saving values

Pass values, never cases:

```php
$page->update(['stage' => Stage::Active->value]);                 // Plain enums: ->name
$page->update(['stages' => [Stage::Planned->value, Stage::Active->value]]);
```

`update()` accepts invalid values without an error. Before writing content from PHP, or renaming or removing a case, read [references/content.md](references/content.md).

## With other beebmx packages

- **`beebmx/kirby-policy`:** a field that is hidden by a policy isn't in the blueprint for that user, so `toCase()` is `null`. In a page with a `*.policy.yml` blueprint this includes **every enum field for visitors without a session**, who get Kirby's default blueprint. In the templates of those pages, use Kirby's method, which doesn't need the blueprint: `$page->stage()->toEnum(Stage::class)`. It needs an enum with values. For several values:

```php
$stages = array_filter(array_map(Stage::tryFrom(...), $page->stages()->split()));
```

- **`beebmx/kirby-blade`:** `{{ $stage }}` prints the value of a backed enum, and fails with a plain one. Use `{{ $stage?->toLabel() }}`, without `esc()`, because `{{ }}` already escapes.
- **`beebmx/kirby-db`:** the same enum works as an Eloquent cast, if it has values: `protected $casts = ['stage' => Stage::class];`. There `$project->stage` is already the case, and `toCase()` doesn't exist. Queries accept the case: `Project::where('stage', Stage::Active)`.

## Errors

In the Panel, an error in the enum replaces the field with a red box with the message. The rest of the form still works.

| Message | Cause |
|:--------|:------|
| `The given enum App\Enums\Stage does not exist or is not a valid enum.` | A typo in the name, the class isn't autoloaded, or it's a class and not an enum. Also thrown by `toCase()` and `toCases()` |
| `The given enum  does not exist or is not a valid enum.` (without a name) | The `enum` property is missing |
| `The given method open of App\Enums\Stage does not exist or is not a valid.` | The method doesn't exist, or isn't `public static`. Only in the Panel |
| `Argument #1 ($data) must be of type array` | The method doesn't return an array |
| `Call to a member function toLabel() on string` | The method returns values instead of cases |
| `"enum" field type is not supported for the entries field` | See [the `entries` field](references/nested-fields.md#the-entries-field) |
| `Please select a valid option` | The stored value isn't one of the options. See [references/content.md](references/content.md#changing-an-enum) |

The first two are `Beebmx\KirbyEnum\Exceptions\InvalidEnumException`, and the third is `InvalidEnumMethodException`, in the same namespace. Fix the cause instead of catching them.

## Common mistakes

- **`toCase()` is always `null`:** the field has several values (use `toCases()`), isn't `type: enum`, its name has a hyphen, or the page has no blueprint or has a policy.
- **`Call to a member function toCase() on string`:** the name of the field is a method of Kirby, like `status`.
- **`Call to a member function toLabel() on null`:** the field is empty or has an old value. Use `?->`.
- **`Too few arguments` for `toEnum()`:** it's Kirby's method. Use `toCase()`.
- **`Cannot assign App\Enums\Stage to property ... of type string`:** a case was passed to `update()`. Use `->value`.
- **A filter finds nothing:** it compares with the case, or with its name instead of its value.
- **The wrong enum in a nested field:** see [equal names](references/nested-fields.md#equal-names).
