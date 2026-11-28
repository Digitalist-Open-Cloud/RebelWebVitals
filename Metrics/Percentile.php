<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Metrics;

use Piwik\Columns\Dimension;
use Piwik\DataTable\Row;
use Piwik\Metrics\Formatter;
use Piwik\Piwik;
use Piwik\Plugin\ProcessedMetric;
use Piwik\Plugins\RebelWebVitals\Vitals;

/**
 * The value of a vital that three in four page views are within: seconds, and for cls its score.
 */
class Percentile extends ProcessedMetric
{
    private string $metric;

    public function __construct(string $metric)
    {
        $this->metric = $metric;
    }

    public function getName()
    {
        return $this->metric . '_p75';
    }

    public function getTranslatedName()
    {
        return Piwik::translate('RebelWebVitals_' . ucfirst($this->metric));
    }

    public function getDocumentation()
    {
        return Piwik::translate('RebelWebVitals_' . ucfirst($this->metric) . 'Documentation');
    }

    public function getDependentMetrics()
    {
        return Vitals::columns($this->metric);
    }

    public function compute(Row $row)
    {
        $counts = [];
        foreach (Vitals::columns($this->metric) as $column) {
            $counts[] = (int) self::getMetric($row, $column);
        }
        $value = Vitals::percentile($this->metric, $counts);

        // A row without a measurement of this vital has no value, which is not the value 0.
        return $value === null ? false : round($value / 1000, 3);
    }

    public function format($value, Formatter $formatter)
    {
        if (!is_numeric($value)) {
            return '';
        }
        if ($this->metric === 'cls') {
            return number_format((float) $value, 2, '.', '');
        }

        return $value < 1 ? round($value * 1000) . ' ms' : number_format((float) $value, 2, '.', '') . ' s';
    }

    public function getSemanticType(): ?string
    {
        return $this->metric === 'cls' ? Dimension::TYPE_NUMBER : Dimension::TYPE_DURATION_S;
    }
}
