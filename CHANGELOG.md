# Yii Files Change Log

## 2.1.2 under development

- New 123: Add `Path`, `File`, `Directory`, and `Finder` classes extracted from `FileHelper` (@Pekhov14)

## 2.1.1 October 30, 2026

- Chg #121: Replace Psalm with PHPStan (@vjik)
- Enh #104: Explicitly import constants in "use" section (@mspirkov)
- Enh #121: Remove unused `basePath` option assignment in `FileHelper::copyDirectory()` (@vjik)
- Enh #122: Add PHP 8.6 support (@vjik)

## 2.1.0 December 01, 2025

- New #47: Add `filter` option for `FileHelper::clearDirectory()` (@dood-, @vjik)
- Chg #101, #102: Change PHP constraint in `composer.json` to `8.0 - 8.5` (@vjik)
- Enh #72: In `PathMatcher::only()` and `PathMatcher::except()` methods move a type hints from annotation
  to signature (@xepozz)
- Enh #87: Use FQN for built-in PHP functions, minor refactoring `FileHelper` and `PathMatcher` (@Tigrov)
- Enh #99: Suppress warnings that emitted when path not exist on `FileHelper::lastModifiedTime()` usage (@vjik)
- Bug #91: Restore error handler after handling exception (@vjik)

## 2.0.0 July 05, 2022

- New #59: Add `beforeCopy`, `afterCopy` callbacks for `FileHelper::copyFile()` and `FileHelper::copyDirectory()` (@Gerych1984)
- Chg #64: Raise the minimum PHP version to 8.0 (@Gerych1984)
- Chg #64: Allow `RecursiveDirectoryIterator` as argument in `FileHelper::lastModifiedTime()` (@Gerych1984)
- Bug #58: Add missed return value and type for callback of `set_error_handler()` function (@vjik)

## 1.0.2 January 11, 2022

- Bug #57: Fix return type for callback of `set_error_handler()` function (@devanych)

## 1.0.1 December 18, 2021

- Bug #55: Directory separator was not normalized in patterns (@darkdef)

## 1.0.0 February 10, 2021

- Initial release.
