<?php

/**
 * @copyright Kevin Veldscholten
 * @package ilch
 */

namespace Modules\Kvteam\Config;

class Config extends \Ilch\Config\Install
{
    public array $config = [
        'key' => 'kvteam',
        'version' => '1.3.6',
        'icon_small' => 'fa-solid fa-users',
        'author' => 'Veldscholten, Kevin',
        'link' => 'https://ilch.de',
        'official' => true,
        'languages' => [
            'de_DE' => [
                'name' => 'Team',
                'description' => 'Mit diesem Module kannst du deine Team Seite erstellen und bearbeiten.',
            ],
            'en_EN' => [
                'name' => 'Team',
                'description' => 'With this module you can add and change your team site.',
            ],
            'zh_TW' => [
                'name' => '團隊',
                'description' => '使用此模組，你可以新增與修改你的團隊頁面。'
            ],
        ],
        'ilchCore' => '2.2.23',
        'phpVersion' => '8.1'
    ];

    public function install()
    {
        $this->db()->queryMulti($this->getInstallSql());
    }

    public function uninstall()
    {
        $this->db()->queryMulti('DROP TABLE IF EXISTS `[prefix]_kvteam`');
    }

    public function getInstallSql(): string
    {
        return 'CREATE TABLE IF NOT EXISTS `[prefix]_kvteam` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `title` VARCHAR(255) NOT NULL,
                `userIds` VARCHAR(255) NOT NULL,
                `position` INT(11) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1';
    }

    public function getUpdate(string $installedVersion): string
    {
        switch ($installedVersion) {
            case "1.0":
            case "1.1":
                // Convert tables to new character set and collate
                $this->db()->query('ALTER TABLE `[prefix]_kvteam` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
                // no break
            case "1.2":
                $this->db()->update('modules', ['icon_small' => $this->config['icon_small']], ['key' => $this->config['key']])->execute();
                // no break
            case "1.3.3":
                // no break
            case "1.3.4":
                // no break
            case "1.3.5":
                // Add missing zh_TW entries.
                $this->db()->query("INSERT INTO `[prefix]_modules_content` (`key`, `locale`, `name`, `description`) VALUES ('kvteam', 'zh_TW', '團隊', '使用此模組，你可以新增與修改你的團隊頁面。');");
        }

        return '"' . $this->config['key'] . '" Update-function executed.';
    }
}
