<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals;

use Piwik\Piwik;
use Piwik\Request;

class Controller extends \Piwik\Plugin\Controller
{
    /**
     * The web vitals of the website over the latest periods, as the graph of Matomo: a point
     * opens its period, and the vitals to draw are picked in the graph.
     *
     * @return string|void
     */
    public function getEvolutionGraph()
    {
        $this->checkSitePermission();

        $selectable = [];
        foreach (RebelWebVitals::processedMetrics() as $metric) {
            $selectable[] = $metric->getName();
        }
        $columns = Request::fromRequest()->getParameter('columns', '');
        $columns = is_string($columns) && $columns !== '' ? array_values(array_intersect(Piwik::getArrayFromApiParameter($columns), $selectable)) : [];

        $view = $this->getLastUnitGraphAcrossPlugins(
            $this->pluginName,
            __FUNCTION__,
            $columns ?: ['lcp_p75'],
            $selectable,
            Piwik::translate('RebelWebVitals_SiteReportDocumentation'),
            'RebelWebVitals.get'
        );

        return $this->renderView($view);
    }
}
