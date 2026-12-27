<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

declare(strict_types=1);

namespace JDZ\Sitemap;

/**
 * A `urlset` sitemap: `{filepath}sitemap/{filename}.xml`, then `{filename}-2.xml`…
 * every 40,000 urls (list them in an Index), or one `{filepath}{filename}.xml` in
 * flat mode. The `sitemap/` folder is created when missing (3.0.0).
 *
 * @see    https://www.sitemaps.org/
 */
class Map extends Writer
{
    private const int MAX_URL_PER_FILES = 40000;
    private const int BUFFER_SIZE = 1000;

    /**
     * The file names written (`sitemap.xml`, `sitemap-2.xml`…).
     *
     * @var list<string>
     */
    private array $writtenFilePaths = [];

    private readonly string $filepath;
    private readonly string $filename;
    private readonly string $website;
    private int $urlsCount = 0;
    private int $fileCount = 0;
    /**
     * Flat mode: one urlset written directly to {filepath}{filename}.xml —
     * no sitemap/ subdirectory, no index needed. Refuses to exceed
     * MAX_URL_PER_FILES since a flat file cannot split.
     */
    private readonly bool $flat;

    /**
     * @param string  $filepath   the public folder, with or without a trailing slash (3.0.0)
     * @param string  $filename   the file name without `.xml`
     * @param string  $website    the scheme and host the url paths are added to
     * @param bool    $useIndent  indent the XML
     * @param bool    $flat       one file at the root of $filepath, at most 40,000 urls
     */
    public function __construct(string $filepath, string $filename, string $website, bool $useIndent = true, bool $flat = false)
    {
        $this->filepath = self::folder($filepath);
        $this->filename = $filename;
        $this->website = \rtrim($website, '/');
        $this->useIndent = $useIndent;
        $this->flat = $flat;
    }

    /**
     * The file names written (`sitemap.xml`, `sitemap-2.xml`…), relative to the
     * sitemap folder (to $filepath in flat mode).
     *
     * @return list<string>
     */
    public function getWrittenFilePaths(): array
    {
        return $this->writtenFilePaths;
    }

    /**
     * Add a url; a url already added is skipped.
     *
     * @throws  Exception  an invalid url or priority, a 40,001st url in flat mode, a file
     *                     that cannot be written, or write() already called
     */
    public function addItem(Url $url): void
    {
        $this->assertOpen();

        $data = $url->toSitemap($this->website);

        if ($this->isWritten($data['loc'])) {
            return;
        }

        // start new file
        if (0 === $this->urlsCount) {
            $this->createNewFile();
        }
        // limit urls per file
        elseif ($this->urlsCount % self::MAX_URL_PER_FILES === 0) {
            if (true === $this->flat) {
                throw new Exception('A flat sitemap cannot hold more than ' . self::MAX_URL_PER_FILES . ' urls.');
            }
            $this->closeFile();
            $this->createNewFile();
        }
        // limit the buffer
        // writes the buffferSize elements already in buffer
        // don't write file every location
        elseif ($this->urlsCount % self::BUFFER_SIZE === 0) {
            $this->writeFile();
        }

        /** @var \XMLWriter $writer */
        $writer = $this->writer;
        $writer->startElement('url');
        $writer->writeElement('loc', $data['loc']);
        $writer->writeElement('lastmod', $data['lastmod']);
        $writer->writeElement('changefreq', $data['changefreq']);
        $writer->writeElement('priority', (string) $data['priority']);
        $writer->endElement();

        $this->markWritten($data['loc']);
        $this->urlsCount++;
    }

    /**
     * @throws Exception if file is not writeable
     */
    private function createNewFile(): void
    {
        $this->fileCount++;
        $this->appendNext = false;

        if (true === $this->flat) {
            $this->currentPath = $this->filepath . $this->filename . '.xml';
            $this->writtenFilePaths[] = $this->filename . '.xml';
        } elseif ($this->fileCount > 1) {
            $this->currentPath = $this->filepath . 'sitemap/' . $this->filename . '-' . $this->fileCount . '.xml';
            $this->writtenFilePaths[] = $this->filename . '-' . $this->fileCount . '.xml';
        } else {
            $this->currentPath = $this->filepath . 'sitemap/' . $this->filename . '.xml';
            $this->writtenFilePaths[] = $this->filename . '.xml';
        }

        if (false === $this->flat) {
            $this->createFolder($this->filepath . 'sitemap');
        }

        // the live file is replaced at the end, not removed now
        if (\file_exists($this->currentPath) && !\is_writable($this->currentPath)) {
            throw new Exception('File ' . $this->currentPath . ' is not writable.');
        }

        $this->initWriter('urlset');
    }

    /**
     * @throws Exception  the folder cannot be created (its parent must exist)
     */
    private function createFolder(string $folder): void
    {
        if (!\is_dir($folder) && !@\mkdir($folder) && !\is_dir($folder)) {
            throw new Exception('Unable to create the folder (' . $folder . ')');
        }
    }
}
