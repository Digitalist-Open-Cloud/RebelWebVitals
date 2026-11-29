<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Widgets;

class GetPagesToFix extends GetOverview
{
    protected const PART = 'pages';
    protected const NAME = 'RebelWebVitals_PagesThatNeedWork';
    protected const ORDER = 3;
}
