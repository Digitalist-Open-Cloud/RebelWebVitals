<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Tracker;

use Piwik\Plugins\RebelWebVitals\Dao\LogVitals;
use Piwik\Tracker\LogTable;

class VitalsLogTable extends LogTable
{
    public function getName()
    {
        return LogVitals::TABLE;
    }

    public function getIdColumn()
    {
        return 'idlog';
    }

    public function getPrimaryKey()
    {
        return ['idlog'];
    }

    public function getColumnToJoinOnIdVisit()
    {
        return 'idvisit';
    }

    public function getDateTimeColumn()
    {
        return 'server_time';
    }

    public function hasIdVisitorColumn(): bool
    {
        return true;
    }

    // A visit has a row for each of its page views, so a report about visits counts the visit once.
    public function shouldJoinWithSubSelect()
    {
        return true;
    }
}
