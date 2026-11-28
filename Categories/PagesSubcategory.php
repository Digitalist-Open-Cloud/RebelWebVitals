<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Categories;

use Piwik\Category\Subcategory;

class PagesSubcategory extends Subcategory
{
    public const ID = 'RebelWebVitals_Pages';

    protected $categoryId = WebVitalsCategory::ID;
    protected $id = self::ID;
    protected $order = 2;
}
