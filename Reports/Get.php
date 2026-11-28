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
use Piwik\Plugins\RebelWebVitals\RebelWebVitals;
use Piwik\Plugins\RebelWebVitals\RecordBuilders\Pages;

/**
 * The web vitals of the whole website. It has no page of its own: it gives the API the values
 * that are worked out, and scheduled reports something to send.
 */
class Get extends Report
{
    protected function init()
    {
        parent::init();

        $this->name = Piwik::translate('RebelWebVitals_WebVitals');
        $this->documentation = Piwik::translate('RebelWebVitals_SiteReportDocumentation');
        $this->categoryId = WebVitalsCategory::ID;
        $this->metrics = [Pages::MEASURED];
        $this->processedMetrics = RebelWebVitals::processedMetrics();
        $this->order = 0;
    }
}
