# Writing content and changing enums

The examples use the `Stage` enum of [SKILL.md](../SKILL.md#quick-start).

## Saving values from PHP

| Field                      | Pass                                                       | Stored             |
|:---------------------------|:-----------------------------------------------------------|:-------------------|
| One value, backed enum     | `Stage::Active->value`                                     | `active`           |
| One value, plain enum      | `Stage::Active->name`                                      | `Active`           |
| Several values             | `[Stage::Planned->value, Stage::Active->value]`            | `planned, active`  |
| No value                   | `null`, or `[]` for several                                | Empty              |

```php
use App\Enums\Stage;

$page = $page->update([
    'stage' => Stage::Active->value,
    'stages' => array_column([Stage::Planned, Stage::Active], 'value'),   // 'name' for plain enums
]);

$project = $parent->createChild([
    'slug' => 'my-project',
    'template' => 'project',
    'content' => [
        'title' => 'My project',
        'stage' => Stage::Planned->value,
    ],
]);
```

- Kirby needs a user with permission. In a script, use `$kirby->impersonate('kirby', fn () => $page->update([...]))`.
- Use the page that `update()` returns: the old object can't be updated again.
- `createChild()` fills the fields that you don't pass with their `default`.
- A case instead of its value throws a `TypeError`, or `Object of class ... could not be converted to string` inside a list.

In a `structure`, `object` or `blocks` field, the values have the same format:

```php
$page->update([
    'tasks' => [
        ['title' => 'Design', 'phase' => Stage::Done->value],
        ['title' => 'Build', 'phase' => Stage::Active->value],
    ],
]);
```

### Validation

`update()` doesn't validate: an unknown value is stored, and `toCase()` is then `null`. Validate what comes from outside before saving it:

```php
$stage = Stage::tryFrom((string) get('stage'));

if ($stage === null) {
    // Show an error to the visitor
}
```

For an enum with `int` values, convert it first with `filter_var($value, FILTER_VALIDATE_INT)`, which is `false` if it isn't an integer: `tryFrom('abc')` throws a `TypeError`.

`$page->update($data, null, true)` validates the whole form and throws a `Kirby\Exception\FormValidationException`, but **Kirby ignores it in drafts**. `$page->errors()` returns the errors of the stored content.

## Changing an enum

The plugin never changes stored content. In a site with content, check which values are stored before changing an enum.

| Change                                           | Stored values                                                   |
|:-------------------------------------------------|:----------------------------------------------------------------|
| Add a case                                       | Not affected. Add its label and look for every `match`          |
| Change a label                                   | Not affected                                                    |
| Rename a case, keeping its value                 | Not affected in backed enums                                    |
| Rename a case of a **plain** enum                | **Old values are lost**: the name is what's stored              |
| Change the value of a case                       | **Old values are lost**                                         |
| Remove a case                                    | **Old values are lost**                                         |
| Convert a plain enum to a backed one             | Lost, unless each value is the old name: `case Active = 'Active'` |
| Change `as` from one value to several            | Not affected. Change `toCase()` to `toCases()`                  |
| Change `as` from several values to one           | Contents with more than one value are lost                      |
| Change `separator`                               | Contents with more than one value are lost                      |

"Lost" means that the text is still in the content file, but isn't a case anymore: `toCase()` is `null`, `toCases()` skips it, and the Panel shows `Please select a valid option` when it validates the page, until an editor chooses another one.

### Stop offering a case without losing it

If old pages still need the case, keep it in the enum, and leave it out of a [method](../SKILL.md#only-some-cases) for the blueprint. `toCase()` still reads it, but the Panel asks for another value when an old page is edited.

### Migrating the values

**This changes the content of the site: ask the user first, and recommend a backup.** Run it once, before removing the old case, with the field and the values of the project:

```php
$kirby->impersonate('kirby', function () use ($kirby) {
    $pages = $kirby->site()->index(true)        // true includes the drafts
        ->filterBy('intendedTemplate', 'project')
        ->filterBy('stage', 'active');

    foreach ($pages as $page) {
        $page->update(['stage' => 'in-progress']);
    }
});
```

- It only covers fields with one value at the top level of a page. For several values, replace the item in `$page->stages()->split()` and save the array. Nested fields need the whole `structure`, `object` or `blocks` value to be saved again.
- In a multi-language site, if the field is translatable, repeat it for each language: `$page->content($code)` and `$page->update($data, $code)`.
- Files, users, the site and the unsaved changes of the Panel aren't in `index()`.
