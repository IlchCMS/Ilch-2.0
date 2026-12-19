<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Cron\Controllers;

use Ilch\Registry;
use Modules\Admin\Models\UpdateChecker;

/**
 * Token-protected cron endpoint.
 *
 * Expects the token as a plain path parameter:
 * index.php/cron/cron/check/token/<token>
 *
 * The token is the only gate (the endpoint must be callable by a bare
 * crontab entry, without session or login). A missing or wrong token
 * answers with a plain 404, indistinguishable from any other unknown URL.
 *
 * The endpoint runs the cached update check (guarded by a one-hour
 * freshness window and a non-blocking file lock) and then runs due
 * scheduler tasks in a loop capped by the scheduler's request budget.
 *
 * The endpoint runs before the view/access phase of the frontend controller
 * and exits immediately after echoing its JSON response.
 */
class Cron extends \Ilch\Controller\Frontend
{
    public function checkAction()
    {
        $config = $this->getConfig();
        $expected = $config->get('cron_check_token');
        $provided = (string) $this->getRequest()->getParam('token', '');

        // Missing or wrong token: answer with a plain 404 (no oracle).
        if (!is_string($expected) || $expected === '' || !hash_equals($expected, $provided)) {
            http_response_code(404);
            echo 'Not Found';
            exit();
        }

        header('Content-Type: application/json; charset=utf-8');

        $startedAt = microtime(true);

        // Absolute path, so the status and lock files always land in the
        // same directory the admin start page reads from, no matter the CWD.
        $checker = new UpdateChecker(buildPath(ROOT_PATH, 'cache'), (string) $config->get('updateserver'));
        $updateStatus = $checker->run();

        // Run due scheduler tasks. The loop is capped by the scheduler's
        // request budget (timeLeftMs), so a long-running task can overrun
        // the budget by at most one task.
        $scheduler = Registry::get('scheduler');
        if ($scheduler instanceof \Ilch\Scheduler\Scheduler) {
            $due = $scheduler->countDueTasks();
            for ($i = 0; $i < $due && $scheduler->timeLeftMs() > 0.0; $i++) {
                $scheduler->runDue();
            }
        }

        $elapsedMs = round((microtime(true) - $startedAt) * 1000);

        echo json_encode(['update' => $updateStatus, 'ms' => $elapsedMs]);
        exit();
    }
}
