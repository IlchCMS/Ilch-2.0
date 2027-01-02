<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Away\Config;

class Config extends \Ilch\Config\Install
{
    public $config = [
        'key' => 'away',
        'version' => '1.8.4',
        'icon_small' => 'fa-solid fa-calendar-xmark',
        'author' => 'Veldscholten, Kevin',
        'link' => 'https://ilch.de',
        'official' => true,
        'languages' => [
            'de_DE' => [
                'name' => 'Abwesenheit',
                'description' => 'Benutzer können ihre Abwesenheit (z.B. Urlaubsreise) eintragen, welche dann übersichtlich dargestellt wird und im Admincenter verwaltet werden kann.',
            ],
            'en_EN' => [
                'name' => 'Away',
                'description' => 'User can enter when they are away (e.g. on holidays). There is an overview of this and the entries can be mananged in the admincenter.',
            ],
            'zh_TW' => [
                'name' => '請假清單',
                'description' => '使用者可以填寫他們離站的時間（例如度假）。系統會顯示一覽表，並可在管理中心管理這些條目。'
            ],
        ],
        'ilchCore' => '2.2.21',
        'phpVersion' => '8.1'
    ];

    public function install()
    {
        $this->db()->queryMulti($this->getInstallSql());

        $databaseConfig = new \Ilch\Config\Database($this->db());
        $databaseConfig->set('away_adminNotification', 1)
            ->set('away_userNotification', 0);
    }

    public function uninstall()
    {
        $databaseConfig = new \Ilch\Config\Database($this->db());
        $databaseConfig->delete('away_adminNotification')
            ->delete('away_userNotification');

        $this->db()->drop('away_groups');
        $this->db()->drop('away');

        if ($this->db()->ifTableExists('[prefix]_calendar_events')) {
            $this->db()->queryMulti("DELETE FROM `[prefix]_calendar_events` WHERE `url` = 'away/aways/index/';");
        }
    }

    public function getInstallSql(): string
    {
        $installSql =
            'CREATE TABLE IF NOT EXISTS `[prefix]_away` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `user_id` INT(11) NOT NULL,
            `reason` VARCHAR(100) NOT NULL,
            `start` DATE NOT NULL,
            `end` DATE NOT NULL,
            `text` MEDIUMTEXT NOT NULL,
            `status` INT(11) NOT NULL DEFAULT "2",
            `show` INT(11) NOT NULL,
            PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

            CREATE TABLE IF NOT EXISTS `[prefix]_away_groups` (
            `group_id` INT(11) NOT NULL,
            INDEX `FK_[prefix]_away_groups_[prefix]_groups` (`group_id`) USING BTREE,
            CONSTRAINT `FK_[prefix]_away_groups_[prefix]_groups` FOREIGN KEY (`group_id`) REFERENCES `[prefix]_groups` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;';

        if ($this->db()->ifTableExists('[prefix]_calendar_events')) {
            $installSql .= 'INSERT INTO `[prefix]_calendar_events` (`url`) VALUES ("away/aways/index/");';
        }

        return $installSql;
    }

    public function getUpdate(string $installedVersion): string
    {
        switch ($installedVersion) {
            case '1.0':
            case '1.1':
                // Convert table to new character set and collate
                $this->db()->query('ALTER TABLE `[prefix]_away` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
                // no break
            case '1.2.0':
            case '1.3.0':
            case '1.4.0':
                // Update description
                foreach ($this->config['languages'] as $key => $value) {
                    $this->db()->query(sprintf("UPDATE `[prefix]_modules_content` SET `description` = '%s' WHERE `key` = 'away' AND `locale` = '%s';", $value['description'], $key));
                }

                // Create new table for user groups to be notified on new entries and enable notifications for administrators by default.
                $this->db()->query('CREATE TABLE IF NOT EXISTS `[prefix]_away_groups` (
                        `group_id` INT(11) NOT NULL,
                        INDEX `FK_[prefix]_away_groups_[prefix]_groups` (`group_id`) USING BTREE,
                        CONSTRAINT `FK_[prefix]_away_groups_[prefix]_groups` FOREIGN KEY (`group_id`) REFERENCES `[prefix]_groups` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');

                $databaseConfig = new \Ilch\Config\Database($this->db());
                $databaseConfig->set('away_adminNotification', 1);
                // no break
            case '1.5.0':
                $this->db()->query("UPDATE `[prefix]_modules` SET `icon_small` = 'fa-solid fa-calendar-xmark' WHERE `key` = 'away';");
                // no break
            case '1.6.0':
                if ($this->db()->ifTableExists('[prefix]_calendar_events')) {
                    if (!$this->db()->select('url', 'calendar_events', ['url' => 'away/aways/index/'])->execute()->getNumRows()) {
                        $this->db()->query("INSERT INTO `[prefix]_calendar_events` (`url`) VALUES ('away/aways/index/');");
                    }
                }
                // no break
            case '1.6.1':
                // no break
            case '1.7.0':
                // no break
            case '1.7.1':
                // no break
            case '1.8.0':
                // no break
            case '1.8.1':
                // no break
            case '1.8.2':
                // no break
            case '1.8.3':
                // Add missing zh_TW entries.
                $this->db()->query("INSERT INTO `[prefix]_modules_content` (`key`, `locale`, `name`, `description`) VALUES ('away', 'zh_TW', '請假清單', '使用者可以填寫他們離站的時間（例如度假）。系統會顯示一覽表，並可在管理中心管理這些條目。');");
        }

        return '"' . $this->config['key'] . '" Update-function executed.';
    }
}
