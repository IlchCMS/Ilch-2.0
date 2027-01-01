<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Cron\Config;

class Config extends \Ilch\Config\Install
{
    public array $config = [
        'key' => 'cron',
        'icon_small' => 'fa-solid fa-clock',
        'system_module' => true,
        'hide_menu' => true,
        'languages' => [
            'de_DE' => [
                'name' => 'Cronjob',
                'description' => 'Token-geschützter Endpunkt für die Update-Prüfung und fällige Scheduler-Aufgaben.',
            ],
            'en_EN' => [
                'name' => 'Cron job',
                'description' => 'Token-protected endpoint for the update check and due scheduler tasks.',
            ],
            'zh_TW' => [
                'name' => '排程任務',
                'description' => '令牌保護的端點，用於更新檢查與到期的排程任務。',
            ],
        ],
    ];

    public function install()
    {
        // Create the token for the protected cron endpoint.
        $databaseConfig = new \Ilch\Config\Database($this->db());
        $databaseConfig->set('cron_check_token', bin2hex(random_bytes(32)));
    }

    public function getUpdate(string $installedVersion): string
    {
        switch ($installedVersion) {
            case "2.2.22":
                // Install the cron module.
                $moduleMapper = new \Modules\Admin\Mappers\Module();
                $moduleModel = new \Modules\Admin\Models\Module();
                $moduleModel->setByArray($this->config);
                $moduleMapper->save($moduleModel);

                // Ensure the cron check token exists (introduced in 2.2.23).
                $cronCheckTokenExists = $this->db()->select('value')
                    ->from('config')
                    ->where(['key' => 'cron_check_token'])
                    ->execute()
                    ->fetchCell();

                if ($cronCheckTokenExists === null) {
                    $this->db()->insert('config')
                        ->values(['key' => 'cron_check_token', 'value' => bin2hex(random_bytes(32)), 'autoload' => 0])
                        ->execute();
                }
                break;
            case "2.2.23":
                // Add missing zh_TW entries.
                $this->db()->query("INSERT INTO `[prefix]_modules_content` (`key`, `locale`, `name`, `description`) VALUES ('cron', 'zh_TW', '排程任務', '令牌保護的端點，用於更新檢查與到期的排程任務。');");
        }

        return '"' . $this->config['key'] . '" Update-function executed.';
    }
}
