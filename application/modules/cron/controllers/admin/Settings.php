<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Cron\Controllers\Admin;

/**
 * Settings for the token-protected VPS cron endpoint.
 *
 * The endpoint runs the (cached, freshness-guarded) update check and the
 * due scheduler tasks. The token is generated on install/update and can
 * be regenerated here.
 */
class Settings extends \Ilch\Controller\Admin
{
    public function init()
    {
        $this->getLayout()->addMenu(
            'menuCron',
            [
                [
                    'name' => 'settings',
                    'active' => true,
                    'icon' => 'fa-solid fa-gears',
                    'url' => $this->getLayout()->getUrl(['controller' => 'settings', 'action' => 'index'])
                ]
            ]
        );
    }

    public function indexAction()
    {
        $this->getLayout()->getAdminHmenu()
                ->add($this->getTranslator()->trans('menuCron'), ['action' => 'index'])
                ->add($this->getTranslator()->trans('settings'), ['action' => 'index']);

        if ($this->getRequest()->isSecure() && $this->getRequest()->getParam('regenerate')) {
            $this->getConfig()->set('cron_check_token', bin2hex(random_bytes(32)));
            $this->addMessage('cronCheckRegenerated');
            $this->redirect(['action' => 'index']);
        }

        $token = $this->getConfig()->get('cron_check_token');

        $this->getView()->set('cronCheckToken', is_string($token) ? $token : '')
            ->set('cronCheckUrl', $this->getLayout()->getUrl(
                ['module' => 'cron', 'controller' => 'cron', 'action' => 'check', 'token' => $token],
                ''
            ));
    }
}
