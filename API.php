<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals;

use Piwik\Archive;
use Piwik\Common;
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

        $table = Archive::createDataTableFromArchive(Pages::SITE, $idSite, $period, $date, $segment);
        // The row is the website and needs no name: a graph would write the name before each vital.
        $table->filter('ColumnDelete', ['label']);

        return $table;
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
        return $this->ofVisits(Pages::DEVICES, 'getDeviceTypeLabel', 'getDeviceTypeLogo', $idSite, $period, $date, $segment);
    }

    /**
     * A row for each browser, the one with the most measured page views first.
     *
     * @param int $idSite
     * @param string $period
     * @param string $date
     * @param string|bool $segment
     * @return DataTable|DataTable\Map
     */
    public function getBrowsers($idSite, $period, $date, $segment = false)
    {
        return $this->ofVisits(Pages::BROWSERS, 'getBrowserName', 'getBrowserLogo', $idSite, $period, $date, $segment);
    }

    /**
     * A row for each version of each browser, the one with the most measured page views first.
     *
     * @param int $idSite
     * @param string $period
     * @param string $date
     * @param string|bool $segment
     * @return DataTable|DataTable\Map
     */
    public function getBrowserVersions($idSite, $period, $date, $segment = false)
    {
        return $this->ofVisits(Pages::BROWSER_VERSIONS, 'getBrowserNameWithVersion', 'getBrowserLogo', $idSite, $period, $date, $segment);
    }

    /**
     * A record whose labels are what Matomo stores about the device of a visit, with the names
     * and the icons Matomo has for them.
     *
     * @param int $idSite
     * @param string $period
     * @param string $date
     * @param string|bool $segment
     * @return DataTable|DataTable\Map
     */
    private function ofVisits(string $record, string $name, string $logo, $idSite, $period, $date, $segment)
    {
        Piwik::checkUserHasViewAccess($idSite);

        require_once PIWIK_INCLUDE_PATH . '/plugins/DevicesDetection/functions.php';

        $table = Archive::createDataTableFromArchive($record, $idSite, $period, $date, $segment);
        $table->filter('Sort', [Pages::MEASURED, 'desc']);
        $table->filter('ColumnCallbackAddMetadata', ['label', 'logo', 'Piwik\\Plugins\\DevicesDetection\\' . $logo]);
        $table->filter('ColumnCallbackReplace', ['label', 'Piwik\\Plugins\\DevicesDetection\\' . $name]);

        return $table;
    }

    /**
     * The elements behind the values of a Core Web Vital on a page, the one behind the most page
     * views first: the largest text or picture for lcp, what was clicked for inp, what moved for
     * cls. The label describes the element by its tag, ID and classes.
     *
     * @param int $idSite
     * @param string $period
     * @param string $date
     * @param string $page the label of the row of getPages
     * @param string $metric lcp, inp or cls
     * @param string|bool $segment
     * @return DataTable|DataTable\Map
     */
    public function getElements($idSite, $period, $date, $page, $metric, $segment = false)
    {
        Piwik::checkUserHasViewAccess($idSite);

        if (!in_array($metric, Vitals::CORE, true)) {
            throw new \Exception(Piwik::translate('RebelWebVitals_UnknownVital'));
        }
        // The page comes encoded for HTML through the API and as it is from PHP. It is stored encoded.
        $prefix = Common::sanitizeInputValue(Common::unsanitizeInputValue((string) $page)) . Pages::SEPARATOR . $metric . Pages::SEPARATOR;

        $table = Archive::createDataTableFromArchive(Pages::ELEMENTS, $idSite, $period, $date, $segment);
        $table->filter(function (DataTable $table) use ($prefix) {
            foreach ($table->getRows() as $id => $row) {
                $label = (string) $row->getColumn('label');
                if (strpos($label, $prefix) === 0) {
                    $row->setColumn('label', substr($label, strlen($prefix)));
                } else {
                    $table->deleteRow($id);
                }
            }
        });
        $table->filter('Sort', [Pages::MEASURED, 'desc']);

        return $table;
    }
}
