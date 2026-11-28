<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Categories;

use Piwik\Category\Category;

class WebVitalsCategory extends Category
{
    public const ID = 'RebelWebVitals_WebVitals';

    protected $id = self::ID;
    protected $order = 16;
    protected $icon = 'rebelWebVitalsIcon';
}
