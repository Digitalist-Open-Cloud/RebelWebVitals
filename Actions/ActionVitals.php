<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Actions;

use Piwik\Date;
use Piwik\Plugins\RebelWebVitals\Dao\LogVitals;
use Piwik\Plugins\RebelWebVitals\Tracker\VitalsReport;
use Piwik\Tracker\Action;
use Piwik\Tracker\Request;
use Piwik\Tracker\Visitor;

/**
 * The web vitals of a page view. They are kept in the table of the plugin and not among the page
 * views and events of the visit.
 */
class ActionVitals extends Action
{
    public const TYPE_VITALS = 86;
    public const MAX_PAGE_VIEWS_PER_VISIT = 500;

    public function __construct(Request $request)
    {
        parent::__construct(self::TYPE_VITALS, $request);
    }

    public static function shouldHandle(Request $request)
    {
        return array_key_exists(VitalsReport::PARAMETER, $request->getParams());
    }

    protected function getActionsToLookup()
    {
        return [];
    }

    public function record(Visitor $visitor, $idReferrerActionUrl, $idReferrerActionName)
    {
        $idVisit = $visitor->getVisitorColumn('idvisit');
        $log = new LogVitals();

        $vitals = VitalsReport::fromRequestParams($this->request->getParams());
        // ponytail: counts the rows of the visit on every request, one or two for a page view.
        // Keep the count with the visit if tracking gets slow.
        if ($vitals === null || $log->countForVisit($idVisit) > self::MAX_PAGE_VIEWS_PER_VISIT) {
            return;
        }

        $log->record($vitals + [
            'idsite' => (int) $this->request->getIdSite(),
            'idvisit' => $idVisit,
            'idvisitor' => $visitor->getVisitorColumn('idvisitor'),
            'server_time' => Date::factory((int) $this->request->getCurrentTimestamp())->getDatetime(),
        ]);
    }
}
