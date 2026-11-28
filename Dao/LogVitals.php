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

/**
 * One row for each page view that told its web vitals. A vital the browser could not measure is
 * NULL. Milliseconds, and for cls thousandths of its score.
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
     * one before, and the shifts and the slowest response only grow.
     *
     * @param array<string, mixed> $row
     */
    public function record(array $row): void
    {
        $columns = array_keys($row);
        $sql = sprintf(
            'INSERT INTO %s (%s) VALUES (%s)
             ON DUPLICATE KEY UPDATE
                lcp = COALESCE(VALUES(lcp), lcp),
                inp = IF(VALUES(inp) IS NULL, inp, GREATEST(COALESCE(inp, 0), VALUES(inp))),
                cls = IF(VALUES(cls) IS NULL, cls, GREATEST(COALESCE(cls, 0), VALUES(cls))),
                fcp = COALESCE(fcp, VALUES(fcp)),
                ttfb = COALESCE(ttfb, VALUES(ttfb))',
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
