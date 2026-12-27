<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

namespace JDZ\Sitemap;

use JDZ\Sitemap\Writer;
use JDZ\Sitemap\Group;
use JDZ\Sitemap\Exception;

/**
 * A `sitemapindex`: `{filepath}/sitemap.xml`, listing the Map files.
 *
 * @see    https://www.sitemaps.org/
 */
class Index extends Writer
{
    /**
     * @param string  $filepath   the public folder, without a trailing slash
     * @param bool    $useIndent  indent the XML
     */
    public function __construct(string $filepath, bool $useIndent = true)
    {
        $this->currentPath = $filepath . '/sitemap.xml';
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
            $this->initWriter();

            /** @var \XMLWriter $writer */
            $writer = $this->writer;
            $writer->startElement('sitemapindex');
            $writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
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
