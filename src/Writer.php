<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

declare(strict_types=1);

namespace JDZ\Sitemap;

/**
 * The XML file writing shared by Map and Index.
 *
 * Each file is written to `<file>.tmp` and renamed over the live file when it is
 * complete (2.2.0): the live sitemap stays whole while a generation runs, and stays
 * as it was if the generation fails. write() closes the writer: add nothing after it.
 *
 * @see    https://www.sitemaps.org/
 */
abstract class Writer
{
    protected string $currentPath = '';
    protected bool $useIndent = false;
    protected ?\XMLWriter $writer = null;
    /** @var list<string> */
    protected array $writtenUrls = [];
    /**
     * Buffered maps flush every BUFFER_SIZE urls: the first flush of a file
     * truncates ('w'), every following flush appends ('a'). Reset when a new
     * file is started.
     */
    protected bool $appendNext = false;
    /** @var array<string, true> the written urls, for an O(1) duplicate test */
    private array $writtenSet = [];
    private bool $closed = false;

    /**
     * Finish the open file and put it in place. Nothing is written when nothing
     * was added (a previous file then stays).
     *
     * @throws  Exception  the file cannot be written or renamed
     */
    public function write(): void
    {
        $this->closeFile();
        $this->closed = true;
    }

    /**
     * The urls written so far, in order.
     *
     * @return list<string>
     */
    public function getWrittenUrls(): array
    {
        return $this->writtenUrls;
    }

    /**
     * Whether a url has been written already.
     */
    protected function isWritten(string $loc): bool
    {
        return isset($this->writtenSet[$loc]);
    }

    /**
     * Record a written url.
     */
    protected function markWritten(string $loc): void
    {
        $this->writtenUrls[] = $loc;
        $this->writtenSet[$loc] = true;
    }

    /**
     * @throws  Exception  write() has been called
     */
    protected function assertOpen(): void
    {
        if (true === $this->closed) {
            throw new Exception('The sitemap is written: create a new ' . (new \ReflectionClass($this))->getShortName() . ' to add urls.');
        }
    }

    /**
     * The folder with one trailing slash; '' stays the current folder.
     */
    protected static function folder(string $path): string
    {
        return '' === $path ? '' : \rtrim($path, '/') . '/';
    }

    /**
     * A new in-memory document, its root element open.
     */
    protected function initWriter(string $root): void
    {
        $this->writer = new \XMLWriter();
        $this->writer->openMemory();
        $this->writer->startDocument('1.0', 'UTF-8');
        $this->writer->setIndent($this->useIndent);
        $this->writer->startElement($root);
        $this->writer->writeAttribute('xmlns', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    }

    /**
     * Close the root element, write the rest and rename the temporary file over the live one.
     *
     * @throws  Exception
     */
    protected function closeFile(): void
    {
        if (null !== $this->writer) {
            $this->writer->endElement();
            $this->writer->endDocument();
            $this->writeFile();

            if (false === @\rename($this->tmpPath(), $this->currentPath)) {
                throw new Exception('Unable to replace the file (' . $this->currentPath . ')');
            }

            $this->writer = null;
            $this->appendNext = false;
        }
    }

    /**
     * Flush the buffer to the temporary file of the current one.
     *
     * @throws  Exception
     */
    protected function writeFile(): void
    {
        if ($this->writer instanceof \XMLWriter) {
            if (false === ($fp = @\fopen($this->tmpPath(), $this->appendNext ? 'a' : 'w'))) {
                throw new Exception('Unable to open file (' . $this->tmpPath() . ')');
            }

            $content = (string) $this->writer->flush(true);

            // a full disk writes less than asked: never put that file in place
            if (\strlen($content) !== @\fwrite($fp, $content)) {
                throw new Exception('Unable to write in file (' . $this->tmpPath() . ')');
            }

            \fclose($fp);

            $this->appendNext = true;
        }
    }

    /**
     * Where the current file is built before it replaces the live one.
     */
    protected function tmpPath(): string
    {
        return $this->currentPath . '.tmp';
    }
}
