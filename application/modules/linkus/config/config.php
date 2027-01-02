<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Linkus\Config;

use Ilch\Config\Database;

class Config extends \Ilch\Config\Install
{
    public $config = [
        'key' => 'linkus',
        'version' => '1.7.5',
        'icon_small' => 'fa-solid fa-link',
        'author' => 'Veldscholten, Kevin',
        'link' => 'https://ilch.de',
        'languages' => [
            'de_DE' => [
                'name' => 'Link Us',
                'description' => 'Hiermit können Sie HTML-Code oder BBCode zum Verlinken Ihrer Internetseite zur Verfügung stellen.',
            ],
            'en_EN' => [
                'name' => 'Link Us',
                'description' => 'Provides HTML code or BBCode for others to link to your website.',
            ],
            'zh_TW' => [
                'name' => '連結我們',
                'description' => '提供 HTML 程式碼或 BBCode，讓其他人連結到你的網站。'
            ],
        ],
        'ilchCore' => '2.2.13',
        'phpVersion' => '7.4'
    ];

    public function install()
    {
        $this->db()->queryMulti($this->getInstallSql());

        $databaseConfig = new \Ilch\Config\Database($this->db());
        $databaseConfig->set('linkus_html', '1');
        $databaseConfig->set('linkus_bbcode', '1');
    }

    public function uninstall()
    {
        $this->db()->drop('linkus', true);

        $databaseConfig = new Database($this->db());
        $databaseConfig->delete('linkus_html')
            ->delete('linkus_bbcode');
    }

    public function getInstallSql(): string
    {
        return 'CREATE TABLE IF NOT EXISTS `[prefix]_linkus` (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `title` VARCHAR(100) NOT NULL,
                  `banner` VARCHAR(255) NOT NULL,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1';
    }

    public function getUpdate(string $installedVersion): string
    {
        switch ($installedVersion) {
            case '1.0':
                // Convert table to new character set and collate
                $this->db()->query('ALTER TABLE `[prefix]_linkus` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
                // no break
            case '1.1.0':
            case '1.2.0':
            case '1.3.0':
            case '1.4.0':
                // Update description
                foreach ($this->config['languages'] as $key => $value) {
                    $this->db()->query(sprintf("UPDATE `[prefix]_modules_content` SET `description` = '%s' WHERE `key` = 'linkus' AND `locale` = '%s';", $value['description'], $key));
                }
                // no break
            case '1.5.0':
                $this->db()->query("UPDATE `[prefix]_modules` SET `icon_small` = 'fa-solid fa-link' WHERE `key` = 'linkus';");
                // no break
            case '1.6.0':
            case '1.7.0':
            case '1.7.1':
            case '1.7.2':
            case '1.7.3':
                // no break
            case '1.7.4':
                // Add missing zh_TW entries.
                $this->db()->query("INSERT INTO `[prefix]_modules_content` (`key`, `locale`, `name`, `description`) VALUES ('linkus', 'zh_TW', '連結我們', '提供 HTML 程式碼或 BBCode，讓其他人連結到你的網站。');");
        }

        return '"' . $this->config['key'] . '" Update-function executed.';
    }
}
