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

class Cls extends Dimension
{
    protected $type = self::TYPE_NUMBER;
    protected $dbTableName = LogVitals::TABLE;
    protected $columnName = 'cls';
    protected $segmentName = 'webVitalsCls';
    protected $nameSingular = 'RebelWebVitals_DimensionCls';
    protected $namePlural = 'RebelWebVitals_DimensionCls';
    protected $category = WebVitalsCategory::ID;
    protected $acceptValues = '0.1, 0.25';

    public function __construct()
    {
        $this->sqlFilterValue = [self::class, 'stored'];
    }

    /**
     * The score a segment asks for, as it is stored: in thousandths.
     *
     * @param mixed $score
     */
    public static function stored($score): int
    {
        return (int) round((float) $score * 1000);
    }
}
