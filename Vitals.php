<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals;

/**
 * The web vitals that are measured, and how their values are counted.
 *
 * A percentile can not be added up over days, websites or pages. So the values of a vital are
 * counted in steps, the counts are added up, and the percentile is worked out from the counts
 * when it is asked for. The limits of "good" and "poor" are among the steps, so the shares of
 * them are exact.
 */
class Vitals
{
    // Three in four page views are as fast as this or faster.
    public const PERCENTILE = 0.75;

    /**
     * For each vital: the upper limits of its steps, the limit a good value is within and the
     * limit a poor value is over. Milliseconds, and for cls thousandths of its score. A value over
     * the last limit is in one more step.
     */
    public const METRICS = [
        'lcp' => ['steps' => [500, 1000, 1500, 2000, 2500, 3000, 3500, 4000, 5000, 6000, 8000, 12000], 'good' => 2500, 'poor' => 4000],
        'inp' => ['steps' => [50, 100, 150, 200, 300, 400, 500, 700, 1000, 1500, 2500, 5000], 'good' => 200, 'poor' => 500],
        'cls' => ['steps' => [10, 25, 50, 75, 100, 150, 200, 250, 350, 500, 750, 1000], 'good' => 100, 'poor' => 250],
        'fcp' => ['steps' => [500, 1000, 1400, 1800, 2200, 2600, 3000, 3500, 4000, 5000, 7000, 10000], 'good' => 1800, 'poor' => 3000],
        'ttfb' => ['steps' => [100, 200, 400, 600, 800, 1000, 1200, 1500, 1800, 2500, 4000, 8000], 'good' => 800, 'poor' => 1800],
    ];

    // The vitals that decide whether a page passes.
    public const CORE = ['lcp', 'inp', 'cls'];

    public const STEPS = 13;

    /**
     * Whether one of the vitals that decide is poor in a page view. A vital that was not measured
     * is not poor.
     *
     * @param array<string, mixed> $values the value of each vital, as it is counted
     */
    public static function hasPoorCoreVital(array $values): bool
    {
        foreach (self::CORE as $metric) {
            if (($values[$metric] ?? 0) > self::METRICS[$metric]['poor']) {
                return true;
            }
        }

        return false;
    }

    /**
     * The column with the page views whose value of a vital is in a step, 0 for the lowest.
     */
    public static function column(string $metric, int $step): string
    {
        return 'nb_' . $metric . '_' . $step;
    }

    /**
     * @return string[]
     */
    public static function columns(string $metric): array
    {
        $columns = [];
        for ($step = 0; $step < self::STEPS; $step++) {
            $columns[] = self::column($metric, $step);
        }

        return $columns;
    }

    /**
     * The value three in four page views are within, or null without page views. It is placed
     * within its step as if the values were spread evenly over it. In the last step, which has no
     * upper limit, it is the lower limit: the true value is that or more.
     *
     * @param array<int, int|float> $counts the page views in each step
     */
    public static function percentile(string $metric, array $counts): ?float
    {
        $steps = self::METRICS[$metric]['steps'];
        $total = array_sum($counts);
        if ($total <= 0) {
            return null;
        }

        $wanted = self::PERCENTILE * $total;
        $before = 0;
        foreach (array_values($counts) as $step => $count) {
            if ($count > 0 && $before + $count >= $wanted) {
                $from = $step > 0 ? $steps[$step - 1] : 0;
                if (!isset($steps[$step])) {
                    return (float) $from;
                }

                return $from + ($steps[$step] - $from) * ($wanted - $before) / $count;
            }
            $before += $count;
        }

        return (float) end($steps);
    }

    /**
     * The share of the page views with a good value and with a poor one, or null without page views.
     *
     * @param array<int, int|float> $counts
     * @return array{good: float, poor: float}|null
     */
    public static function shares(string $metric, array $counts): ?array
    {
        $definition = self::METRICS[$metric];
        $total = array_sum($counts);
        if ($total <= 0) {
            return null;
        }

        $good = 0;
        $poor = 0;
        foreach (array_values($counts) as $step => $count) {
            $upper = $definition['steps'][$step] ?? PHP_INT_MAX;
            if ($upper <= $definition['good']) {
                $good += $count;
            } elseif ($upper > $definition['poor']) {
                $poor += $count;
            }
        }

        return ['good' => $good / $total, 'poor' => $poor / $total];
    }

    /**
     * good, needs_improvement or poor, as the limits of the vital say of a value.
     */
    public static function rating(string $metric, float $value): string
    {
        $definition = self::METRICS[$metric];
        if ($value <= $definition['good']) {
            return 'good';
        }

        return $value <= $definition['poor'] ? 'needs_improvement' : 'poor';
    }
}
