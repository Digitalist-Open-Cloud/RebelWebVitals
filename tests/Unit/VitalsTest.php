<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\tests\Unit;

use PHPUnit\Framework\TestCase;
use Piwik\Plugins\RebelWebVitals\Tracker\VitalsReport;
use Piwik\Plugins\RebelWebVitals\Vitals;

/**
 * @group RebelWebVitals
 * @group Plugins
 */
class VitalsTest extends TestCase
{
    public function testEveryVitalHasAStepForEachOfItsLimitsAndOneOver()
    {
        foreach (Vitals::METRICS as $metric => $definition) {
            $this->assertCount(Vitals::STEPS - 1, $definition['steps'], $metric);
            $this->assertSame($definition['steps'], array_values(array_unique($definition['steps'])), $metric);
            $sorted = $definition['steps'];
            sort($sorted);
            $this->assertSame($sorted, $definition['steps'], $metric);
            // The shares of good and poor are exact only when their limits are limits of steps.
            $this->assertContains($definition['good'], $definition['steps'], $metric);
            $this->assertContains($definition['poor'], $definition['steps'], $metric);
        }
    }

    public function testThePercentileIsPlacedWithinItsStep()
    {
        // Four page views from 2000 to 2500 ms: three of four are within 2375.
        $this->assertSame(2375.0, Vitals::percentile('lcp', $this->counts([4 => 4])));
        // Two fast ones and two slow ones: the third is halfway into the step from 4000 to 5000.
        $this->assertSame(4500.0, Vitals::percentile('lcp', $this->counts([0 => 2, 8 => 2])));
    }

    public function testThePercentileOfValuesOverTheLastLimitIsThatLimit()
    {
        $this->assertSame(12000.0, Vitals::percentile('lcp', $this->counts([12 => 5])));
    }

    public function testWithoutPageViewsThereIsNoPercentileAndNoShares()
    {
        $this->assertNull(Vitals::percentile('inp', $this->counts([])));
        $this->assertNull(Vitals::shares('inp', $this->counts([])));
    }

    public function testTheSharesOfGoodAndPoorFollowTheLimits()
    {
        // lcp: good within 2500 (steps 0 to 4), poor over 4000 (steps 8 and up).
        $shares = Vitals::shares('lcp', $this->counts([4 => 5, 5 => 3, 7 => 1, 8 => 1]));

        $this->assertSame(['good' => 0.5, 'poor' => 0.1], $shares);
    }

    public function testAValueIsRatedByTheLimits()
    {
        $this->assertSame(['good', 'needs_improvement', 'poor'], [Vitals::rating('cls', 100), Vitals::rating('cls', 101), Vitals::rating('cls', 251)]);
    }

    public function testThePageViewOfARequestIsRead()
    {
        $row = VitalsReport::fromRequestParams([
            'rwv' => '1', 'pv_id' => 'aB12cd', 'rwv_lcp' => '2400.4', 'rwv_cls' => '87', 'rwv_inp' => '', 'rwv_fcp' => 'fast', 'rwv_ttfb' => '-5',
            'rwv_u' => "https://example.org/o'neil/page?email=a@example.org#top", 'url' => 'https://example.org/other',
        ]);

        $this->assertSame([
            'idpageview' => 'aB12cd', 'page_url' => 'https://example.org/o&#039;neil/page',
            'lcp' => 2400, 'inp' => null, 'cls' => 87, 'fcp' => null, 'ttfb' => null,
            'lcp_element' => '', 'inp_element' => '', 'cls_element' => '',
        ], $row);
    }

    public function testValuesThatCanNotBeRightAreBroughtWithinTheirLimitsAndAWrongAddressIsNotKept()
    {
        $row = VitalsReport::fromRequestParams(['rwv' => '1', 'pv_id' => 'abc', 'rwv_lcp' => '99999999', 'rwv_cls' => '99999999', 'rwv_u' => 'javascript:alert(1)', 'url' => 'https://example.org/page?x=1']);

        $this->assertSame([600000, 100000, 'https://example.org/page'], [$row['lcp'], $row['cls'], $row['page_url']]);
    }

    /**
     * @dataProvider getElements
     */
    public function testTheElementBehindAValueIsKeptOnlyWhenItIsTagsIdsAndClasses(string $sent, string $kept)
    {
        $row = VitalsReport::fromRequestParams(['rwv' => '1', 'pv_id' => 'abc', 'rwv_lcp' => '100', 'rwv_lcp_e' => $sent, 'rwv_inp_e' => 'button']);

        $this->assertSame($kept, $row['lcp_element']);
        // An element without its value says nothing.
        $this->assertSame('', $row['inp_element']);
    }

    public function getElements(): array
    {
        return [
            ['#main img.hero', '#main img.hero'],
            ['h1', 'h1'],
            ['<img src=x onerror=alert(1)>', ''],
            ['a[href="mailto:a@example.org"]', ''],
            ['div#customer-19871203', ''],
            [str_repeat('div.a ', 20), ''],
        ];
    }

    public function testAPageViewIsPoorWhenACoreVitalIsOverItsLimit()
    {
        $this->assertTrue(Vitals::hasPoorCoreVital(['lcp' => 4001, 'inp' => 100, 'cls' => null]));
        $this->assertFalse(Vitals::hasPoorCoreVital(['lcp' => 4000, 'inp' => null, 'cls' => 250, 'fcp' => 9000, 'ttfb' => 9000]));
    }

    /**
     * @dataProvider getRequestsWithoutAPageView
     */
    public function testARequestWithoutAVitalOrAPageViewIsNotRead(array $params)
    {
        $this->assertNull(VitalsReport::fromRequestParams($params));
    }

    public function getRequestsWithoutAPageView(): array
    {
        return [
            'not about vitals' => [['pv_id' => 'abc', 'rwv_lcp' => '100']],
            'no vital' => [['rwv' => '1', 'pv_id' => 'abc']],
            'no page view' => [['rwv' => '1', 'rwv_lcp' => '100']],
            'a page view that is no ID' => [['rwv' => '1', 'pv_id' => "x' OR 1=1", 'rwv_lcp' => '100']],
            'a page view that is a list' => [['rwv' => '1', 'pv_id' => ['a'], 'rwv_lcp' => '100']],
        ];
    }

    /**
     * @param array<int, int> $some
     * @return int[]
     */
    private function counts(array $some): array
    {
        return array_replace(array_fill(0, Vitals::STEPS, 0), $some);
    }
}
