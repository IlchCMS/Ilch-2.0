<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Birthday\Config;

class Config extends \Ilch\Config\Install
{
    public $config = [
        'key' => 'birthday',
        'version' => '1.7.3',
        'icon_small' => 'fa-solid fa-cake-candles',
        'author' => 'Veldscholten, Kevin',
        'link' => 'https://ilch.de',
        'languages' => [
            'de_DE' => [
                'name' => 'Geburtstag',
                'description' => 'Stellt eine Übersichtsseite der Geburtstage und eine Geburtstags-Box zur Verfügung.',
            ],
            'en_EN' => [
                'name' => 'Birthday',
                'description' => 'Provides an overview page of birthdays and a birthday-box.',
            ],
            'zh_TW' => [
                'name' => '生日',
                'description' => '提供生日一覽頁面與生日盒。'
            ],
        ],
        'boxes' => [
            'birthday' => [
                'de_DE' => [
                    'name' => 'Geburtstag'
                ],
                'en_EN' => [
                    'name' => 'Birthday'
                ],
                'zh_TW' => [
                    'name' => '生日'
                ]
            ]
        ],
        'ilchCore' => '2.2.13',
        'phpVersion' => '7.4'
    ];

    public function install()
    {
        $databaseConfig = new \Ilch\Config\Database($this->db());
        $databaseConfig->set('bday_boxShow', '5')
            ->set('bday_visibleForGuest', '0');

        if ($this->db()->ifTableExists('[prefix]_calendar_events')) {
            $this->db()->queryMulti("INSERT INTO `[prefix]_calendar_events` (`url`) VALUES ('birthday/birthdays/index/');");
        }
    }

    public function uninstall()
    {
        $databaseConfig = new \Ilch\Config\Database($this->db());
        $databaseConfig->delete('bday_boxShow')
            ->delete('bday_visibleForGuest');

        if ($this->db()->ifTableExists('[prefix]_calendar_events')) {
            $this->db()->queryMulti("DELETE FROM `[prefix]_calendar_events` WHERE `url` = 'birthday/birthdays/index/';");
        }
    }

    public function getUpdate(string $installedVersion): string
    {
        switch ($installedVersion) {
            case '1.0':
            case '1.1':
            case '1.2':
            case '1.2.0':
            case '1.3.0':
                // Update description
                foreach ($this->config['languages'] as $key => $value) {
                    $this->db()->query(sprintf("UPDATE `[prefix]_modules_content` SET `description` = '%s' WHERE `key` = 'birthday' AND `locale` = '%s';", $value['description'], $key));
                }
                // no break
            case '1.4.0':
            case '1.5.0':
                $this->db()->query("UPDATE `[prefix]_modules` SET `icon_small` = 'fa-solid fa-cake-candles' WHERE `key` = 'birthday';");
                // no break
            case '1.6.0':
            case '1.7.0':
            case '1.7.1':
                // no break
            case '1.7.2':
                // Add missing zh_TW entries.
                $this->db()->query("INSERT INTO `[prefix]_modules_content` (`key`, `locale`, `name`, `description`) VALUES ('birthday', 'zh_TW', '生日', '提供生日一覽頁面與生日盒。');");
                $this->db()->query("INSERT INTO `[prefix]_modules_boxes_content` (`key`, `module`, `locale`, `name`) VALUES ('birthday', 'birthday', 'zh_TW', '生日');");
        }

        return '"' . $this->config['key'] . '" Update-function executed.';
    }
}
