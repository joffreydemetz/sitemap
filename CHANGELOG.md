# Changelog

## 3.0.0 — 2026-12-27

Requires PHP 8.5 (tested on 8.5 and 8.6). Read [UPGRADE.md](UPGRADE.md) before moving from 2.x. The files written are the same.

- `strict_types` in every file.
- `Map` and `Index` take the public folder with or without a trailing slash. `Map` needed one: without it, it looked for `/publicsitemap/` instead of `/public/sitemap/`.
- `Map` creates its `sitemap/` directory when it is missing. The public folder itself must exist.
- Removed: the public `Map::$writtenFilePaths` (use `getWrittenFilePaths()`).
- `Writer` is abstract; `initWriter()` takes the root element's name and returns `void`.
- A file written only in part (a full disk) throws and never replaces the live one.
- Docs: the location of a `Url` is a path; the docblock said that a full URL works too, which gave `https://example.com/https://…`.
- PHPUnit 13.

## 2.2.0 — 2026-12-20

PHP 8.2 to 8.6 compatibility; still `php >=8.2`. Read [UPGRADE.md](UPGRADE.md) for what 3.0.0 changes.

- Each file is written to `<file>.tmp` and renamed over the live file when complete. The live file was deleted at the first URL and rewritten in 1,000-URL chunks: while a generation ran, or after it threw, the public sitemap was missing or truncated.
- `write()` closes the sitemap: `addItem()` after it throws `JDZ\Sitemap\Exception` (it appended elements after the closed root: invalid XML).
- `Url` and `Group` take a `\DateTimeInterface` as `lastmod`, written in its own timezone. A string without an offset is still read as UTC.
- An invalid `lastmod` string throws `JDZ\Sitemap\Exception` (it was `\Exception` on PHP 8.2, `\DateMalformedStringException` on 8.3+; both are still `\Exception`).
- A NAN priority is refused like one out of 0.0–1.0 (it was written as `NAN`, with a warning on PHP 8.5).
- Duplicate URLs are found in constant time (the list search cost about 20 s on 100,000 URLs).
- `Map::getWrittenFilePaths()`; the public `$writtenFilePaths` is deprecated (removed in 3.0.0).
- The priority is passed to XMLWriter as a string: same output (`1`, `0.5`), ready for strict types.
- `Index`: an unreachable error branch removed.
- composer.json requires `ext-xmlwriter`, which the package uses; `ext-simplexml`, used by the tests only, moves to `require-dev`. Description and keywords.
- Docblocks on every class and method.
- README: requirements (8.2 to 8.6, ext-xmlwriter), writing (temporary file, closed after `write()`, an empty map writes nothing), the indent argument, `getWrittenFilePaths()` / `getWrittenUrls()`, percent-encoded locations, dates and UTC; the test list without the missing `ExceptionTest`, `composer test-coverage`. The changelog moved to this file.
- Examples use `getWrittenFilePaths()`. PHPUnit fails on a deprecation.

## 2.1.1 — 2026-10-10

- A website given with a trailing slash no longer produces a double slash before the page.

## 2.1.0 — 2026-09-06

- Flat single-file mode: `new Map($path, $name, $website, $useIndent, true)` writes `{path}{name}.xml` directly, no `sitemap/` directory or index needed (throws past 40,000 URLs).
- Buffered flushes (every 1,000 URLs) append to the current file instead of truncating it, so maps over 1,000 URLs keep every chunk.

## 2.0.1 — 2026-06-03

- Minimum PHP version 8.2; PHPUnit 11.

## 2.0.0 — 2025-12-07

- `Frequency` enum for the change frequency; type declarations throughout; a test suite and a README.

## 1.0.3 — 2025-06-04

## 1.0.0 – 1.0.2 — 2025-03-05

- First releases.
