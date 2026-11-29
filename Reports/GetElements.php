<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Reports;

use Piwik\Piwik;
use Piwik\Plugin\Report;
use Piwik\Plugins\RebelWebVitals\Categories\WebVitalsCategory;
use Piwik\Plugins\RebelWebVitals\Columns\Element;
use Piwik\Plugins\RebelWebVitals\RebelWebVitals;
use Piwik\Plugins\RebelWebVitals\RecordBuilders\Pages;

/**
 * The elements behind a vital on a page. It is asked for with a page and a vital, so it has no
 * page of its own and is not among the reports to pick from: it gives the API the values that
 * are worked out.
 */
class GetElements extends Report
{
    protected function init()
    {
        parent::init();

        $this->name = Piwik::translate('RebelWebVitals_ElementsBehindIt');
        $this->categoryId = WebVitalsCategory::ID;
        $this->dimension = new Element();
        $this->metrics = [Pages::MEASURED];
        $this->processedMetrics = RebelWebVitals::processedMetrics();
        $this->defaultSortColumn = Pages::MEASURED;
    }

    public function configureReportMetadata(&$availableReports, $infos)
    {
    }
}
