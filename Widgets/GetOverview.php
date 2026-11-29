<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Widgets;

use Piwik\Piwik;
use Piwik\Plugins\RebelWebVitals\Categories\OverviewSubcategory;
use Piwik\Plugins\RebelWebVitals\Categories\WebVitalsCategory;
use Piwik\Plugins\RebelWebVitals\Vitals;
use Piwik\Request;
use Piwik\Widget\Widget;
use Piwik\Widget\WidgetConfig;

/**
 * Whether the website passes the Core Web Vitals, and each vital with its value. Its script asks
 * the API for them. The pages that need work are the same template with another part.
 */
class GetOverview extends Widget
{
    protected const PART = 'score';
    protected const NAME = WebVitalsCategory::ID;
    protected const ORDER = 1;

    private const TEXTS = [
        'passes', 'passesNot', 'overItsLimit', 'goodOf', 'goodWithin', 'measuredPageViews', 'shareGood', 'sharePoor', 'byDevice',
        'page', 'measured', 'holdsItBack', 'allPagesPass', 'element', 'elementsHelp', 'elementsLcp', 'elementsInp', 'elementsCls',
        'detailTitle', 'detailValue', 'detailOf', 'splitGood', 'splitMid', 'splitPoor',
        'lcp', 'inp', 'cls', 'fcp', 'ttfb', 'lcpWhat', 'inpWhat', 'clsWhat', 'fcpWhat', 'ttfbWhat',
    ];

    public static function configure(WidgetConfig $config)
    {
        $config->setCategoryId(WebVitalsCategory::ID);
        $config->setSubcategoryId(OverviewSubcategory::ID);
        $config->setName(static::NAME);
        $config->setIsWide();
        $config->setOrder(static::ORDER);
    }

    public function render()
    {
        Piwik::checkUserHasViewAccess(Request::fromRequest()->getIntegerParameter('idSite', 0));

        $texts = ['noData' => Piwik::translate('RebelWebVitals_NoData')];
        foreach (self::TEXTS as $text) {
            $texts[$text] = Piwik::translate('RebelWebVitals_' . ucfirst($text));
        }

        return $this->renderTemplate('overview', ['texts' => $texts, 'part' => static::PART, 'metrics' => Vitals::METRICS, 'core' => Vitals::CORE]);
    }
}
