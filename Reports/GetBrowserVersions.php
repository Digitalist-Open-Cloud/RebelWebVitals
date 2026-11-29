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
use Piwik\Plugin\ViewDataTable;
use Piwik\Plugins\RebelWebVitals\Categories\WebVitalsCategory;
use Piwik\Plugins\RebelWebVitals\Categories\BrowsersSubcategory;
use Piwik\Plugins\RebelWebVitals\Columns\BrowserVersion;
use Piwik\Plugins\RebelWebVitals\RebelWebVitals;
use Piwik\Plugins\RebelWebVitals\RecordBuilders\Pages;
use Piwik\Report\ReportWidgetFactory;
use Piwik\Widget\WidgetsList;

/**
 * The web vitals of each version of each browser as a table of Matomo.
 */
class GetBrowserVersions extends Report
{
    protected function init()
    {
        parent::init();

        $this->name = Piwik::translate('RebelWebVitals_BrowserVersionsReport');
        $this->documentation = Piwik::translate('RebelWebVitals_BrowserVersionsReportDocumentation');
        $this->categoryId = WebVitalsCategory::ID;
        $this->subcategoryId = BrowsersSubcategory::ID;
        $this->dimension = new BrowserVersion();
        $this->metrics = [Pages::MEASURED];
        $this->processedMetrics = RebelWebVitals::processedMetrics();
        $this->defaultSortColumn = Pages::MEASURED;
        $this->order = 4;
    }

    public function configureWidgets(WidgetsList $widgetsList, ReportWidgetFactory $factory)
    {
        $widgetsList->addWidgetConfig($factory->createWidget()->setIsWide());
    }

    public function configureView(ViewDataTable $view)
    {
        $view->config->columns_to_display = ['label', Pages::MEASURED, 'lcp_p75', 'inp_p75', 'cls_p75', 'fcp_p75', 'ttfb_p75'];
        $view->config->addTranslation('label', $this->dimension->getName());
        $view->requestConfig->filter_sort_column = Pages::MEASURED;
        $view->requestConfig->filter_sort_order = 'desc';
        $view->config->show_all_views_icons = false;
        $view->config->show_exclude_low_population = false;
        $view->config->show_flatten_table = false;
    }
}
