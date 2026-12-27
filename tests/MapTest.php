<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

declare(strict_types=1);

namespace JDZ\Sitemap\Tests;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use JDZ\Sitemap\Map;
use JDZ\Sitemap\Url;
use JDZ\Sitemap\Frequency;
use JDZ\Sitemap\Exception;

class MapTest extends TestCase
{
    private string $testDir;
    private static string $baseTestDir;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        // a scratch directory outside the repository
        self::$baseTestDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'jdz-sitemap';
        if (!is_dir(self::$baseTestDir)) {
            mkdir(self::$baseTestDir, 0777, true);
        }
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Create a temporary directory for test files
        $this->testDir = self::$baseTestDir . DIRECTORY_SEPARATOR . 'sitemap_test_' . uniqid() . DIRECTORY_SEPARATOR;
        mkdir($this->testDir);
        mkdir($this->testDir . 'sitemap');
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        // Clean up test files
        if (is_dir($this->testDir)) {
            $this->removeDirectory($this->testDir);
        }
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }

    public function testAddSingleItem(): void
    {
        $map = new Map($this->testDir, 'test-sitemap', 'https://example.com');
        $url = new Url('/test-page', 'now', Frequency::DAILY, 0.8);

        $map->addItem($url);
        $map->write();

        $this->assertFileExists($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml');
        $this->assertCount(1, $map->getWrittenFilePaths());
        $this->assertEquals('test-sitemap.xml', $map->getWrittenFilePaths()[0]);
    }

    public function testAddMultipleItems(): void
    {
        $map = new Map($this->testDir, 'test-sitemap', 'https://example.com');

        $map->addItem(new Url('/page1'));
        $map->addItem(new Url('/page2'));
        $map->addItem(new Url('/page3'));
        $map->write();

        $this->assertFileExists($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml');
        $this->assertCount(1, $map->getWrittenFilePaths());

        $content = file_get_contents($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml');
        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringContainsString('https://example.com/page1', $content);
        $this->assertStringContainsString('https://example.com/page2', $content);
        $this->assertStringContainsString('https://example.com/page3', $content);
    }

    public function testDuplicateUrlsAreIgnored(): void
    {
        $map = new Map($this->testDir, 'test-sitemap', 'https://example.com');

        $map->addItem(new Url('/page1'));
        $map->addItem(new Url('/page1')); // Duplicate
        $map->addItem(new Url('/page2'));
        $map->write();

        $content = file_get_contents($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml');        // Count occurrences of page1 URL
        $count = substr_count($content, 'https://example.com/page1');
        $this->assertEquals(1, $count, 'Duplicate URLs should be ignored');
    }

    public function testWebsiteTrailingSlashHandling(): void
    {
        $map = new Map($this->testDir, 'test-sitemap', 'https://example.com/');

        $map->addItem(new Url('/page1'));
        $map->write();

        $content = file_get_contents($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml');

        // The website parameter gets rtrim in constructor, so trailing slash is removed
        $this->assertStringContainsString('https://example.com/page1', $content);
    }

    public function testGeneratedXmlStructure(): void
    {
        $map = new Map($this->testDir, 'test-sitemap', 'https://example.com');

        $map->addItem(new Url('/page1', 'now', Frequency::WEEKLY, 0.5));
        $map->write();

        $content = file_get_contents($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml');        // Validate basic XML structure
        $this->assertStringContainsString('<?xml version="1.0" encoding="UTF-8"?>', $content);
        $this->assertStringContainsString('<urlset', $content);
        $this->assertStringContainsString('xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"', $content);
        $this->assertStringContainsString('<url>', $content);
        $this->assertStringContainsString('<loc>', $content);
        $this->assertStringContainsString('<lastmod>', $content);
        $this->assertStringContainsString('<changefreq>', $content);
        $this->assertStringContainsString('<priority>', $content);
        $this->assertStringContainsString('</url>', $content);
        $this->assertStringContainsString('</urlset>', $content);
    }

    public function testXmlIsValidXml(): void
    {
        $map = new Map($this->testDir, 'test-sitemap', 'https://example.com');

        $map->addItem(new Url('/page1'));
        $map->write();

        $content = file_get_contents($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml');

        // Try to load as XML to validate structure
        $xml = simplexml_load_string($content);
        $this->assertNotFalse($xml, 'Generated XML should be valid');
        $this->assertEquals('urlset', $xml->getName());
    }

    public function testWrittenFilePathsTracking(): void
    {
        $map = new Map($this->testDir, 'test-sitemap', 'https://example.com');

        $this->assertEmpty($map->getWrittenFilePaths());

        $map->addItem(new Url('/page1'));
        $map->write();

        $this->assertNotEmpty($map->getWrittenFilePaths());
        $this->assertContains('test-sitemap.xml', $map->getWrittenFilePaths());
    }

    public function testOverwriteExistingFile(): void
    {
        $filePath = $this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml';

        // Create initial file
        $map1 = new Map($this->testDir, 'test-sitemap', 'https://example.com');
        $map1->addItem(new Url('/page1'));
        $map1->write();

        $firstContent = file_get_contents($filePath);

        // Create new file with different content
        $map2 = new Map($this->testDir, 'test-sitemap', 'https://example.com');
        $map2->addItem(new Url('/page2'));
        $map2->write();

        $secondContent = file_get_contents($filePath);

        // Content should be different
        $this->assertNotEquals($firstContent, $secondContent);
        $this->assertStringContainsString('/page2', $secondContent);
    }

    public function testUrlElementsArePresent(): void
    {
        $map = new Map($this->testDir, 'test-sitemap', 'https://example.com');

        $map->addItem(new Url('/page1', '2023-06-15', Frequency::DAILY, 0.8));
        $map->write();

        $content = file_get_contents($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml');
        $xml = simplexml_load_string($content);
        $url = $xml->url[0];

        $this->assertNotNull($url->loc);
        $this->assertNotNull($url->lastmod);
        $this->assertNotNull($url->changefreq);
        $this->assertNotNull($url->priority);

        $this->assertEquals('https://example.com/page1', (string) $url->loc);
        $this->assertEquals('daily', (string) $url->changefreq);
        $this->assertEquals('0.8', (string) $url->priority);
    }

    public function testFlatModeWritesSingleRootFile(): void
    {
        $map = new Map($this->testDir, 'sitemap', 'https://example.com', true, true);

        $map->addItem(new Url('/', 'now', Frequency::DAILY, 0.9));
        $map->addItem(new Url('/legal-notice', 'now', Frequency::WEEKLY, 0.5));
        $map->write();

        $this->assertFileExists($this->testDir . 'sitemap.xml');
        $this->assertFileDoesNotExist($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'sitemap.xml');
        $this->assertEquals(['sitemap.xml'], $map->getWrittenFilePaths());

        $content = file_get_contents($this->testDir . 'sitemap.xml');
        $xml = simplexml_load_string($content);
        $this->assertNotFalse($xml, 'Generated XML should be valid');
        $this->assertEquals('urlset', $xml->getName());
        $this->assertCount(2, $xml->url);
        $this->assertEquals('https://example.com/', (string) $xml->url[0]->loc);
        $this->assertEquals('https://example.com/legal-notice', (string) $xml->url[1]->loc);
    }

    public function testFlatModeDoesNotNeedSitemapDirectory(): void
    {
        $testDir = self::$baseTestDir . DIRECTORY_SEPARATOR . 'sitemap_flat_' . uniqid() . DIRECTORY_SEPARATOR;
        mkdir($testDir);
        // Note: NOT creating a sitemap subdirectory

        try {
            $map = new Map($testDir, 'sitemap', 'https://example.com', true, true);
            $map->addItem(new Url('/page1'));
            $map->write();

            $this->assertFileExists($testDir . 'sitemap.xml');
        } finally {
            if (is_dir($testDir)) {
                array_map('unlink', glob($testDir . '*'));
                rmdir($testDir);
            }
        }
    }

    public function testBufferedFlushKeepsAllChunks(): void
    {
        // BUFFER_SIZE is 1000: 2500 urls span three flushes; every chunk must
        // land in the file (regression: 'w' on each flush truncated the
        // previous chunks).
        $map = new Map($this->testDir, 'test-sitemap', 'https://example.com');

        for ($i = 1; $i <= 2500; $i++) {
            $map->addItem(new Url('/page' . $i));
        }
        $map->write();

        $content = file_get_contents($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . 'test-sitemap.xml');
        $xml = simplexml_load_string($content);
        $this->assertNotFalse($xml, 'Generated XML should be valid');
        $this->assertCount(2500, $xml->url);
        $this->assertEquals('https://example.com/page1', (string) $xml->url[0]->loc);
        $this->assertEquals('https://example.com/page2500', (string) $xml->url[2499]->loc);
    }

    public function testFlatModeRefusesMoreThanMaxUrls(): void
    {
        $map = new Map($this->testDir, 'sitemap', 'https://example.com', false, true);

        $this->expectException(\JDZ\Sitemap\Exception::class);

        for ($i = 1; $i <= 40001; $i++) {
            $map->addItem(new Url('/page' . $i));
        }
    }

    public function testTheSitemapDirectoryIsCreated(): void
    {
        rmdir($this->testDir . 'sitemap');

        $map = new Map($this->testDir, 'created', 'https://example.com');
        $map->addItem(new Url('/page1'));
        $map->write();

        $this->assertFileExists($this->testDir . 'sitemap/created.xml');
    }

    public function testAMissingPublicFolderIsAnError(): void
    {
        $map = new Map($this->testDir . 'missing', 'test', 'https://example.com');

        try {
            $map->addItem(new Url('/page1'));
            $this->fail('the public folder is not created');
        } catch (Exception $e) {
            $this->assertStringContainsString('Unable to create the folder', $e->getMessage());
        }
        $this->assertDirectoryDoesNotExist($this->testDir . 'missing');
    }

    public function testAFileInPlaceOfTheSitemapDirectoryIsAnError(): void
    {
        rmdir($this->testDir . 'sitemap');
        touch($this->testDir . 'sitemap');

        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Unable to create the folder');
        (new Map($this->testDir, 'test', 'https://example.com'))->addItem(new Url('/page1'));
    }

    #[TestWith([''])]
    #[TestWith(['/'])]
    #[TestWith(['//'])]
    public function testThePathTakesAnyTrailingSlash(string $end): void
    {
        $path = rtrim(str_replace('\\', '/', $this->testDir), '/') . $end;

        foreach ([false, true] as $flat) {
            $map = new Map($path, 'slash', 'https://example.com', true, $flat);
            $map->addItem(new Url('/page1'));
            $map->write();
        }

        $this->assertFileExists($this->testDir . 'sitemap/slash.xml');
        $this->assertFileExists($this->testDir . 'slash.xml');
        $this->assertSame([], glob(rtrim($this->testDir, '/\\') . '?*slash.xml'));
    }

    public function testAnEmptyPathIsTheCurrentFolder(): void
    {
        $cwd = (string) getcwd();
        chdir($this->testDir);
        try {
            $map = new Map('', 'here', 'https://example.com');
            $map->addItem(new Url('/page1'));
            $map->write();
        } finally {
            chdir($cwd);
        }

        $this->assertFileExists($this->testDir . 'sitemap/here.xml');
    }

    public function testAFullDiskKeepsThePreviousFile(): void
    {
        FullDisk::$renamed = false;
        stream_wrapper_register('fulldisk', FullDisk::class);
        try {
            $map = new Map('fulldisk://pub', 'sitemap', 'https://example.com', true, true);
            $map->addItem(new Url('/page1'));
            $map->write();
            $this->fail('a short write throws');
        } catch (Exception $e) {
            $this->assertStringContainsString('Unable to write in file', $e->getMessage());
        } finally {
            stream_wrapper_unregister('fulldisk');
        }

        $this->assertFalse(FullDisk::$renamed);
    }

    public function testTheSplitIsAt40000Urls(): void
    {
        $map = new Map($this->testDir, 'split', 'https://example.com', false);
        for ($i = 1; $i <= 40001; $i++) {
            $map->addItem(new Url('/page' . $i, '2026-01-01'));
        }
        $map->write();

        $this->assertSame(['split.xml', 'split-2.xml'], $map->getWrittenFilePaths());
        $this->assertSame(40000, substr_count((string) file_get_contents($this->testDir . 'sitemap/split.xml'), '<url>'));
        $this->assertSame(1, substr_count((string) file_get_contents($this->testDir . 'sitemap/split-2.xml'), '<url>'));
    }

    // 2.2.0

    private function fileOf(Map $map): string
    {
        return $this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . $map->getWrittenFilePaths()[0];
    }

    public function testTheLiveFileStaysWholeWhileANewOneIsWritten(): void
    {
        $first = new Map($this->testDir, 'live', 'https://example.com', false);
        $first->addItem(new Url('/a'));
        $first->write();
        $file = $this->fileOf($first);
        $before = file_get_contents($file);

        $next = new Map($this->testDir, 'live', 'https://example.com', false);
        for ($i = 1; $i <= 1500; $i++) {
            // the 1001st url flushes the first 1000
            $next->addItem(new Url('/page' . $i));
        }
        $this->assertSame($before, file_get_contents($file), 'untouched until write()');

        $next->write();
        $xml = simplexml_load_string(file_get_contents($file));
        $this->assertCount(1500, $xml->url);
        $this->assertSame([], glob($this->testDir . 'sitemap' . DIRECTORY_SEPARATOR . '*.tmp'));
    }

    public function testAFailedGenerationKeepsThePreviousFile(): void
    {
        $first = new Map($this->testDir, 'kept', 'https://example.com', false);
        $first->addItem(new Url('/a'));
        $first->write();
        $file = $this->fileOf($first);
        $before = file_get_contents($file);

        $next = new Map($this->testDir, 'kept', 'https://example.com', false);
        try {
            for ($i = 1; $i <= 1500; $i++) {
                $next->addItem(new Url('/page' . $i));
            }
            $next->addItem(new Url('/not a valid url'));
            $this->fail('an invalid url throws');
        } catch (Exception) {
        }

        $this->assertSame($before, file_get_contents($file));
    }

    public function testAddItemAfterWriteIsAnError(): void
    {
        $map = new Map($this->testDir, 'closed', 'https://example.com');
        $map->addItem(new Url('/a'));
        $map->write();

        $this->expectException(Exception::class);
        $map->addItem(new Url('/b'));
    }

    public function testGetWrittenFilePaths(): void
    {
        $map = new Map($this->testDir, 'paths', 'https://example.com');
        $map->addItem(new Url('/a'));
        $map->write();

        $this->assertSame(['paths.xml'], $map->getWrittenFilePaths());
    }

    public function testPrioritiesAreWrittenAsBefore(): void
    {
        $map = new Map($this->testDir, 'prio', 'https://example.com', false);
        $map->addItem(new Url('/a', 'now', Frequency::DAILY, 1.0));
        $map->addItem(new Url('/b', 'now', Frequency::DAILY, 0.5));
        $map->write();

        $content = file_get_contents($this->fileOf($map));
        $this->assertStringContainsString('<priority>1</priority>', $content);
        $this->assertStringContainsString('<priority>0.5</priority>', $content);
    }
}
