<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\tests\Integration;

use Piwik\API\Request;
use Piwik\Common;
use Piwik\DataTable;
use Piwik\Db;
use Piwik\NoAccessException;
use Piwik\Plugins\RebelWebVitals\API as VitalsApi;
use Piwik\Plugins\RebelWebVitals\Dao\LogVitals;
use Piwik\Plugins\RebelWebVitals\tests\Fixtures\SiteWithVitals;
use Piwik\Plugins\VisitsSummary\API as VisitsSummaryApi;
use Piwik\Tests\Framework\Fixture;
use Piwik\Tests\Framework\Mock\FakeAccess;
use Piwik\Tests\Framework\TestCase\IntegrationTestCase;

/**
 * @group RebelWebVitals
 * @group Plugins
 */
class TrackingTest extends IntegrationTestCase
{
    private const DAY = SiteWithVitals::DAY;

    public function setUp(): void
    {
        parent::setUp();
        FakeAccess::clearAccess(true);
        Fixture::loadAllTranslations();
        Fixture::createSuperUser();
        Fixture::createWebsite('2024-01-01 00:00:00');
        Fixture::createWebsite('2024-01-01 00:00:00');
    }

    public function testTheVitalsOfAPageViewAreStoredWithItsVisitAndNotCountedAsAPageView()
    {
        SiteWithVitals::trackVitals(SiteWithVitals::startVisit(1), 'http://example.org/page?email=a@example.org', ['rwv_lcp' => 2100, 'rwv_cls' => 40]);

        $log = $this->getLog();
        $this->assertCount(1, $log);
        $this->assertEquals([1, 2100, 40, null, null, null], [$log[0]['idsite'], $log[0]['lcp'], $log[0]['cls'], $log[0]['inp'], $log[0]['fcp'], $log[0]['ttfb']]);
        $this->assertSame('http://example.org/page', $log[0]['page_url']);
        $this->assertSame(self::DAY . ' 10:01:00', $log[0]['server_time']);
        $this->assertEquals(Db::fetchOne('SELECT idvisit FROM ' . Common::prefixTable('log_visit')), $log[0]['idvisit']);

        $summary = VisitsSummaryApi::getInstance()->get(1, 'day', self::DAY)->getFirstRow();
        $this->assertEquals([1, 1], [$summary->getColumn('nb_visits'), $summary->getColumn('nb_actions')]);
    }

    public function testWhatAPageTellsLaterBringsItsRowUpToDate()
    {
        $tracker = SiteWithVitals::startVisit(1);
        SiteWithVitals::trackVitals($tracker, SiteWithVitals::HOME, ['rwv_lcp' => 1800, 'rwv_cls' => 50, 'rwv_fcp' => 900, 'rwv_ttfb' => 200]);
        SiteWithVitals::trackVitals($tracker, SiteWithVitals::HOME, ['rwv_lcp' => 2600, 'rwv_cls' => 30, 'rwv_inp' => 120, 'rwv_fcp' => 5000, 'rwv_ttfb' => 5000]);
        SiteWithVitals::trackVitals($tracker, SiteWithVitals::HOME, ['rwv_cls' => 90, 'rwv_inp' => 80]);

        $log = $this->getLog();
        $this->assertCount(1, $log);
        // The latest largest paint, the worst shifts and response, and the first of what is fixed.
        $this->assertEquals([2600, 90, 120, 900, 200], [$log[0]['lcp'], $log[0]['cls'], $log[0]['inp'], $log[0]['fcp'], $log[0]['ttfb']]);
    }

