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

class Lcp extends Dimension
{
    protected $type = self::TYPE_NUMBER;
    protected $dbTableName = LogVitals::TABLE;
    protected $columnName = 'lcp';
    protected $segmentName = 'webVitalsLcp';
    protected $nameSingular = 'RebelWebVitals_DimensionLcp';
    protected $namePlural = 'RebelWebVitals_DimensionLcp';
    protected $category = WebVitalsCategory::ID;
    protected $acceptValues = '2500, 4000';
}
