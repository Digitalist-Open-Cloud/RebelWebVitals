<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\Dao;

use Piwik\Common;
use Piwik\Db;
use Piwik\DbHelper;
use Piwik\Plugins\RebelWebVitals\Vitals;

/**
 * One row for each page view that told its web vitals. A vital the browser could not measure is
 * NULL. Milliseconds, and for cls thousandths of its score. `lcp_element`, `inp_element` and
 * `cls_element` describe the element behind the value, and `poor` is 1 when a Core Web Vital of
 * the page view is poor.
 */
class LogVitals
{
    public const TABLE = 'rebelwebvitals_log';

    public function install(): void
    {
        DbHelper::createTable(self::TABLE, "
            `idlog` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            `idsite` INT UNSIGNED NOT NULL,
            `idvisit` BIGINT UNSIGNED NOT NULL,
            `idvisitor` BINARY(8) NOT NULL,
            `server_time` DATETIME NOT NULL,
            `idpageview` CHAR(6) NOT NULL,
            `page_url` VARCHAR(500) NOT NULL DEFAULT '',
            `lcp` MEDIUMINT UNSIGNED NULL,
            `inp` MEDIUMINT UNSIGNED NULL,
            `cls` MEDIUMINT UNSIGNED NULL,
            `fcp` MEDIUMINT UNSIGNED NULL,
            `ttfb` MEDIUMINT UNSIGNED NULL,
            `lcp_element` VARCHAR(100) NOT NULL DEFAULT '',
            `inp_element` VARCHAR(100) NOT NULL DEFAULT '',
            `cls_element` VARCHAR(100) NOT NULL DEFAULT '',
            `poor` TINYINT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (`idlog`),
            UNIQUE KEY `pageview` (`idvisit`, `idpageview`),
            KEY `site_time` (`idsite`, `server_time`)
        ");
    }

    public function uninstall(): void
    {
        Db::dropTables([$this->table()]);
    }

    /**
     * Stores the vitals of a page view, or brings its row up to date. A page tells them each time
     * it is hidden: what is fixed once it is known is kept, the latest largest paint replaces the
     * one before, and the shifts and the slowest response only grow. An element follows its value.
     *
     * @param array<string, mixed> $row
     */
    public function record(array $row): void
    {
        $row['poor'] = (int) Vitals::hasPoorCoreVital($row);
        $poor = [];
        foreach (Vitals::CORE as $metric) {
            $poor[] = "COALESCE($metric, 0) > " . Vitals::METRICS[$metric]['poor'];
        }

        // An assignment sees what the ones before it have set, so an element is set before its
        // value, and poor after all of them.
        $columns = array_keys($row);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)
             ON DUPLICATE KEY UPDATE
                lcp_element = IF(VALUES(lcp) IS NULL, lcp_element, VALUES(lcp_element)),
                lcp = COALESCE(VALUES(lcp), lcp),
                inp_element = IF(VALUES(inp) IS NOT NULL AND VALUES(inp) >= COALESCE(inp, 0), VALUES(inp_element), inp_element),
                inp = IF(VALUES(inp) IS NULL, inp, GREATEST(COALESCE(inp, 0), VALUES(inp))),
                cls_element = IF(VALUES(cls) IS NOT NULL AND VALUES(cls) >= COALESCE(cls, 0), VALUES(cls_element), cls_element),
                cls = IF(VALUES(cls) IS NULL, cls, GREATEST(COALESCE(cls, 0), VALUES(cls))),
                fcp = COALESCE(fcp, VALUES(fcp)),
                ttfb = COALESCE(ttfb, VALUES(ttfb)),
                poor = (' . implode(' OR ', $poor) . ')',
            $this->table(),
            implode(', ', $columns),
            implode(', ', array_fill(0, count($columns), '?'))
        );
        Db::query($sql, array_values($row));
    }

    /**
     * @param int|string $idVisit
     */
    public function countForVisit($idVisit): int
    {
        return (int) Db::fetchOne('SELECT COUNT(*) FROM ' . $this->table() . ' WHERE idvisit = ?', [$idVisit]);
    }

    private function table(): string
    {
        return Common::prefixTable(self::TABLE);
    }
}