    public function testAnElementFollowsItsValueAndThePageViewIsPoorOnceAValueIs()
    {
        $tracker = SiteWithVitals::startVisit(1);
        SiteWithVitals::trackVitals($tracker, SiteWithVitals::HOME, ['rwv_lcp' => 1800, 'rwv_lcp_e' => 'h1', 'rwv_inp' => 300, 'rwv_inp_e' => 'button.menu', 'rwv_cls' => 50, 'rwv_cls_e' => 'div.banner']);
        $this->assertEquals(0, $this->getLog()[0]['poor']);

        SiteWithVitals::trackVitals($tracker, SiteWithVitals::HOME, ['rwv_lcp' => 2600, 'rwv_lcp_e' => 'img.hero', 'rwv_inp' => 120, 'rwv_inp_e' => 'a.link', 'rwv_cls' => 400, 'rwv_cls_e' => 'div.ad']);

        $log = $this->getLog()[0];
        // The latest largest paint, the slowest response and the largest shifts.
        $this->assertSame(['img.hero', 'button.menu', 'div.ad'], [$log['lcp_element'], $log['inp_element'], $log['cls_element']]);
        $this->assertEquals(1, $log['poor']);
    }

    public function testTheElementsBehindAVitalOfAPageAreReportedWithTheirValues()
    {
        SiteWithVitals::trackVitalsOfEightPageViews();

        $elements = Request::processRequest('RebelWebVitals.getElements', [
            'idSite' => 1, 'period' => 'day', 'date' => self::DAY, 'page' => SiteWithVitals::SLOW, 'metric' => 'lcp', 'format_metrics' => 0,
        ]);

        $this->assertSame(['#main img.hero', 'h1'], $elements->getColumn('label'));
        $this->assertEquals([3, 1], $elements->getColumn('nb_vitals_pageviews'));
        $this->assertGreaterThan(4, $elements->getRowFromLabel('#main img.hero')->getColumn('lcp_p75'));
        $this->assertLessThan(4, $elements->getRowFromLabel('h1')->getColumn('lcp_p75'));
        $this->assertFalse($elements->getFirstRow()->getColumn('inp_p75'));
        $this->assertSame(['button.menu'], VitalsApi::getInstance()->getElements(1, 'day', self::DAY, SiteWithVitals::SLOW, 'inp')->getColumn('label'));
        $this->assertSame(0, VitalsApi::getInstance()->getElements(1, 'day', self::DAY, SiteWithVitals::HOME, 'lcp')->getRowsCount());
    }

    public function testTheElementsAreOfACoreVitalAndNeedViewAccess()
    {
        try {
            VitalsApi::getInstance()->getElements(1, 'day', self::DAY, SiteWithVitals::SLOW, 'fcp');
            $this->fail('A vital without elements was taken');
        } catch (\Exception $e) {
            $this->assertStringContainsString('lcp, inp and cls', $e->getMessage());
        }

        FakeAccess::$superUser = false;
        FakeAccess::$idSitesView = [1];
        $this->expectException(NoAccessException::class);
        VitalsApi::getInstance()->getElements(2, 'day', self::DAY, SiteWithVitals::SLOW, 'lcp');
    }

    public function testTheVisitsWithAPoorVitalCanBePickedWithASegment()
    {
        SiteWithVitals::trackVitalsOfEightPageViews();
        // A visit with a good page view and a poor one is one visit with a poor vital.
        $both = SiteWithVitals::startVisit(1);
        SiteWithVitals::trackVitals($both, SiteWithVitals::HOME, ['rwv_lcp' => 1000]);
        $both->setPageviewId('second');
        SiteWithVitals::trackVitals($both, SiteWithVitals::SLOW, ['rwv_cls' => 900]);
        // A visit that told no vitals is in neither.
        SiteWithVitals::startVisit(1);

        $visits = function (string $segment) {
            return VisitsSummaryApi::getInstance()->get(1, 'day', self::DAY, $segment)->getFirstRow()->getColumn('nb_visits');
        };

        // Of the slow page, 2800 ms is not poor by itself, but its shifts and responses are.
        $this->assertEquals([10, 5, 5], [$visits(''), $visits('webVitalsPoor==1'), $visits('webVitalsPoor==0')]);
        // A segment picks visits: the good page view of the visit with a poor one is counted too.
        $this->assertEquals(6, $this->report('get', 'day', 'webVitalsPoor==1')->getFirstRow()->getColumn('nb_vitals_pageviews'));
    }

