<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Columns;

use Piwik\Columns\Dimension;
use Piwik\Piwik;

class BrowserVersion extends Dimension
{
    protected $type = self::TYPE_TEXT;

    public function getName()
    {
        return Piwik::translate('DevicesDetection_BrowserVersion');
    }
}
