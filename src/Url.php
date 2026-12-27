<?php

/**
 * @author    Joffrey Demetz <joffrey.demetz@gmail.com>
 * @license   MIT License; <https://opensource.org/licenses/MIT>
 */

declare(strict_types=1);

namespace JDZ\Sitemap;

/**
 * One page of a Map.
 */
class Url
{
    private const float DEFAULT_PRIORITY = 0.5;

    private readonly string $loc;
    private readonly string $lastmod;
    private readonly Frequency $changefreq;
    private readonly float $priority;

    /**
     * @param string  $loc  the path, added to the Map's website (never a full url); it must be a
     *                      valid URL once joined, so percent-encode non-ASCII characters
     *                      (`/%C3%A9v%C3%A8nements`, not `/évènements`)
     * @param \DateTimeInterface|string  $lastmod  a date (its own timezone, 2.2.0) or a date string,
     *                                             read as UTC when it has no offset
     * @param Frequency|string  $changefreq  a Frequency, or its value (`daily`)
     * @param float  $priority  0.0 to 1.0
     *
     * @throws Exception  an invalid date string (2.2.0) or frequency
     */
    public function __construct(string $loc, \DateTimeInterface|string $lastmod = 'now', Frequency|string $changefreq = Frequency::WEEKLY, float $priority = self::DEFAULT_PRIORITY)
    {
        $this->loc = $loc;
        $this->lastmod = self::formatDate($lastmod);

        if (is_string($changefreq)) {
            try {
                $this->changefreq = Frequency::from($changefreq);
            } catch (\ValueError $e) {
                $validValues = array_map(fn($case) => $case->value, Frequency::cases());
                throw new Exception('Please specify valid changeFrequency. Valid values are: ' . implode(', ', $validValues) . ' You have specified: ' . $changefreq);
            }
        } else {
            $this->changefreq = $changefreq;
        }

        $this->priority = $priority;
    }

    /**
     * The url's entry: `loc`, `lastmod` (ISO 8601), `changefreq`, `priority` (a float).
     *
     * @return array{loc: string, lastmod: string, changefreq: string, priority: float}
     *
     * @throws  Exception  an invalid url, a priority outside 0.0–1.0 (or NAN)
     */
    public function toSitemap(string $website): array
    {
        $location = \ltrim($this->loc, '/');
        // one slash between them (a website ending with / gave two)
        $location = \rtrim($website, '/') . '/' . $location;

        if (false === \filter_var($location, \FILTER_VALIDATE_URL)) {
            throw new Exception('The location must be a valid URL. You have specified: ' . $location);
        }

        if (\is_nan($this->priority) || $this->priority < 0 || $this->priority > 1) {
            throw new Exception('Please specify valid priority. Valid values range from 0.0 to 1.0. You have specified: ' . \var_export($this->priority, true));
        }

        return [
            'loc' => $location,
            'lastmod' => $this->lastmod,
            'changefreq' => $this->changefreq->value,
            'priority' => $this->priority,
        ];
    }

    /**
     * ISO 8601 of a date: a DateTimeInterface in its own timezone, a string in UTC
     * unless it carries an offset.
     *
     * @throws Exception  an invalid date string
     */
    public static function formatDate(\DateTimeInterface|string $date): string
    {
        if ($date instanceof \DateTimeInterface) {
            return $date->format('c');
        }

        try {
            return (new \DateTime($date, new \DateTimeZone('UTC')))->format('c');
        } catch (\Exception $e) {
            throw new Exception('Invalid date: ' . $date, 0, $e);
        }
    }
}