    public function testTheVisitsCanBePickedByTheValueOfAVital()
    {
        SiteWithVitals::trackVitalsOfEightPageViews();
        $shifting = SiteWithVitals::startVisit(1);
        SiteWithVitals::trackVitals($shifting, SiteWithVitals::HOME, ['rwv_lcp' => 1000, 'rwv_cls' => 900, 'rwv_inp' => 40]);

        $visits = function (string $segment) {
            return VisitsSummaryApi::getInstance()->get(1, 'day', self::DAY, $segment)->getFirstRow()->getColumn('nb_visits');
        };

        // Of 1000, 1200, 1600, 1800, 2400, 2800, 4500, 5200 and 9000 ms.
        $this->assertEquals([3, 5], [$visits('webVitalsLcp>4000'), $visits('webVitalsLcp<=2400')]);
        $this->assertEquals(1, $visits('webVitalsCls>0.8;webVitalsInp<50'));
    }

    public function testAnotherPageViewOfTheVisitHasARowOfItsOwn()
    {
        $tracker = SiteWithVitals::startVisit(1);
        SiteWithVitals::trackVitals($tracker, SiteWithVitals::HOME, ['rwv_lcp' => 1800]);
        $tracker->setPageviewId('second');
        SiteWithVitals::trackVitals($tracker, SiteWithVitals::SLOW, ['rwv_lcp' => 5000]);

        $this->assertEquals([1800, 5000], array_column($this->getLog(), 'lcp'));
    }

    public function testTheWebsiteIsReportedWithTheValueThreeInFourPageViewsAreWithin()
    {
        SiteWithVitals::trackVitalsOfEightPageViews();

        $site = $this->report('get')->getFirstRow();

        $this->assertEquals(8, $site->getColumn('nb_vitals_pageviews'));
        // Of 1200, 1600, 1800, 2400, 2800, 4500, 5200 and 9000 ms the sixth is alone in the step from
        // 4000 to 5000, and is placed at its end.
        $this->assertEquals(5.0, $site->getColumn('lcp_p75'));
        $this->assertEquals([0.5, 0.375], [$site->getColumn('lcp_good_rate'), $site->getColumn('lcp_poor_rate')]);
        $this->assertEquals([0.5, 0.5], [$site->getColumn('cls_good_rate'), $site->getColumn('cls_poor_rate')]);
        // 9000 ms is in the step from 8000 to 12000.
        $this->assertEquals(1, $site->getColumn('nb_lcp_11'));
    }

    public function testEachPageIsReportedByItself()
    {
        SiteWithVitals::trackVitalsOfEightPageViews();

        $pages = $this->report('getPages');

        $this->assertEqualsCanonicalizing([SiteWithVitals::HOME, SiteWithVitals::SLOW], $pages->getColumn('label'));
        $home = $pages->getRowFromLabel(SiteWithVitals::HOME);
        $slow = $pages->getRowFromLabel(SiteWithVitals::SLOW);
        $this->assertEquals([4, 1.0, 0.0], [$home->getColumn('nb_vitals_pageviews'), $home->getColumn('lcp_good_rate'), $home->getColumn('inp_poor_rate')]);
        $this->assertEquals([0.0, 0.75, 1.0], [$slow->getColumn('lcp_good_rate'), $slow->getColumn('lcp_poor_rate'), $slow->getColumn('cls_poor_rate')]);
        $this->assertLessThanOrEqual(2.5, $home->getColumn('lcp_p75'));
        $this->assertGreaterThan(4, $slow->getColumn('lcp_p75'));
    }

    public function testAVitalNoPageViewToldHasNoValue()
    {
        SiteWithVitals::trackVitals(SiteWithVitals::startVisit(1), SiteWithVitals::HOME, ['rwv_lcp' => 1800]);

        $site = $this->report('get')->getFirstRow();

        // Three quarters into the step from 1500 to 2000.
        $this->assertEquals(1.875, $site->getColumn('lcp_p75'));
        $this->assertFalse($site->getColumn('inp_p75'));
        $this->assertFalse($site->getColumn('cls_good_rate'));
    }

