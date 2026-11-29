<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Columns;

use Piwik\Columns\Dimension;
use Piwik\Plugins\RebelWebVitals\Categories\WebVitalsCategory;
use Piwik\Plugins\RebelWebVitals\Dao\LogVitals;

/**
 * Whether a page view of the visit had a poor Core Web Vital: 1 for the visits that had one, 0
 * for the visits with a measured page view that had none.
 */
class PoorVital extends Dimension
{
    protected $type = self::TYPE_BOOL;
    protected $dbTableName = LogVitals::TABLE;
    protected $columnName = 'poor';
    protected $segmentName = 'webVitalsPoor';
    protected $nameSingular = 'RebelWebVitals_DimensionPoor';
    protected $namePlural = 'RebelWebVitals_DimensionPoor';
    protected $category = WebVitalsCategory::ID;
    protected $acceptValues = '1, 0';

    public function __construct()
    {
        $this->suggestedValuesCallback = function () {
            return ['1', '0'];
        };
    }
}
