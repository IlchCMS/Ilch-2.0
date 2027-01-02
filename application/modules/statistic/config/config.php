<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Statistic\Config;

class Config extends \Ilch\Config\Install
{
    public array $config = [
        'key' => 'statistic',
        'icon_small' => 'fa-solid fa-chart-pie',
        'system_module' => true,
        'languages' => [
            'de_DE' => [
                'name' => 'Statistik',
                'description' => 'Hier könnt ihr die Seiten Statistik einsehen.',
            ],
            'en_EN' => [
                'name' => 'Statistic',
                'description' => 'Here you can show the Site statistic.',
            ],
            'zh_TW' => [
                'name' => '統計',
                'description' => '在此可查看網站統計。',
            ],
        ],
        'boxes' => [
            'online' => [
                'de_DE' => [
                    'name' => 'Online'
                ],
                'en_EN' => [
                    'name' => 'Online'
                ],
                'zh_TW' => [
                    'name' => '線上'
                ]
            ],
            'stats' => [
                'de_DE' => [
                    'name' => 'Statistik'
                ],
                'en_EN' => [
                    'name' => 'Statistic'
                ],
                'zh_TW' => [
                    'name' => '統計'
                ]
            ],
        ]
    ];

    public function install()
    {
        $this->db()->queryMulti($this->getInstallSql());

        $databaseConfig = new \Ilch\Config\Database($this->db());
        $databaseConfig->set('statistic_visibleStats', '1,1,1,1,1,1');

        $this->createScheduledTasks();
    }

    /**
     * Register the daily "statistic.aggregateVisits" task if it does not
     * exist yet (create-if-missing only; payload rationale in the body).
     */
    public function createScheduledTasks(): void
    {
        // ensureTask() is create-if-missing only: the task is created exactly once
        // (2.2.22) and never updated afterwards. The payload keys are overrides
        // only; the defaults live in \Modules\Statistic\Mappers\StatisticAggregate
        // (PHP), so changing defaults requires no re-registration.
        //
        // raw_retention_days ships at 365 for fresh installs. Installs created
        // in 2.2.22 carry a payload frozen at 0 (the purge was deferred until
        // the aggregate-backed reads existed); the "2.2.22" update case flips
        // that single key to 365 exactly once via updateTask(), preserving any
        // admin-tuned values in the other keys.
        (new \Ilch\Scheduler\Scheduler($this->db()))->ensureTask([
            'name'       => 'statistic.aggregateVisits',
            'handler'    => 'statistic.aggregateVisits',
            'type'       => \Ilch\Scheduler\Scheduler::TYPE_DAILY,
            'daily_time' => '02:00:00',
            'payload'    => [
                'daily_limit'        => 90,
                'monthly_limit'      => 6,
                'yearly_limit'       => 12,
                'recent_days'        => 7,
                'raw_retention_days' => 365,
                'purge_limit'        => 90,
            ],
        ]);
    }

