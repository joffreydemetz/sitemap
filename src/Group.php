<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

declare(strict_types=1);

namespace JDZ\Sitemap;

/**
 * One sitemap file of an Index.
 *
 * @see    https://www.sitemaps.org/
 */
class Group
{
    private readonly string $loc;
    private readonly string $lastmod;

    /**
     * @param string  $loc  the full url of the sitemap file
     * @param \DateTimeInterface|string  $lastmod  as Url's (2.2.0: a DateTimeInterface keeps its timezone)
     *
     * @throws Exception  an invalid date string (2.2.0)
     */
    public function __construct(string $loc, \DateTimeInterface|string $lastmod = 'now')
    {
        $this->loc = $loc;
        $this->lastmod = Url::formatDate($lastmod);
    }

    /**
     * The file's entry: `loc`, `lastmod` (ISO 8601).
     *
     * @return array{loc: string, lastmod: string}
     *
     * @throws Exception  an invalid url
     */
    public function toSitemap(): array
    {
        if (false === \filter_var($this->loc, \FILTER_VALIDATE_URL)) {
            throw new Exception('The location must be a valid URL. You have specified: ' . $this->loc);
        }

        return [
            'loc' => $this->loc,
            'lastmod' => $this->lastmod,
        ];
    }
}
