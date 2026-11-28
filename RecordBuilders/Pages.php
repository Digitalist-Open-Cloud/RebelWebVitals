<?php

/**
 * Matomo - free/libre analytics platform
 *
 * @link    https://matomo.org
 * @license https://www.gnu.org/licenses/gpl-3.0.html GPL v3 or later
 */

namespace Piwik\Plugins\RebelWebVitals\RecordBuilders;

use Piwik\ArchiveProcessor;
use Piwik\ArchiveProcessor\Record;
use Piwik\ArchiveProcessor\RecordBuilder;
use Piwik\Config;
use Piwik\Container\StaticContainer;
use Piwik\DataAccess\LogQueryBuilder;
use Piwik\DataTable;
use Piwik\Plugins\RebelWebVitals\Dao\LogVitals;
use Piwik\Plugins\RebelWebVitals\Vitals;

/**
 * The web vitals of a period, as the page views in each step of each vital: a row for each page,
 * a row for each kind of device, and one row for the whole website.
 */
class Pages extends RecordBuilder
{
    public const PAGES = 'RebelWebVitals_pages';
    public const DEVICES = 'RebelWebVitals_devices';
    public const SITE = 'RebelWebVitals_site';

    public const MEASURED = 'nb_vitals_pageviews';
    public const SITE_LABEL = 'all';

    public function __construct()
    {
        $maxRows = (int) Config::getInstance()->General['datatable_archiving_maximum_rows_actions'];
        parent::__construct($maxRows ?: null, null, self::MEASURED);
    }

    public function getRecordMetadata(ArchiveProcessor $archiveProcessor): array
    {
        return [Record::make(Record::TYPE_BLOB, self::PAGES), Record::make(Record::TYPE_BLOB, self::DEVICES), Record::make(Record::TYPE_BLOB, self::SITE)];
    }

    protected function aggregate(ArchiveProcessor $archiveProcessor): array
    {
        // These count page views, so the rows are not to be grouped to one for each visit.
        $queryBuilder = StaticContainer::get(LogQueryBuilder::class);
        $grouping = $queryBuilder->getForcedInnerGroupBySubselect();
        $queryBuilder->forceInnerGroupBySubselect(LogQueryBuilder::FORCE_INNER_GROUP_BY_NO_SUBSELECT);
        try {
            $log = LogVitals::TABLE;

            return [
                self::PAGES => $this->count($archiveProcessor, "$log.page_url", [$log]),
                // The device is known from the visit a page view belongs to.
                self::DEVICES => $this->count($archiveProcessor, 'log_visit.config_device_type', [$log, 'log_visit']),
                self::SITE => $this->count($archiveProcessor, "'" . self::SITE_LABEL . "'", [$log]),
            ];
        } finally {
            $queryBuilder->forceInnerGroupBySubselect($grouping);
        }
    }

    /**
     * @param string[] $from
     */
    private function count(ArchiveProcessor $archiveProcessor, string $label, array $from): DataTable
    {
        $logAggregator = $archiveProcessor->getLogAggregator();
        $log = LogVitals::TABLE;

        $select = "$label AS label, COUNT(*) AS " . self::MEASURED;
        foreach (Vitals::METRICS as $metric => $definition) {
            foreach (Vitals::columns($metric) as $step => $column) {
                $over = $step > 0 ? "$log.$metric > " . $definition['steps'][$step - 1] : "$log.$metric >= 0";
                $within = isset($definition['steps'][$step]) ? " AND $log.$metric <= " . $definition['steps'][$step] : '';
                $select .= ", SUM($over$within) AS $column";
            }
        }

        $query = $logAggregator->generateQuery($select, $from, $logAggregator->getWhereStatement($log, 'server_time'), 'label', self::MEASURED . ' DESC');

        $table = new DataTable();
        foreach ($logAggregator->getDb()->fetchAll($query['sql'], $query['bind']) as $row) {
            $table->addRowFromSimpleArray(array_map('intval', array_slice($row, 1)) + ['label' => $row['label'] ?? 'xx']);
        }

        return $table;
    }
}