    public function getInstallSql(): string
    {
        return 'CREATE TABLE IF NOT EXISTS `[prefix]_visits_online` (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `user_id` INT(11) NOT NULL DEFAULT 0,
                  `session_id` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `site` VARCHAR(255) NOT NULL,
                  `os` VARCHAR(255) NOT NULL,
                  `os_version` VARCHAR(255) NOT NULL,
                  `browser` VARCHAR(255) NOT NULL,
                  `browser_version` VARCHAR(255) NOT NULL,
                  `ip_address` VARCHAR(255) NOT NULL,
                  `lang` VARCHAR(11) NOT NULL,
                  `date_last_activity` DATETIME NOT NULL,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS `[prefix]_visits_stats` (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `user_id` INT(11) NOT NULL DEFAULT 0,
                  `session_id` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `os` VARCHAR(255) NOT NULL,
                  `os_version` VARCHAR(255) NOT NULL,
                  `browser` VARCHAR(255) NOT NULL,
                  `browser_version` VARCHAR(255) NOT NULL,
                  `ip_address` VARCHAR(255) NOT NULL,
                  `referer` VARCHAR(255) NOT NULL,
                  `lang` VARCHAR(11) NOT NULL,
                  `date` DATETIME NOT NULL,
                  PRIMARY KEY (`id`),
                  KEY `idx_date` (`date`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS [prefix]_visits_stats_daily (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `date` DATE NOT NULL,
                  `browser` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `browser_version` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `os` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `os_version` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `lang` VARCHAR(11) NOT NULL DEFAULT \'\',
                  `dim_hash` CHAR(64) NOT NULL DEFAULT \'\',
                  `visits` INT(11) NOT NULL DEFAULT 0,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uniq_period_dim` (`date`, `dim_hash`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS [prefix]_visits_stats_monthly (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `month` DATE NOT NULL,
                  `browser` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `browser_version` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `os` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `os_version` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `lang` VARCHAR(11) NOT NULL DEFAULT \'\',
                  `dim_hash` CHAR(64) NOT NULL DEFAULT \'\',
                  `visits` INT(11) NOT NULL DEFAULT 0,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uniq_period_dim` (`month`, `dim_hash`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS [prefix]_visits_stats_yearly (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `year` INT(11) NOT NULL,
                  `browser` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `browser_version` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `os` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `os_version` VARCHAR(255) NOT NULL DEFAULT \'\',
                  `lang` VARCHAR(11) NOT NULL DEFAULT \'\',
                  `dim_hash` CHAR(64) NOT NULL DEFAULT \'\',
                  `visits` INT(11) NOT NULL DEFAULT 0,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `uniq_period_dim` (`year`, `dim_hash`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS [prefix]_visits_stats_progress (
                  `level` VARCHAR(16) NOT NULL,
                  `frontier` DATE NOT NULL,
                  `updated` DATETIME NOT NULL,
                  PRIMARY KEY (`level`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';
    }

    public function getUpdate(string $installedVersion): string
    {
        switch ($installedVersion) {
            case '2.1.19':
                // Add user_id and session_id to all visits stats.
                $this->db()->query('ALTER TABLE `[prefix]_visits_stats` ADD COLUMN `user_id` INT(11) NOT NULL DEFAULT 0 AFTER `id`;');
                $this->db()->query('ALTER TABLE `[prefix]_visits_stats` ADD COLUMN `session_id` VARCHAR(255) NOT NULL DEFAULT \'\' AFTER `user_id`;');
                break;
            case '2.1.51':
                $this->db()->query("UPDATE `[prefix]_modules` SET `icon_small` = '" . $this->config['icon_small'] . "' WHERE `key` = '" . $this->config['key'] . "';");
                break;
            case '2.2.21':
                // Visit statistics aggregation: aggregate tables + date index
                // (all idempotent), then register the daily aggregation task.
                $this->db()->queryMulti("CREATE TABLE IF NOT EXISTS [prefix]_visits_stats_daily (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `date` DATE NOT NULL,
                    `browser` VARCHAR(255) NOT NULL DEFAULT '',
                    `browser_version` VARCHAR(255) NOT NULL DEFAULT '',
                    `os` VARCHAR(255) NOT NULL DEFAULT '',
                    `os_version` VARCHAR(255) NOT NULL DEFAULT '',
                    `lang` VARCHAR(11) NOT NULL DEFAULT '',
                    `dim_hash` CHAR(64) NOT NULL DEFAULT '',
                    `visits` INT(11) NOT NULL DEFAULT 0,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_period_dim` (`date`, `dim_hash`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS [prefix]_visits_stats_monthly (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `month` DATE NOT NULL,
                    `browser` VARCHAR(255) NOT NULL DEFAULT '',
                    `browser_version` VARCHAR(255) NOT NULL DEFAULT '',
                    `os` VARCHAR(255) NOT NULL DEFAULT '',
                    `os_version` VARCHAR(255) NOT NULL DEFAULT '',
                    `lang` VARCHAR(11) NOT NULL DEFAULT '',
                    `dim_hash` CHAR(64) NOT NULL DEFAULT '',
                    `visits` INT(11) NOT NULL DEFAULT 0,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_period_dim` (`month`, `dim_hash`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS [prefix]_visits_stats_yearly (
                    `id` INT(11) NOT NULL AUTO_INCREMENT,
                    `year` INT(11) NOT NULL,
                    `browser` VARCHAR(255) NOT NULL DEFAULT '',
                    `browser_version` VARCHAR(255) NOT NULL DEFAULT '',
                    `os` VARCHAR(255) NOT NULL DEFAULT '',
                    `os_version` VARCHAR(255) NOT NULL DEFAULT '',
                    `lang` VARCHAR(11) NOT NULL DEFAULT '',
                    `dim_hash` CHAR(64) NOT NULL DEFAULT '',
                    `visits` INT(11) NOT NULL DEFAULT 0,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uniq_period_dim` (`year`, `dim_hash`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS [prefix]_visits_stats_progress (
                    `level` VARCHAR(16) NOT NULL,
                    `frontier` DATE NOT NULL,
                    `updated` DATETIME NOT NULL,
                    PRIMARY KEY (`level`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

                // Guarded index creation
                // the [prefix]_ token is rewritten by Mysql::getSqlWithPrefix().
                $fileConfig = new \Ilch\Config\File();
                $fileConfig->loadConfigFromFile(CONFIG_PATH . '/config.php');
                $dbName = (string)$fileConfig->get('dbName');

                $hasIndex = $this->db()->queryCell(
                    "SELECT EXISTS (SELECT 1 FROM information_schema.statistics
                        WHERE table_schema = '" . $dbName . "'
                          AND table_name = '[prefix]_visits_stats'
                          AND index_name = 'idx_date')"
                );
                if (!$hasIndex) {
                    $this->db()->query('CREATE INDEX `idx_date` ON [prefix]_visits_stats (`date`);');
                }

                $this->createScheduledTasks();
                break;
            case '2.2.22':
                // One-shot: enable raw retention. ensureTask() is create-if-missing,
                // so the frozen 2.2.22 payload value must be flipped explicitly.
                // Read-merge-write (rather than a static payload) preserves any
                // admin-tuned values in the other five keys, since updateTask()
                // overwrites the payload unconditionally.
                $taskRow = $this->db()->queryRow(
                    "SELECT `payload` FROM [prefix]_scheduler_tasks
                         WHERE `name` = 'statistic.aggregateVisits'"
                );
                if ($taskRow !== null) {
                    $payload = json_decode((string)$taskRow['payload'], true);
                    if (!is_array($payload)) {
                        $payload = [];
                    }
                    $payload['raw_retention_days'] = 365;
                    (new \Ilch\Scheduler\Scheduler($this->db()))
                        ->updateTask('statistic.aggregateVisits', ['payload' => $payload]);
                }
                break;
            case '2.2.23':
                // Add missing zh_TW entries.
                $this->db()->query("INSERT INTO `[prefix]_modules_content` (`key`, `locale`, `name`, `description`) VALUES ('statistic', 'zh_TW', '統計', '在此可查看網站統計。');");
                $this->db()->query("INSERT INTO `[prefix]_modules_boxes_content` (`key`, `module`, `locale`, `name`) VALUES ('online', 'statistic', 'zh_TW', '線上');");
                $this->db()->query("INSERT INTO `[prefix]_modules_boxes_content` (`key`, `module`, `locale`, `name`) VALUES ('stats', 'statistic', 'zh_TW', '統計');");
        }

        return '"' . $this->config['key'] . '" Update-function executed.';
    }
}
