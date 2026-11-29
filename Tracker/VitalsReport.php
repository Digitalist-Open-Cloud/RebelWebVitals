<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Tracker;

use Piwik\Common;
use Piwik\Plugins\RebelWebVitals\Vitals;

/**
 * What a browser sent about the web vitals of a page view. Nothing in it can be trusted.
 */
class VitalsReport
{
    public const PARAMETER = 'rwv';

    // Ten minutes, and a score of a hundred: more than that is not a measurement.
    private const MAX_VALUE = 600000;
    private const MAX_CLS = 100000;
    private const MAX_ADDRESS = 500;
    private const MAX_ELEMENT = 100;

    /**
     * The columns to store, or null when the request holds no page view with a vital.
     *
     * @param array<string, mixed> $params
     * @return array<string, int|string|null>|null
     */
    public static function fromRequestParams(array $params): ?array
    {
        $idPageView = $params['pv_id'] ?? '';
        if (!array_key_exists(self::PARAMETER, $params) || !is_string($idPageView) || preg_match('/^[a-zA-Z0-9]{1,6}$/', $idPageView) !== 1) {
            return null;
        }

        $row = ['idpageview' => $idPageView, 'page_url' => self::address($params)];
        $measured = false;
        foreach (array_keys(Vitals::METRICS) as $metric) {
            $value = $params[self::PARAMETER . '_' . $metric] ?? null;
            $row[$metric] = is_numeric($value) && $value >= 0 ? (int) min($metric === 'cls' ? self::MAX_CLS : self::MAX_VALUE, round((float) $value)) : null;
            $measured = $measured || $row[$metric] !== null;
        }
        foreach (Vitals::CORE as $metric) {
            $row[$metric . '_element'] = $row[$metric] === null ? '' : self::element($params[self::PARAMETER . '_' . $metric . '_e'] ?? '');
        }

        return $measured ? $row : null;
    }

    /**
     * The element behind a value as the tracker describes it: tag names, IDs and classes, such as
     * "#main img.hero". Anything else is not kept, and neither is a name with four digits in a
     * row, which can be the number of a person or a case.
     *
     * @param mixed $element
     */
    private static function element($element): string
    {
        if (!is_string($element) || strlen($element) > self::MAX_ELEMENT || preg_match('/^[A-Za-z0-9_#. -]+$/D', $element) !== 1 || preg_match('/[0-9]{4}/', $element) === 1) {
            return '';
        }

        return trim($element);
    }

    /**
     * The page the vitals were measured on: the address the tracker noted when the page loaded,
     * as a page that changes its address without loading is another page by the time it sends.
     * What follows ? and # can hold personal data and is not needed to find the page.
     *
     * @param array<string, mixed> $params
     */
    private static function address(array $params): string
    {
        $address = $params[self::PARAMETER . '_u'] ?? '';
        if (!is_string($address) || preg_match('~^https?://~i', $address) !== 1) {
            $address = is_string($params['url'] ?? null) ? $params['url'] : '';
        }
        $address = mb_substr(mb_scrub((string) preg_split('/[?#]/', $address)[0], 'UTF-8'), 0, self::MAX_ADDRESS, 'UTF-8');

        // Stored encoded for HTML, as Matomo stores what the tracker receives.
        return mb_substr(Common::sanitizeInputValue($address), 0, self::MAX_ADDRESS, 'UTF-8');
    }
}
