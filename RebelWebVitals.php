<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals;

use Piwik\Common;
use Piwik\Plugin;
use Piwik\Plugin\ProcessedMetric;
use Piwik\Plugins\RebelWebVitals\Dao\LogVitals;
use Piwik\Plugins\RebelWebVitals\Metrics\Percentile;
use Piwik\Plugins\RebelWebVitals\Metrics\Share;
use Piwik\Plugins\RebelWebVitals\RecordBuilders\Pages;

class RebelWebVitals extends Plugin
{
    public function registerEvents()
    {
        return [
            'AssetManager.getStylesheetFiles' => 'getStylesheetFiles',
            'AssetManager.getJavaScriptFiles' => 'getJavaScriptFiles',
            'Db.getTablesInstalled' => 'getTablesInstalled',
            'Metrics.getDefaultMetricTranslations' => 'addMetricTranslations',
            'Metrics.getDefaultMetricDocumentationTranslations' => 'addMetricDocumentationTranslations',
        ];
    }

    public function isTrackerPlugin()
    {
        return true;
    }

    public function install()
    {
        (new LogVitals())->install();
    }

    public function uninstall()
    {
        (new LogVitals())->uninstall();
    }

    /**
     * What is worked out for a row from the page views in each step of each vital.
     *
     * @return ProcessedMetric[]
     */
    public static function processedMetrics(): array
    {
        $metrics = [];
        foreach (array_keys(Vitals::METRICS) as $metric) {
            $metrics[] = new Percentile($metric);
            $metrics[] = new Share($metric, 'good');
            $metrics[] = new Share($metric, 'poor');
        }

        return $metrics;
    }

    public function getStylesheetFiles(&$stylesheets)
    {
        $stylesheets[] = 'plugins/RebelWebVitals/stylesheets/menuIcon.less';
        $stylesheets[] = 'plugins/RebelWebVitals/stylesheets/overview.less';
    }

    public function getJavaScriptFiles(&$files)
    {
        $files[] = 'plugins/RebelWebVitals/javascripts/overview.js';
    }

    public function addMetricTranslations(&$translations)
    {
        $translations[Pages::MEASURED] = 'RebelWebVitals_Measured';
    }

    public function addMetricDocumentationTranslations(&$translations)
    {
        $translations[Pages::MEASURED] = 'RebelWebVitals_MeasuredDocumentation';
    }

    public function getTablesInstalled(&$tables)
    {
        $tables[] = Common::prefixTable(LogVitals::TABLE);
    }
}
