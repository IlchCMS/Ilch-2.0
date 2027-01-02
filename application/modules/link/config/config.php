<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Link\Config;

class Config extends \Ilch\Config\Install
{
    public $config = [
        'key' => 'link',
        'version' => '1.12.2',
        'icon_small' => 'fa-solid fa-arrow-up-right-from-square',
        'author' => 'Veldscholten, Kevin',
        'link' => 'https://ilch.de',
        'languages' => [
            'de_DE' => [
                'name' => 'Links',
                'description' => 'Hiermit können andere Internetseiten mit Banner und Beschreibung verlinkt und Kategorien zugeordnet werden.',
            ],
            'en_EN' => [
                'name' => 'Links',
                'description' => 'With this you can link other websites with banners and descriptions. Further they can be categorized.',
            ],
            'zh_TW' => [
                'name' => '連結',
                'description' => '你可以用橫幅與說明將其他網站連結起來，也可以將它們分類。'
            ],
        ],
        'ilchCore' => '2.2.13',
        'phpVersion' => '7.4'
    ];

    public function install()
    {
        $this->db()->queryMulti($this->getInstallSql());
    }

    public function uninstall()
    {
        $this->db()->drop('link_links_access', true);
        $this->db()->drop('link_access', true);
        $this->db()->drop('link_links', true);
        $this->db()->drop('link_cats', true);
    }

    public function getInstallSql(): string
    {
        return 'CREATE TABLE IF NOT EXISTS `[prefix]_link_links` (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `cat_id` INT(11) NULL DEFAULT 0,
                  `pos` INT(11) NOT NULL DEFAULT 0,
                  `name` VARCHAR(100) NOT NULL,
                  `desc` VARCHAR(255) NOT NULL,
                  `banner` VARCHAR(255) NOT NULL,
                  `link` VARCHAR(255) NOT NULL,
                  `hits` INT(11) NOT NULL DEFAULT 0,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS `[prefix]_link_cats` (
                  `id` INT(11) NOT NULL AUTO_INCREMENT,
                  `parent_id` INT(11) NULL DEFAULT 0,
                  `pos` INT(11) NOT NULL DEFAULT 0,
                  `name` VARCHAR(100) NOT NULL,
                  `desc` VARCHAR(255) NOT NULL,
                  PRIMARY KEY (`id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=1;

                CREATE TABLE IF NOT EXISTS `[prefix]_link_access` (
                    `cat_id` INT(11) NOT NULL,
                    `group_id` INT(11) NOT NULL,
                    INDEX `FK_[prefix]_link_access_groups` (`group_id`) USING BTREE,
                    INDEX `FK_[prefix]_link_access_link_cats` (`cat_id`) USING BTREE,
                    CONSTRAINT `FK_[prefix]_link_access_groups` FOREIGN KEY (`group_id`) REFERENCES `[prefix]_groups` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE,
                    CONSTRAINT `FK_[prefix]_link_access_link_cats` FOREIGN KEY (`cat_id`) REFERENCES `[prefix]_link_cats` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS `[prefix]_link_links_access` (
                    `link_id` INT(11) NOT NULL,
                    `group_id` INT(11) NOT NULL,
                    INDEX `FK_[prefix]_link_links_access_groups` (`group_id`) USING BTREE,
                    INDEX `FK_[prefix]_link_links_access_links` (`link_id`) USING BTREE,
                    CONSTRAINT `FK_[prefix]_link_links_access_groups` FOREIGN KEY (`group_id`) REFERENCES `[prefix]_groups` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE,
                    CONSTRAINT `FK_[prefix]_link_links_access_links` FOREIGN KEY (`link_id`) REFERENCES `[prefix]_link_links` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                INSERT INTO `[prefix]_link_links` (`id`, `name`, `desc`, `banner`, `link`) VALUES
                (1, "ilch", "Du suchst ein einfach strukturiertes Content Management System? Dann bist du bei ilch genau richtig! ", "https://www.ilch.de/include/images/linkus/468x60.png", "https://ilch.de");';
    }

    public function getUpdate(string $installedVersion): string
    {
        switch ($installedVersion) {
            case '1.0':
            case '1.1':
            case '1.2':
                // Convert tables to new character set and collate
                $this->db()->query('ALTER TABLE `[prefix]_links` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
                $this->db()->query('ALTER TABLE `[prefix]_link_cats` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');
                // no break
            case '1.3.0':
            case '1.4.0':
            case '1.5.0':
            case '1.6.0':
            case '1.7.0':
            case '1.8.0':
                // Update description
                foreach ($this->config['languages'] as $key => $value) {
                    $this->db()->query(sprintf("UPDATE `[prefix]_modules_content` SET `description` = '%s' WHERE `key` = 'link' AND `locale` = '%s';", $value['description'], $key));
                }

                // Update possibly existing default Ilch entry
                $this->db()->query("UPDATE `[prefix]_links` SET `banner` = 'https://www.ilch.de/include/images/linkus/468x60.png', `link` = 'https://ilch.de' WHERE `id` = 1 AND `banner` = 'http://www.ilch.de/include/images/linkus/468x60.png' AND `link` = 'http://ilch.de';");
                // no break
            case '1.9.0':
                $this->db()->query("UPDATE `[prefix]_modules` SET `icon_small` = 'fa-solid fa-arrow-up-right-from-square' WHERE `key` = 'link';");
                // no break
            case '1.10.0':
            case '1.10.1':
            case '1.11.0':
            case '1.11.1':
            case '1.11.2':
                // Rename table "links" to "link_links".
                $this->db()->query('RENAME TABLE `[prefix]_links` TO `[prefix]_link_links`;');

                // Create new tables "link_access" and "link_links_access".
                $this->db()->queryMulti('CREATE TABLE IF NOT EXISTS `[prefix]_link_access` (
                    `cat_id` INT(11) NOT NULL,
                    `group_id` INT(11) NOT NULL,
                    INDEX `FK_[prefix]_link_access_groups` (`group_id`) USING BTREE,
                    INDEX `FK_[prefix]_link_access_link_cats` (`cat_id`) USING BTREE,
                    CONSTRAINT `FK_[prefix]_link_access_groups` FOREIGN KEY (`group_id`) REFERENCES `[prefix]_groups` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE,
                    CONSTRAINT `FK_[prefix]_link_access_link_cats` FOREIGN KEY (`cat_id`) REFERENCES `[prefix]_link_cats` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

                CREATE TABLE IF NOT EXISTS `[prefix]_link_links_access` (
                    `link_id` INT(11) NOT NULL,
                    `group_id` INT(11) NOT NULL,
                    INDEX `FK_[prefix]_link_links_access_groups` (`group_id`) USING BTREE,
                    INDEX `FK_[prefix]_link_links_access_links` (`link_id`) USING BTREE,
                    CONSTRAINT `FK_[prefix]_link_links_access_groups` FOREIGN KEY (`group_id`) REFERENCES `[prefix]_groups` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE,
                    CONSTRAINT `FK_[prefix]_link_links_access_links` FOREIGN KEY (`link_id`) REFERENCES `[prefix]_link_links` (`id`) ON UPDATE NO ACTION ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;');
                // no break
            case '1.12.0':
                // no break
            case '1.12.1':
                // Add missing zh_TW entries.
                $this->db()->query("INSERT INTO `[prefix]_modules_content` (`key`, `locale`, `name`, `description`) VALUES ('link', 'zh_TW', '連結', '你可以用橫幅與說明將其他網站連結起來，也可以將它們分類。');");
        }

        return '"' . $this->config['key'] . '" Update-function executed.';
    }
}
