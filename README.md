# JDZ Sitemap

A modern PHP library for generating XML sitemaps and sitemap indexes compliant with the [sitemaps.org protocol](https://www.sitemaps.org/).

## Features

- 🚀 **Easy to use** - Simple and intuitive API
- 📦 **Modern PHP** - PHP 8.5, strict types
- 🔒 **Type-safe enums** - Use the `Frequency` enum for change frequency values
- 🎯 **Standards compliant** - Follows sitemaps.org protocol specifications
- 📝 **Automatic handling** - Manages large sitemaps (splits after 40,000 URLs)
- 🔄 **Sitemap index support** - Create sitemap indexes for multiple sitemaps
- ✅ **Fully tested** - Comprehensive test suite

## Requirements

- **PHP**: >=8.5 (tested on 8.5 and 8.6). On PHP 8.2 to 8.4, use `^2.2`
- **Extensions**: `ext-xmlwriter` (`ext-simplexml` only for the tests)

## Installation

Install via Composer:

```bash
composer require jdz/sitemap
```

## Quick Start

### Basic Sitemap

```php
<?php

require_once 'vendor/autoload.php';

use JDZ\Sitemap\Map;
use JDZ\Sitemap\Url;
use JDZ\Sitemap\Frequency;

// Create a sitemap
$sitemap = new Map('/path/to/public/', 'sitemap', 'https://example.com');

// Add URLs
$sitemap->addItem(new Url('/', 'now', Frequency::DAILY, 0.9));
$sitemap->addItem(new Url('/about', 'now', Frequency::WEEKLY, 0.8));
$sitemap->addItem(new Url('/contact', 'now', Frequency::MONTHLY, 0.7));

// Write sitemap to file
$sitemap->write();
```

This generates: `/path/to/public/sitemap/sitemap.xml`

`Map` and `Index` take the public folder, with or without a trailing slash. The folder must exist; `Map` creates its `sitemap/` directory when it is missing. `Index` writes `<path>/sitemap.xml`. The 4th argument of `Map` (2nd of `Index`) indents the XML (`true` by default).

### Writing

- Each file is built as `<file>.tmp` and renamed over the live file when it is complete: the live sitemap stays whole while a generation runs, and stays as it was if the generation throws.
- `write()` closes the sitemap: an `addItem()` after it throws. Create a new `Map` / `Index` for the next run.
- A `Map` with no URL writes nothing on `write()`, so a previous file stays in place.
- `getWrittenFilePaths()` lists the file names written (`sitemap.xml`, `sitemap-2.xml`…), `getWrittenUrls()` the URLs.

### Flat Sitemap

For a small site, skip the index + `sitemap/` directory layout entirely and write
one self-contained file at the web root (pass `true` as the 5th argument):

```php
<?php

require_once 'vendor/autoload.php';

use JDZ\Sitemap\Map;
use JDZ\Sitemap\Url;
use JDZ\Sitemap\Frequency;

$sitemap = new Map('/path/to/public/', 'sitemap', 'https://example.com', true, true);
$sitemap->addItem(new Url('/', 'now', Frequency::DAILY, 0.9));
$sitemap->addItem(new Url('/about', 'now', Frequency::WEEKLY, 0.5));
$sitemap->write();
```

This generates: `/path/to/public/sitemap.xml` — no `Index` needed. A flat
sitemap cannot split, so exceeding 40,000 URLs throws an exception.

### Sitemap Index

```php
<?php

require_once 'vendor/autoload.php';

use JDZ\Sitemap\Index;
use JDZ\Sitemap\Map;
use JDZ\Sitemap\Group;
use JDZ\Sitemap\Url;
use JDZ\Sitemap\Frequency;

$publicPath = '/path/to/public';

// Create sitemap index
$index = new Index($publicPath);

// Create main sitemap
$sitemap = new Map($publicPath, 'sitemap', 'https://example.com');
$sitemap->addItem(new Url('/', 'now', Frequency::DAILY, 0.9));
$sitemap->addItem(new Url('/blog', 'now', Frequency::DAILY, 0.8));
$sitemap->write();

// Add to index
foreach ($sitemap->getWrittenFilePaths() as $path) {
    $index->addItem(new Group('https://example.com/sitemap/' . $path));
}

// Create subdomain sitemap
$subSitemap = new Map($publicPath, 'subdomain', 'https://blog.example.com');
$subSitemap->addItem(new Url('/', 'now', Frequency::DAILY, 0.9));
$subSitemap->addItem(new Url('/posts', 'now', Frequency::WEEKLY, 0.8));
$subSitemap->write();

// Add to index
foreach ($subSitemap->getWrittenFilePaths() as $path) {
    $index->addItem(new Group('https://example.com/sitemap/' . $path));
}

// Write index
$index->write();
```

This generates:
- `/path/to/public/sitemap.xml` (index)
- `/path/to/public/sitemap/sitemap.xml`
- `/path/to/public/sitemap/subdomain.xml`

## Frequency Enum Cases

The `Frequency` enum provides type-safe change frequency values:

```php
use JDZ\Sitemap\Frequency;

Frequency::ALWAYS   // 'always'
Frequency::HOURLY   // 'hourly'
Frequency::DAILY    // 'daily'
Frequency::WEEKLY   // 'weekly'
Frequency::MONTHLY  // 'monthly'
Frequency::YEARLY   // 'yearly'
Frequency::NEVER    // 'never'
```

## Examples

See the [examples](examples/) directory for detailed examples (they write into `examples/public/`):

- `01-basic-sitemap.php` - A simple sitemap with a few URLs
- `02-using-defaults.php` - URLs relying on the default lastmod, change frequency and priority
- `03-large-sitemap.php` - Automatic splitting past 40,000 URLs per file
- `04-sitemap-index.php` - A sitemap index referencing several section sitemaps
- `05-multiple-domains.php` - Sitemaps for several domains combined in one index
- `06-frequency-enum.php` - Every `Frequency` case on different kinds of content
- `07-dynamic-content.php` - A sitemap generated from (simulated) database content

### Creating a URL with all parameters

```php
use JDZ\Sitemap\Url;
use JDZ\Sitemap\Frequency;

$url = new Url(
    '/products/item-123',           // Location (path)
    '2023-12-07 10:30:00',         // Last modification date
    Frequency::WEEKLY,              // Change frequency
    0.8                             // Priority (0.0 to 1.0)
);
```

### Using default values

```php
// Only path is required, other parameters have defaults:
// - lastmod: 'now' (current timestamp)
// - changefreq: Frequency::WEEKLY
// - priority: 0.5

$url = new Url('/simple-page');
```

### Locations and dates

- The location is a path, joined to the website: do not pass a full URL. The result must be a valid URL: percent-encode non-ASCII characters (`/%C3%A9v%C3%A8nements`, not `/évènements`), or `addItem()` throws.
- `lastmod` is a date string or a `\DateTimeInterface`. A string without an offset is read as **UTC** (`2023-12-07 10:30:00` is published as `2023-12-07T10:30:00+00:00`); pass a `DateTime` in your timezone to keep it. An invalid date string throws `JDZ\Sitemap\Exception`.
- The change frequency is a `Frequency` or its value (`'daily'`); the priority goes from 0.0 to 1.0.

### Handling duplicate URLs

Duplicate URLs are automatically ignored:

```php
$sitemap->addItem(new Url('/page1'));
$sitemap->addItem(new Url('/page1')); // Ignored
$sitemap->addItem(new Url('/page2'));
// Only 2 URLs will be in the sitemap
```

### Automatic file splitting

The library automatically creates multiple sitemap files when you exceed 40,000 URLs:

```php
$sitemap = new Map($publicPath, 'sitemap', 'https://example.com');

for ($i = 1; $i <= 100000; $i++) {
    $sitemap->addItem(new Url("/page-{$i}"));
}

$sitemap->write();

// Generates:
// - sitemap/sitemap.xml (URLs 1-40,000)
// - sitemap/sitemap-2.xml (URLs 40,001-80,000)
// - sitemap/sitemap-3.xml (URLs 80,001-100,000)

// Access generated files
print_r($sitemap->getWrittenFilePaths());
// Array: ['sitemap.xml', 'sitemap-2.xml', 'sitemap-3.xml']
```

## Testing

Run the test suite:

```bash
# Run all tests
composer test

# Run with coverage
composer test-coverage

# Run specific test file
vendor/bin/phpunit tests/MapTest.php
vendor/bin/phpunit tests/IndexTest.php
vendor/bin/phpunit tests/UrlTest.php
vendor/bin/phpunit tests/GroupTest.php
vendor/bin/phpunit tests/FrequencyTest.php

# Run with detailed output
vendor/bin/phpunit --testdox
```

## License

This library is licensed under the MIT License. See the [LICENSE](LICENSE) file for details.

## Changelog and upgrade

See [CHANGELOG.md](CHANGELOG.md), and [UPGRADE.md](UPGRADE.md) to move from 2.x to 3.0.0.
