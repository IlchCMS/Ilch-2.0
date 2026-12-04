<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Cron\Controllers\Admin;

/**
 * The module has a single admin page (the settings page). This controller
 * exists so the "Modules" dropdown link, which always targets the module's
 * admin index, lands on the settings page instead of a missing-controller
 * error page.
 */
class Index extends \Ilch\Controller\Admin
{
    public function indexAction()
    {
        $this->redirect(['controller' => 'settings', 'action' => 'index']);
    }
}
