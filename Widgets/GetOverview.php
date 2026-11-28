<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Widgets;

use Piwik\Period\Factory as PeriodFactory;
use Piwik\Piwik;
use Piwik\Plugins\RebelWebVitals\Categories\OverviewSubcategory;
use Piwik\Plugins\RebelWebVitals\Categories\WebVitalsCategory;
use Piwik\Plugins\RebelWebVitals\Vitals;
use Piwik\Request;
use Piwik\Site;
use Piwik\Widget\Widget;
use Piwik\Widget\WidgetConfig;

/**
 * The page of the website's web vitals. Its script asks the API for them.
 */
class GetOverview extends Widget
{
    // The periods a vital is shown over, the one of the page included.
    private const PERIODS_OVER_TIME = 12;

    private const TEXTS = [
        'passes', 'passesNot', 'overItsLimit', 'goodOf', 'goodWithin', 'measuredPageViews', 'shareGood', 'sharePoor', 'byDevice',
        'page', 'measured', 'holdsItBack', 'allPagesPass', 'spreadOf', 'over', 'valueAt',
        'lcp', 'inp', 'cls', 'fcp', 'ttfb', 'lcpWhat', 'inpWhat', 'clsWhat', 'fcpWhat', 'ttfbWhat',
    ];

    public static function configure(WidgetConfig $config)
    {
        $config->setCategoryId(WebVitalsCategory::ID);
        $config->setSubcategoryId(OverviewSubcategory::ID);
        $config->setName(WebVitalsCategory::ID);
        $config->setIsWide();
        $config->setOrder(1);
    }

    public function render()
    {
        $request = Request::fromRequest();
        $idSite = $request->getIntegerParameter('idSite', 0);
        Piwik::checkUserHasViewAccess($idSite);

        // A range has no periods before it to compare with.
        $period = $request->getStringParameter('period', '');
        $overTime = '';
        if ($period !== 'range') {
            $end = PeriodFactory::makePeriodFromQueryParams(Site::getTimezoneFor($idSite), $period, $request->getStringParameter('date', 'today'))->getDateStart();
            $overTime = $end->subPeriod(self::PERIODS_OVER_TIME - 1, $period)->toString() . ',' . $end->toString();
        }

        $texts = ['noData' => Piwik::translate('RebelWebVitals_NoData')];
        foreach (self::TEXTS as $text) {
            $texts[$text] = Piwik::translate('RebelWebVitals_' . ucfirst($text));
        }

        return $this->renderTemplate('overview', ['texts' => $texts, 'overTime' => $overTime, 'metrics' => Vitals::METRICS, 'core' => Vitals::CORE]);
    }
}
