# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5**. Until you move, stay on `^2.2`: 2.2.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `2.2` branch.

### Requirements

- PHP 8.5 or later; ext-xmlwriter.

### Strict types

Every file declares `strict_types=1`.

### Removed

- `Map::$writtenFilePaths`: use `getWrittenFilePaths()` (2.2.0).
