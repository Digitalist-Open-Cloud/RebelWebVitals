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

class Inp extends Dimension
{
    protected $type = self::TYPE_NUMBER;
    protected $dbTableName = LogVitals::TABLE;
    protected $columnName = 'inp';
    protected $segmentName = 'webVitalsInp';
    protected $nameSingular = 'RebelWebVitals_DimensionInp';
    protected $namePlural = 'RebelWebVitals_DimensionInp';
    protected $category = WebVitalsCategory::ID;
    protected $acceptValues = '200, 500';
}