    public function testTheKindsOfDeviceAreReported()
    {
        SiteWithVitals::trackVitalsOfEightPageViews();
        $phone = SiteWithVitals::startVisit(1, self::DAY, 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1');
        SiteWithVitals::trackVitals($phone, SiteWithVitals::HOME, ['rwv_lcp' => 7000]);

        $devices = $this->report('getDevices');

        $this->assertSame(['Desktop', 'Smartphone'], $devices->getColumn('label'));
        $this->assertEquals([8, 1], $devices->getColumn('nb_vitals_pageviews'));
        $this->assertEquals(1.0, $devices->getRowFromLabel('Smartphone')->getColumn('lcp_poor_rate'));
    }

    public function testTheBrowsersAndTheirVersionsAreReported()
    {
        SiteWithVitals::trackVitalsOfEightPageViews();
        $safari = SiteWithVitals::startVisit(1, self::DAY, 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1');
        SiteWithVitals::trackVitals($safari, SiteWithVitals::HOME, ['rwv_lcp' => 7000]);

        $browsers = $this->report('getBrowsers');
        $versions = $this->report('getBrowserVersions');

        $this->assertCount(2, $browsers->getRows());
        $this->assertEquals([8, 1], $browsers->getColumn('nb_vitals_pageviews'));
        $this->assertEquals(1.0, $browsers->getRowFromLabel('Mobile Safari')->getColumn('lcp_poor_rate'));
        $this->assertFalse($browsers->getRowFromLabel('Mobile Safari')->getColumn('inp_p75'));
        $this->assertEquals(1, $versions->getRowFromLabel('Mobile Safari 17.0')->getColumn('nb_vitals_pageviews'));
        $this->assertSame('plugins/Morpheus/icons/dist/browsers/MF.png', $browsers->getRowFromLabel('Mobile Safari')->getMetadata('logo'));
        $this->assertSame('plugins/Morpheus/icons/dist/browsers/MF.png', $versions->getRowFromLabel('Mobile Safari 17.0')->getMetadata('logo'));
    }

    public function testTheDaysOfAWeekAreAddedUpBeforeTheValueIsWorkedOut()
    {
        SiteWithVitals::trackVitalsOfEightPageViews('2024-03-04');
        SiteWithVitals::trackVitals(SiteWithVitals::startVisit(1), SiteWithVitals::HOME, ['rwv_lcp' => 300]);

        $week = $this->report('get', 'week')->getFirstRow();

        $this->assertEquals(9, $week->getColumn('nb_vitals_pageviews'));
        $this->assertEqualsWithDelta(5 / 9, $week->getColumn('lcp_good_rate'), 0.001);
    }

    public function testASegmentNarrowsThePageViewsThatAreCounted()
    {
        SiteWithVitals::trackVitalsOfEightPageViews();
        $phone = SiteWithVitals::startVisit(1, self::DAY, 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1');
        SiteWithVitals::trackVitals($phone, SiteWithVitals::HOME, ['rwv_lcp' => 7000]);
        $phone->setPageviewId('second');
        SiteWithVitals::trackVitals($phone, SiteWithVitals::SLOW, ['rwv_lcp' => 7000]);

        $site = $this->report('get', 'day', 'deviceType==smartphone')->getFirstRow();

        // Two page views of one visit are two.
        $this->assertEquals(2, $site->getColumn('nb_vitals_pageviews'));
    }

    public function testTheTableOfPagesHasTheValuesAsTexts()
    {
        SiteWithVitals::trackVitalsOfEightPageViews();

        $report = Request::processRequest('API.getProcessedReport', [
            'idSite' => 1, 'period' => 'day', 'date' => self::DAY, 'apiModule' => 'RebelWebVitals', 'apiAction' => 'getPages', 'format_metrics' => 1,
        ]);

        $home = $report['reportData']->getRowFromLabel(SiteWithVitals::HOME);
        $this->assertSame('LCP', $report['columns']['lcp_p75']);
        $this->assertSame(['88 ms', '0.02', '875 ms'], [$home->getColumn('inp_p75'), $home->getColumn('cls_p75'), $home->getColumn('fcp_p75')]);
    }

    public function testAPageCanBeFollowedOverTime()
    {
        SiteWithVitals::trackVitalsOfEightPageViews('2024-03-04');
        SiteWithVitals::trackVitals(SiteWithVitals::startVisit(1), SiteWithVitals::HOME, ['rwv_lcp' => 300]);

        $evolution = Request::processRequest('API.getRowEvolution', [
            'idSite' => 1, 'period' => 'day', 'date' => '2024-03-04,' . self::DAY, 'apiModule' => 'RebelWebVitals', 'apiAction' => 'getPages',
            'label' => urlencode(SiteWithVitals::HOME), 'format_metrics' => 0,
        ]);

        $this->assertEquals(4, $evolution['reportData']->getTable('2024-03-04')->getFirstRow()->getColumn('nb_vitals_pageviews'));
        $this->assertEquals(1, $evolution['reportData']->getTable(self::DAY)->getFirstRow()->getColumn('nb_vitals_pageviews'));
    }

    public function testAVisitDoesNotStoreMorePageViewsThanTheLimit()
    {
        $tracker = SiteWithVitals::startVisit(1);
        $table = Common::prefixTable(LogVitals::TABLE);
        Db::query(
            "INSERT INTO $table (idsite, idvisit, idvisitor, server_time, idpageview, lcp)
             SELECT 1, idvisit, idvisitor, '" . self::DAY . " 10:00:30', LPAD(n, 6, '0'), 100
               FROM " . Common::prefixTable('log_visit') . ", (SELECT a.n + b.n * 10 + c.n * 100 AS n FROM
                    (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) a,
                    (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7 UNION SELECT 8 UNION SELECT 9) b,
                    (SELECT 0 n UNION SELECT 1 UNION SELECT 2 UNION SELECT 3 UNION SELECT 4 UNION SELECT 5) c) numbers
              WHERE n <= 500"
        );

        SiteWithVitals::trackVitals($tracker, SiteWithVitals::HOME, ['rwv_lcp' => 1800]);

        $this->assertEquals(501, Db::fetchOne("SELECT COUNT(*) FROM $table"));
    }

    public function testTheVitalsOfAVisitAreDeletedWithIt()
    {
        SiteWithVitals::trackVitals(SiteWithVitals::startVisit(1), SiteWithVitals::HOME, ['rwv_lcp' => 1800]);
        SiteWithVitals::trackVitals(SiteWithVitals::startVisit(1), SiteWithVitals::HOME, ['rwv_lcp' => 1900]);
        $idVisit = Db::fetchOne('SELECT MIN(idvisit) FROM ' . Common::prefixTable('log_visit'));

        \Piwik\Container\StaticContainer::get(\Piwik\Plugins\PrivacyManager\Model\DataSubjects::class)->deleteDataSubjects([['idsite' => 1, 'idvisit' => $idVisit]]);

        $this->assertEquals([1900], array_column($this->getLog(), 'lcp'));
    }

    /**
     * @dataProvider getMethods
     */
    public function testTheReportsNeedViewAccessToTheirWebsite(string $method)
    {
        FakeAccess::$superUser = false;
        FakeAccess::$idSitesView = [1];
        $this->expectException(NoAccessException::class);

        VitalsApi::getInstance()->$method(2, 'day', self::DAY);
    }

    public function getMethods(): array
    {
        return [['get'], ['getPages'], ['getDevices'], ['getBrowsers'], ['getBrowserVersions']];
    }

    /**
     * The report as the API gives it, with the values that are worked out.
     */
    private function report(string $method, string $period = 'day', string $segment = ''): DataTable
    {
        return Request::processRequest('RebelWebVitals.' . $method, ['idSite' => 1, 'period' => $period, 'date' => self::DAY, 'segment' => $segment, 'format_metrics' => 0]);
    }

    private function getLog(): array
    {
        return Db::fetchAll('SELECT * FROM ' . Common::prefixTable(LogVitals::TABLE) . ' ORDER BY idlog');
    }

    public function provideContainerConfig()
    {
        return ['Piwik\Access' => new FakeAccess()];
    }
}
