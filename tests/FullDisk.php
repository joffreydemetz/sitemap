<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

declare(strict_types=1);

namespace JDZ\Sitemap\Tests;

/**
 * A stream wrapper that accepts half of what it is given, as a full disk does.
 */
final class FullDisk
{
    public static bool $renamed = false;

    /** @var resource|null */
    public $context;

    private bool $full = false;

    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }

    public function stream_write(string $data): int
    {
        if ($this->full) {
            return 0;
        }
        $this->full = true;

        return intdiv(strlen($data), 2);
    }

    public function stream_close(): void {}

    /**
     * @return array<string, int>|false
     */
    public function url_stat(string $path, int $flags): array|false
    {
        return false;
    }

    public function rename(string $from, string $to): bool
    {
        return self::$renamed = true;
    }
}
