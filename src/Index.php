<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

declare(strict_types=1);

namespace JDZ\Sitemap;

/**
 * A `sitemapindex`: `{filepath}/sitemap.xml`, listing the Map files.
 *
 * @see    https://www.sitemaps.org/
 */
class Index extends Writer
{
    /**
     * @param string  $filepath   the public folder, with or without a trailing slash (3.0.0)
     * @param bool    $useIndent  indent the XML
     */
    public function __construct(string $filepath, bool $useIndent = true)
    {
        $this->currentPath = self::folder($filepath) . 'sitemap.xml';
        $this->useIndent = $useIndent;
    }

    /**
     * Add a sitemap file; a url already added is skipped.
     *
     * @throws  Exception  an invalid url, or write() already called
     */
    public function addItem(Group $group): void
    {
        $this->assertOpen();

        $data = $group->toSitemap();

        if ($this->isWritten($data['loc'])) {
            return;
        }

        if (null === $this->writer) {
            $this->initWriter('sitemapindex');
        }

        /** @var \XMLWriter $writer */
        $writer = $this->writer;
        $writer->startElement('sitemap');
        $writer->writeElement('loc', $data['loc']);
        $writer->writeElement('lastmod', $data['lastmod']);
        $writer->endElement();

        $this->markWritten($data['loc']);
    }
}
