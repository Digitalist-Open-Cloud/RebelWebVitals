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
 * The share of the page views in which a vital was good, or poor.
 */
class Share extends ProcessedMetric
{
    private string $metric;
    private string $rating;

    /**
     * @param string $rating good or poor
     */
    public function __construct(string $metric, string $rating)
    {
        $this->metric = $metric;
        $this->rating = $rating;
    }

    public function getName()
    {
        return $this->metric . '_' . $this->rating . '_rate';
    }

    public function getTranslatedName()
    {
        return Piwik::translate('RebelWebVitals_Share' . ucfirst($this->rating), Piwik::translate('RebelWebVitals_' . ucfirst($this->metric)));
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
        $shares = Vitals::shares($this->metric, $counts);

        return $shares === null ? false : round($shares[$this->rating], 4);
    }

    public function format($value, Formatter $formatter)
    {
        return is_numeric($value) ? $formatter->getPrettyPercentFromQuotient($value) : '';
    }

    public function getSemanticType(): ?string
    {
        return Dimension::TYPE_PERCENT;
    }
}
