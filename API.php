<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals;

use Piwik\Archive;
use Piwik\DataTable;
use Piwik\Piwik;
use Piwik\Plugins\RebelWebVitals\RecordBuilders\Pages;

/**
 * The web vitals real visitors had on the pages of a website.
 *
 * Every row has nb_vitals_pageviews, the page views that told a vital, and for each of lcp, inp,
 * cls, fcp and ttfb the page views in each step of its values: nb_lcp_0 to nb_lcp_12. The steps are
 * in Vitals::METRICS.
 *
 * Asked for through the API a row also has, for each vital, lcp_p75 (the value three in four page
 * views are within, in seconds, and for cls its score), lcp_good_rate and lcp_poor_rate. They are
 * numbers with format_metrics=0 and texts otherwise. A vital no page view told has none of them.
 *
 * @method static API getInstance()
 */
class API extends \Piwik\Plugin\API
{
    /**
     * The web vitals of the whole website, as one row.
     *
     * @param int $idSite
     * @param string $period
     * @param string $date
     * @param string|bool $segment
     * @return DataTable|DataTable\Map
     */
    public function get($idSite, $period, $date, $segment = false)
    {
        Piwik::checkUserHasViewAccess($idSite);

        return Archive::createDataTableFromArchive(Pages::SITE, $idSite, $period, $date, $segment);
    }

    /**
     * A row for each page, the one with the most measured page views first. The label is the
     * address of the page without what follows ? and #.
     *
     * @param int $idSite
     * @param string $period
     * @param string $date
     * @param string|bool $segment
     * @return DataTable|DataTable\Map
     */
    public function getPages($idSite, $period, $date, $segment = false)
    {
        Piwik::checkUserHasViewAccess($idSite);

        $table = Archive::createDataTableFromArchive(Pages::PAGES, $idSite, $period, $date, $segment);
        $table->filter('Sort', [Pages::MEASURED, 'desc']);

        return $table;
    }

    /**
     * A row for each kind of device, the one with the most measured page views first.
     *
     * @param int $idSite
     * @param string $period
     * @param string $date
     * @param string|bool $segment
     * @return DataTable|DataTable\Map
     */
    public function getDevices($idSite, $period, $date, $segment = false)
    {
        Piwik::checkUserHasViewAccess($idSite);

        require_once PIWIK_INCLUDE_PATH . '/plugins/DevicesDetection/functions.php';

        $table = Archive::createDataTableFromArchive(Pages::DEVICES, $idSite, $period, $date, $segment);
        $table->filter('Sort', [Pages::MEASURED, 'desc']);
        $table->filter('ColumnCallbackReplace', ['label', 'Piwik\\Plugins\\DevicesDetection\\getDeviceTypeLabel']);

        return $table;
    }
}
