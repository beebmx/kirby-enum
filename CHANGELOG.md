# Changelog

All notable changes to `Enum` will be documented in this file.

## 2.2.0 - 2026-12-24

- Add an AI skill in `.ai/skills/kirby-enum`
- Fix `toCases()` returning an empty array for `checkboxes` with a `separator`, Kirby always stores them with commas
- Fix `toCase()` and `toCases()` throwing a `TypeError` in `int` enums when the value is not an integer

## 2.1.0 - 2026-11-29

- Add `toCase()` and `toCases()` field methods
- Keep `toEnumCase()` and `toEnumCases()` as aliases of `toCase()` and `toCases()`

## 2.0.0 - 2026-11-29

- Add support for Kirby 6 (Kirby 4 and 5 are still supported by 1.x)
- Add support for `enum` fields inside `structure`, `object`, `blocks` and `layout` fields (including layout `settings`)
- Replace the array field definition (`MakeEnumField`) with the `EnumField` class, Kirby 6 only accepts class fields
- Add `toEnumCase()` field method, Kirby 6 has its own `toEnum()` method
- Add `toEnumCases()` field method for fields with multiple values (`checkboxes`, `multiselect` and `tags`)
- Return `null` in `toEnumCase()` when the field is empty or the value is not a case of the `enum`
- Fix the `placeholder` and `batch` properties not being passed to the Panel field
- Fix `tags` accepting values that are not cases of the `enum`, now `accept: options` is the default
- Load the plugin classes when it's installed without Composer (download)
- Require PHP 8.4 or newer and add support for PHP 8.6
- Upgrade to Pest 5, kirbyup 4 and Vue 3
- Update the GitHub workflow

## 1.0.3 - 2025-09-09

- Add the ability to use `site` blueprint

## 1.0.2 - 2025-08-20

- Update plugin prefix to `beebmx.enum`

## 1.0.1 - 2025-08-06

- Fixed an issue with no BackedEnum enums
- Cleaning code

## 1.0.0 - 2025-08-05

- Initial release
