<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

declare(strict_types=1);

namespace JDZ\Sitemap\Tests;

use PHPUnit\Framework\TestCase;
use JDZ\Sitemap\Url;
use JDZ\Sitemap\Frequency;
use JDZ\Sitemap\Exception;

class UrlTest extends TestCase
{
    public function testUrlCreationWithAllParameters(): void
    {
        $url = new Url(
            '/test-page',
            '2023-01-15 10:00:00',
            Frequency::DAILY,
            0.8,
        );

        $this->assertInstanceOf(Url::class, $url);
    }

    public function testToSitemapWithValidUrl(): void
    {
        $url = new Url('/test-page', '2023-01-15 10:00:00', Frequency::WEEKLY, 0.7);
        $website = 'https://example.com';

        $result = $url->toSitemap($website);

        $this->assertIsArray($result);
        $this->assertArrayHasKey('loc', $result);
        $this->assertArrayHasKey('lastmod', $result);
        $this->assertArrayHasKey('changefreq', $result);
        $this->assertArrayHasKey('priority', $result);

        $this->assertEquals('https://example.com/test-page', $result['loc']);
        $this->assertEquals(Frequency::WEEKLY->value, $result['changefreq']);
        $this->assertEquals(0.7, $result['priority']);
    }

    public function testToSitemapWithTrailingSlashInWebsite(): void
    {
        $url = new Url('/test-page');
        $website = 'https://example.com/';

        $result = $url->toSitemap($website);

        // one slash between the website and the page (a trailing slash gave two)
        $this->assertEquals('https://example.com/test-page', $result['loc']);
    }

    public function testToSitemapWithLeadingSlashInLoc(): void
    {
        $url = new Url('/test-page');
        $website = 'https://example.com';

        $result = $url->toSitemap($website);

        $this->assertEquals('https://example.com/test-page', $result['loc']);
    }

    public function testToSitemapWithoutLeadingSlashInLoc(): void
    {
        $url = new Url('test-page');
        $website = 'https://example.com';

        $result = $url->toSitemap($website);

        $this->assertEquals('https://example.com/test-page', $result['loc']);
    }

    public function testInvalidPriorityTooLow(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Please specify valid priority');

        $url = new Url('/test', 'now', Frequency::WEEKLY, -0.1);
        $url->toSitemap('https://example.com');
    }

    public function testInvalidPriorityTooHigh(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Please specify valid priority');

        $url = new Url('/test', 'now', Frequency::WEEKLY, 1.1);
        $url->toSitemap('https://example.com');
    }

    public function testInvalidChangeFrequency(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('Please specify valid changeFrequency');

        $url = new Url('/test', 'now', 'invalid-frequency', 0.5);
        $url->toSitemap('https://example.com');
    }

    public function testValidChangeFrequencies(): void
    {
        $frequencies = [
            Frequency::ALWAYS,
            Frequency::HOURLY,
            Frequency::DAILY,
            Frequency::WEEKLY,
            Frequency::MONTHLY,
            Frequency::YEARLY,
            Frequency::NEVER,
        ];

        foreach ($frequencies as $frequency) {
            $url = new Url('/test', 'now', $frequency, 0.5);
            $result = $url->toSitemap('https://example.com');

            $this->assertEquals($frequency->value, $result['changefreq']);
        }
    }

    public function testLastmodFormatting(): void
    {
        $url = new Url('/test', '2023-06-15 14:30:00');
        $result = $url->toSitemap('https://example.com');

        // Check that lastmod is in ISO 8601 format
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $result['lastmod']);
    }

    public function testLastmodWithNow(): void
    {
        $url = new Url('/test', 'now');
        $result = $url->toSitemap('https://example.com');

        // Should have a valid lastmod timestamp
        $this->assertNotEmpty($result['lastmod']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $result['lastmod']);
    }

    public function testDefaultPriority(): void
    {
        $url = new Url('/test');
        $result = $url->toSitemap('https://example.com');

        $this->assertEquals(0.5, $result['priority']);
    }

    public function testDefaultChangeFrequency(): void
    {
        $url = new Url('/test');
        $result = $url->toSitemap('https://example.com');

        $this->assertEquals(Frequency::WEEKLY->value, $result['changefreq']);
    }

    public function testPriorityBoundaries(): void
    {
        // Test minimum valid priority
        $url = new Url('/test', 'now', Frequency::WEEKLY, 0.0);
        $result = $url->toSitemap('https://example.com');
        $this->assertEquals(0.0, $result['priority']);

        // Test maximum valid priority
        $url = new Url('/test', 'now', Frequency::WEEKLY, 1.0);
        $result = $url->toSitemap('https://example.com');
        $this->assertEquals(1.0, $result['priority']);
    }

    public function testInvalidWebsiteUrl(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('The location must be a valid URL');

        $url = new Url('/test');
        $url->toSitemap('not-a-valid-url');
    }

    public function testAllFrequencyEnumCases(): void
    {
        $frequencies = [
            [Frequency::ALWAYS, 'always'],
            [Frequency::HOURLY, 'hourly'],
            [Frequency::DAILY, 'daily'],
            [Frequency::WEEKLY, 'weekly'],
            [Frequency::MONTHLY, 'monthly'],
            [Frequency::YEARLY, 'yearly'],
            [Frequency::NEVER, 'never'],
        ];

        foreach ($frequencies as [$enum, $expectedValue]) {
            $url = new Url('/test', 'now', $enum, 0.5);
            $result = $url->toSitemap('https://example.com');

            $this->assertEquals($expectedValue, $result['changefreq']);
        }
    }

    // 2.2.0

    public function testAnInvalidLastmodIsAPackageException(): void
    {
        // \Exception on PHP 8.2, \DateMalformedStringException on 8.3+
        $this->expectException(Exception::class);
        new Url('/page', 'not a date');
    }

    public static function badPriorities(): array
    {
        return ['NAN' => [\NAN], 'INF' => [\INF], '-INF' => [-\INF]];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('badPriorities')]
    public function testANonFinitePriorityIsRefused(float $priority): void
    {
        $this->expectException(Exception::class);
        (new Url('/page', 'now', Frequency::DAILY, $priority))->toSitemap('https://example.com');
    }

    public function testADateTimeLastmodKeepsItsTimezone(): void
    {
        $date = new \DateTimeImmutable('2023-12-07 10:30:00', new \DateTimeZone('Europe/Paris'));
        $data = (new Url('/page', $date))->toSitemap('https://example.com');

        $this->assertSame('2023-12-07T10:30:00+01:00', $data['lastmod']);
    }

    public function testAStringLastmodWithoutOffsetIsUtc(): void
    {
        $data = (new Url('/page', '2023-12-07 10:30:00'))->toSitemap('https://example.com');

        $this->assertSame('2023-12-07T10:30:00+00:00', $data['lastmod']);
    }
}
