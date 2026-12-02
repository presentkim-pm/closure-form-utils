# Changelog

## 2.1.0 (2026-12-02)

### ✨ Features
- `BaseConfirmForm`: a two-button confirm form (modal) with `onConfirm` / `onCancel` closures and a `dangerous` option
  that colors the confirm text red. Closing the form calls `onCancel`.
  Created with `BaseConfirmForm::create()` or `new BaseConfirmForm()`.

### 📝 Documentation
- Document `BaseConfirmForm` in the README.

## 2.0.0 (2026-11-27)

The Poggit virion version for the original [pmmp/PocketMine-MP](https://github.com/pmmp/PocketMine-MP) 5.x is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/closure-form-utils/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) and **PHP 8.4+**.
- Distributed with Composer as `presentkim/closure-form-utils`: the Poggit virion files (`.poggit.yml`, `virion.yml`)
  and `extra.virion` are removed.
- A response that does not fit the form now throws `FormValidationException` (logged by `Player::onFormSubmit()`)
  instead of an uncaught `TypeError` / undefined array key warning: `BaseSelectForm` with a non-integer or out-of-range
  index, `BaseInputForm` with a response that is not an array holding a string. (`BaseInputForm` used to treat `[null]`
  as "cancelled" and trimmed single characters out of a string response.)
- `BaseSelectForm` throws `InvalidArgumentException` when a handler is not a `Closure` (it used to fail on click).

### ✨ Features
- `BaseSelectForm` takes an optional `$onClose` closure, called when the player closes the form.
- `BaseInputForm` takes optional `$placeholder` and `$default` arguments.

### 🐛 Fixes
- `BaseSelectForm`: a button text that is numeric (`"42"` is an `int` array key in PHP) was sent to the client as a
  number; it is now always a string.
- `BaseInputForm` always sends the `"placeholder"` key of its input element.

### 🧪 Tests
- PHPUnit tests (real `Player::sendForm()` / `Player::onFormSubmit()` with a recording network session) and GitHub
  Actions CI on PHP 8.4 / 8.5.
