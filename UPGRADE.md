# Upgrade Guide

## From 2.x to 3.0.0

3.0.0 requires **PHP 8.5**. Until you move, stay on `^2.2`: 2.2.0 runs on PHP 8.2 to 8.6 without a deprecation and keeps receiving fixes on the `2.2` branch.

Code that creates a `Map` or an `Index`, adds items and calls `write()` needs no change: the files are the same.

### Requirements

- PHP 8.5 or later; ext-xmlwriter.

### Strict types

Every file declares `strict_types=1`. It changes nothing for a call from a file without strict types.

### Removed

- `Map::$writtenFilePaths`: use `getWrittenFilePaths()` (2.2.0).

### Changed

- The path of `Map` and `Index` is a folder, with or without a trailing slash. A `Map` path used as a prefix (`'/public/dev-'` writing `/public/dev-sitemap/…`) is now read as the folder `/public/dev-/`. An empty path is the current folder for both; for `Index` it was the root of the disk.
- `Map` creates the `sitemap/` directory instead of throwing when it is missing. It still throws when the public folder does not exist.
- `Writer` is abstract, and `initWriter(string $root): void` opens the root element: only a class of yours that extends `Writer` is concerned.
