<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\tests\Fixtures;

use Piwik\Tests\Framework\Fixture;

/**
 * A website whose page views told their web vitals, and one that has none.
 */
class SiteWithVitals extends Fixture
{
    public const DAY = '2024-03-05';
    public const HOME = 'http://example.org/';
    public const SLOW = 'http://example.org/slow';

    private static int $visits = 0;

    public function setUp(): void
    {
        if (!self::siteCreated(1)) {
            self::createWebsite('2023-01-01 00:00:00', 0, 'Vitals', 'http://example.org');
            self::createWebsite('2023-01-01 00:00:00', 0, 'No vitals', 'http://example.org');
        }
        self::trackVitalsOfEightPageViews();
        self::startVisit(2);
    }

    public function tearDown(): void
    {
    }

    /**
     * Four page views of the start page, all good, and four of a slow page, three of them poor.
     */
    public static function trackVitalsOfEightPageViews(string $day = self::DAY): void
    {
        foreach ([1200, 1600, 1800, 2400] as $lcp) {
            self::trackVitals(self::startVisit(1, $day), self::HOME, ['rwv_lcp' => $lcp, 'rwv_inp' => 80, 'rwv_cls' => 20, 'rwv_fcp' => 900, 'rwv_ttfb' => 150]);
        }
        foreach ([2800, 4500, 5200, 9000] as $lcp) {
            self::trackVitals(self::startVisit(1, $day), self::SLOW, [
                'rwv_lcp' => $lcp, 'rwv_inp' => 450, 'rwv_cls' => 300, 'rwv_fcp' => 2400, 'rwv_ttfb' => 900,
                // The slowest ones have the large picture, the others the heading.
                'rwv_lcp_e' => $lcp > 4000 ? '#main img.hero' : 'h1', 'rwv_inp_e' => 'button.menu', 'rwv_cls_e' => '#main div.banner',
            ]);
        }
    }

    /**
     * A new visitor with one page view, a minute before what is tracked next.
     */
    public static function startVisit(int $idSite, string $day = self::DAY, string $userAgent = ''): \MatomoTracker
    {
        $tracker = self::getTracker($idSite, $day . ' 10:00:00', true, true);
        $tracker->setTokenAuth(self::getTokenAuth());
        $tracker->setNewVisitorId();
        // Matomo takes requests from one address for one visit.
        $tracker->setIp('10.0.1.' . (1 + self::$visits++));
        if ($userAgent !== '') {
            $tracker->setUserAgent($userAgent);
        }
        $tracker->setUrl('http://example.org/?token=secret');
        $tracker->setPageviewId('first');
        self::checkResponse($tracker->doTrackPageView('Page'));
        $tracker->setForceVisitDateTime($day . ' 10:01:00');

        return $tracker;
    }

    /**
     * What the tracker of the browser sends about the web vitals of a page view.
     *
     * @param array<string, int|string> $params
     */
    public static function trackVitals(\MatomoTracker $tracker, string $page, array $params): void
    {
        $tracker->clearCustomTrackingParameters();
        foreach ($params + ['ca' => 1, 'rwv' => 1, 'rwv_u' => $page] as $key => $value) {
            $tracker->setCustomTrackingParameter($key, $value);
        }
        self::checkResponse($tracker->doTrackPageView('Page'));
    }
}
