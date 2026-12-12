<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\User\Controllers\Admin;

use Modules\User\Mappers\Group as GroupMapper;
use Modules\User\Models\Group as GroupModel;
use Modules\Admin\Mappers\Module as ModuleMapper;
use Modules\Admin\Mappers\Box as BoxMapper;
use Modules\Admin\Mappers\Page as PageMapper;
use Modules\Article\Mappers\Article as ArticleMapper;
use Modules\User\Mappers\User as UserMapper;
use Ilch\Pagination;
use Ilch\Validation;

/**
 * Handles action for the main admin configuration page.
 */
class Group extends \Ilch\Controller\Admin
{
    public function init()
    {
        $items = [
            [
                'name' => 'manage',
                'active' => false,
                'icon' => 'fa-solid fa-table-list',
                'url' => $this->getLayout()->getUrl(['controller' => 'index', 'action' => 'index'])
            ],
            [
                'name' => 'menuGroup',
                'active' => false,
                'icon' => 'fa-solid fa-table-list',
                'url' => $this->getLayout()->getUrl(['controller' => 'group', 'action' => 'index']),
                [
                    'name' => 'menuActionNewGroup',
                    'active' => false,
                    'icon' => 'fa-solid fa-circle-plus',
                    'url' => $this->getLayout()->getUrl(['controller' => 'group', 'action' => 'treat'])
                ],
                [
                    'name' => 'menuAccess',
                    'active' => false,
                    'icon' => 'fa-solid fa-scale-balanced',
                    'url' => $this->getLayout()->getUrl(['controller' => 'group', 'action' => 'access'])
                ]
            ],
            [
                'name' => 'menuProfileFields',
                'active' => false,
                'icon' => 'fa-solid fa-table-list',
                'url'  => $this->getLayout()->getUrl(['controller' => 'profilefields', 'action' => 'index'])
            ],
            [
                'name' => 'menuAuthProviders',
                'active' => false,
                'icon' => 'fa-solid fa-key',
                'url'  => $this->getLayout()->getUrl(['controller' => 'providers', 'action' => 'index'])
            ],
            [
                'name' => 'menuSettings',
                'active' => false,
                'icon' => 'fa-solid fa-gears',
                'url'  => $this->getLayout()->getUrl(['controller' => 'settings', 'action' => 'index'])
            ]
        ];

        if ($this->getRequest()->getActionName() === 'treat') {
            $items[1][0]['active'] = true;
        } elseif ($this->getRequest()->getActionName() === 'access') {
            $items[1][1]['active'] = true;
        } else {
            $items[1]['active'] = true;
        }

        $this->getLayout()->addMenu(
            'menuUser',
            $items
        );
    }

    /**
     * Shows a table with all groups.
     */
    public function indexAction()
    {
        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuUser'), ['controller' => 'index', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuGroup'), ['action' => 'index']);

        $groupMapper = new GroupMapper();

        if ($this->getRequest()->getPost('action') === 'delete' && $this->getRequest()->getPost('check_groups')) {
            foreach ($this->getRequest()->getPost('check_groups') as $groupId) {
                if ($groupId != 1 && $groupId != 2 && $groupId != 3) {
                    $groupMapper->delete($groupId);
                } else {
                    $this->addMessage('delDefaultGroups', 'warning');
                    break;
                }
            }
        }

        $groupList = $groupMapper->getGroupList();

        // One grouped COUNT(*) query instead of one id list per group, so
        // the index stays cheap even for groups with tens of thousands
        // of members.
        $groupUserCounts = $groupMapper->getGroupUserCounts();

        $this->getView()->set('groupUserCounts', $groupUserCounts);
        $this->getView()->set('groupList', $groupList);
        $this->getView()->set('showDelGroupMsg', $this->getRequest()->getParam('showDelGroupMsg'));
        $this->getView()->set('errorMsg', $this->getRequest()->getParam('errorMsg'));
    }

    /**
     * Shows a form to create or edit a new group.
     *
     * The member list is loaded paged and optionally filtered (25 rows per
     * page plus one COUNT(*)) so that a request never materializes the full
     * membership of a group, even one with tens of thousands of members.
     */
    public function treatAction()
    {
        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuUser'), ['controller' => 'index', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuGroup'), ['action' => 'index']);

        $groupId = (int)$this->getRequest()->getParam('id');
        $groupMapper = new GroupMapper();
        $userMapper = new UserMapper();

        if ($groupId) {
            $this->getLayout()->getAdminHmenu()
                ->add($this->getTranslator()->trans('editGroup'), ['action' => 'treat', 'id' => $groupId]);
        } else {
            $this->getLayout()->getAdminHmenu()
                ->add($this->getTranslator()->trans('addGroup'), ['action' => 'treat']);
        }

        if ($groupId == 1 && !$this->getUser()->isAdmin()) {
            $this->redirect(['action' => 'index']);
        }

        $group = null;
        if ($groupId && $groupMapper->groupWithIdExists($groupId)) {
            $group = $groupMapper->getGroupById($groupId);
        }

        $pagination = new Pagination();
        $pagination->setRowsPerPage($this->getConfig()->get('defaultPaginationObjects'));
        $pagination->setPage($this->getRequest()->getParam('page'));

        // The filter form POSTs the term; it is redirected to the canonical
        // path-style URL (…/treat/id/<id>/filter/<term>). The redirect is
        // based on the POST value only - a path param means the URL is
        // already canonical, so it never triggers the redirect. Terms
        // containing "/" cannot round-trip through path params, so they
        // keep their current URL (the term is still read below).
        $source = $this->getRequest()->getPost('filter');
        $canonical = mb_substr(trim((string)$source, " \f\n\r\t\v\x00"), 0, 100);
        if ($canonical !== '' && strpos($canonical, '/') === false) {
            $this->redirect($this->getLayout()->getUrl([
                'module' => 'user',
                'controller' => 'group',
                'action' => 'treat',
                'id' => $groupId,
                'filter' => urlencode($canonical),
            ]));
        }

        $rawFilter = mb_substr(trim((string)($this->getRequest()->getParam('filter') ?? $source ?? ''), " \f\n\r\t\v\x00"), 0, 100);
        $filter = $rawFilter;
        if ($filter !== '') {
            // Escape LIKE wildcards from user input.
            $filter = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $filter);
        }

        $groupUsers = [];
        $groupUserCount = 0;
        if ($group !== null) {
            $groupUsers = $userMapper->getGroupUserList($group->getId(), $filter, $pagination);

            // A requested page beyond the last one (f.e. after members were
            // removed) is clamped so the view always shows an existing page.
            $lastPage = $pagination->getLastPage();
            if ($pagination->getPage() > $lastPage && $lastPage > 0) {
                $pagination->setPage($lastPage);
                $groupUsers = $userMapper->getGroupUserList($group->getId(), $filter, $pagination);
            }

            $groupUserCount = $userMapper->getGroupUserCount($group->getId());
        }

        $this->getView()->set('group', $group);
        $this->getView()->set('groupUsers', $groupUsers);
        $this->getView()->set('groupUserCount', $groupUserCount);
        $this->getView()->set('groupUserPagination', $pagination);
        $this->getView()->set('groupUserFilter', $rawFilter);
        $this->getView()->set('groupList', $groupMapper->getGroupList());
    }

    /**
     * Returns up to 50 users whose name matches the given search and who are
     * not members of the given group as JSON.
     * AJAX endpoint for the user search on the treat page.
     * Admin-only by extending \Ilch\Controller\Admin (like all actions here).
     */
    public function searchUsersAction()
    {
        header('Content-Type: application/json; charset=utf-8');

        $userMapper = new UserMapper();
        $groupMapper = new GroupMapper();

        $search = trim((string)$this->getRequest()->getParam('query', ''), " \f\n\r\t\v\x00");
        if ($search !== '') {
            // Escape LIKE wildcards from user input.
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);
        }

        $groupId = (int)$this->getRequest()->getParam('id');
        if ($groupId > 0 && !$groupMapper->groupWithIdExists($groupId)) {
            $groupId = 0;
        }

        $pagination = new Pagination();
        $pagination->setRowsPerPage(50); // page 1 by default

        // Empty search => LIKE '%%' => first 50 users of the whole table
        // (minus the given group's members, so a huge group's membership
        // never has to be transferred to the browser).
        $users = $userMapper->searchNonGroupUsers('%' . $search . '%', $groupId, $pagination);

        $this->getView()->set('users', $users);
        $this->getView()->set('total', (int)$pagination->getRows());
    }

    /**
     * Adds the given users (up to 50) to the given group.
     *
     * AJAX endpoint (POST) for the user search on the treat page.
     * Admin-only by extending \Ilch\Controller\Admin (like all actions here).
     * Expects the POST parameters "group_id" and "users[]".
     * Responds with JSON: {ok: bool, count: int, added: int}.
     */
    public function addUserAction()
    {
        header('Content-Type: application/json; charset=utf-8');

        $request = $this->getRequest();
        $userMapper = new UserMapper();
        $groupMapper = new GroupMapper();

        $groupId = (int)$request->getPost('group_id');

        // Accept both an array of ids and a single scalar id.
        $userIds = $request->getPost('users');
        $userIds = is_array($userIds) ? $userIds : [$userIds];
        $userIds = array_slice(array_unique(array_filter(array_map('intval', $userIds))), 0, 50);

        $data = ['ok' => false, 'count' => 0, 'added' => 0];

        if (
            $request->isSecure()
            && $groupId > 0
            && $groupMapper->groupWithIdExists($groupId)
            && count($userIds) > 0
        ) {
            if ($groupId == 1 && !$this->getUser()->isAdmin()) {
                $this->redirect(['action' => 'index']);
                return;
            }

            foreach ($userIds as $userId) {
                if ($userMapper->userWithIdExists($userId) && !$userMapper->userInGroup($userId, $groupId)) {
                    $userMapper->addUserToGroup($userId, $groupId);
                    $data['added']++;
                }
            }

            $data['ok'] = true;
            $data['count'] = $userMapper->getGroupUserCount($groupId);
        }

        $this->getView()->set('data', $data);
    }

    /**
     * Removes the given user from the given group.
     *
     * AJAX endpoint (POST) for the member table on the treat page.
     * Admin-only by extending \Ilch\Controller\Admin (like all actions here).
     * Expects the POST parameters "group_id" and "user_id".
     * Responds with JSON: {ok: bool, count: int} or {ok: bool, error: string}.
     */
    public function removeUserAction()
    {
        header('Content-Type: application/json; charset=utf-8');

        $request = $this->getRequest();
        $userMapper = new UserMapper();
        $groupMapper = new GroupMapper();

        $groupId = (int)$request->getPost('group_id');
        $userId = (int)$request->getPost('user_id');

        $data = ['ok' => false, 'count' => 0];

        if (!$request->isSecure() || $groupId < 1 || !$groupMapper->groupWithIdExists($groupId)) {
            $this->getView()->set('data', $data);
            return;
        }

        if ($groupId == 1 && !$this->getUser()->isAdmin()) {
            $this->redirect(['action' => 'index']);
            return;
        }

        // The last administrator of the group "Administrator" cannot be removed from it.
        if ($groupId == 1 && $userMapper->getAdministratorCount() === 1) {
            $data['error'] = $this->getTranslator()->trans('delLastAdminProhibited');
            $this->getView()->set('data', $data);
            return;
        }

        $data['ok'] = $userMapper->deleteUserToGroup($userId, $groupId);
        $data['count'] = $userMapper->getGroupUserCount($groupId);

        $this->getView()->set('data', $data);
    }

    /**
     * Saves the given group name.
     *
     * Membership is managed by the AJAX endpoints addUserAction() and
     * removeUserAction(), so this only persists the name (and grants the
     * default access rights of a new group).
     */
    public function saveAction()
    {
        $postData = $this->getRequest()->getPost();

        if (isset($postData['group'])) {
            $validation = Validation::create($postData['group'], [
                // Normally an id is 1 or higher, but the model has a default of 0 instead of null.
                // Not changing this now to avoid possible breakage. id = 0 is the case for a new group.
                'id' => 'required|integer|min:0',
                'name' => 'required',
            ]);

            if ($validation->isValid()) {
                $groupData = $postData['group'];
                $groupMapper = new GroupMapper();
                $group = $groupMapper->loadFromArray($groupData);

                if ($group->getId() == 1 && !$this->getUser()->isAdmin()) {
                    $this->redirect(['action' => 'index']);
                }

                $groupId = $groupMapper->save($group);

                if (!empty($groupId) && empty($groupData['id'])) {
                    $moduleMapper = new ModuleMapper();
                    $modules = $moduleMapper->getModules() ?? [];

                    $pageMapper = new PageMapper();
                    $pages = $pageMapper->getPageList() ?? [];

                    $articleMapper = new ArticleMapper();
                    $articles = $articleMapper->getArticles() ?? [];

                    $boxMapper = new BoxMapper();
                    $boxes = $boxMapper->getSelfBoxList('') ?? [];

                    $accessTypes = [
                        'module' => $modules,
                        'page' => $pages,
                        'article' => $articles,
                        'box' => $boxes,
                    ];

                    foreach ($accessTypes as $type => $TypeData) {
                        foreach ($TypeData as $TypeDataModel) {
                            if ($type === 'module') {
                                $value = $TypeDataModel->getKey();
                            } else {
                                $value = $TypeDataModel->getId();
                            }
                            $groupMapper->saveAccessData($groupId, $value, 1, $type);
                        }
                    }

                    $this->redirect()
                        ->withMessage('newGroupMsg')
                        ->to(['action' => 'treat', 'id' => $groupId]);
                } else {
                    $this->redirect()
                        ->withMessage('treatGroupMsg')
                        ->to(['action' => 'treat', 'id' => $groupId]);
                }
            }

            $this->redirect()
                ->withMessage('newOrTreatGroupInvalid', 'danger')
                ->to(['action' => 'index']);
        }
    }

    /**
     * Deletes the given group.
     */
    public function deleteAction()
    {
        $groupMapper = new GroupMapper();
        $groupId = $this->getRequest()->getParam('id');

        if ($groupId && $this->getRequest()->isSecure()) {
            // Admingroup has always id "1" and is not allowed to be deleted.
            if ($groupId == 1) {
                $this->addMessage('delAdminGroup', 'warning');
            } elseif ($groupId == 2) {
                $this->addMessage('delUserGroup', 'warning');
            } elseif ($groupId == 3) {
                $this->addMessage('delGuestGroup', 'warning');
            } elseif ($groupMapper->delete($groupId)) {
                $this->addMessage('delGroupMsg');
            }
        }

        $this->redirect(['action' => 'index']);
    }

    /**
     * Shows a table with all groups.
     */
    public function accessAction()
    {
        $this->getLayout()->getAdminHmenu()
            ->add($this->getTranslator()->trans('menuUser'), ['controller' => 'index', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuGroup'), ['action' => 'index'])
            ->add($this->getTranslator()->trans('menuAccess'), ['action' => 'index']);

        $postData = $this->getRequest()->getPost();
        $groupMapper = new GroupMapper();
        $groups = $groupMapper->getGroupList();
        $this->getView()->set('activeGroupId', 0);
        $this->getView()->set('activeGroup', null);
        $this->getView()->set('activeaccessId', 0);
        $this->getView()->set('activeAccess', null);

        foreach ($groups as $key => $group) {
            if ($group->getId() == 1) {
                unset($groups[$key]);
            }
        }

        $this->getView()->set('groups', $groups);

        $groupId = 0;
        $accessId = 0;

        if (!empty($postData['groupId'])) {
            $groupId = (int)$postData['groupId'];
            $_SESSION['user']['accessGroup'] = $groupId;
            unset($_SESSION['user']['accessAccess']);
        } elseif (!empty($postData['accessId'])) {
            $accessId = $postData['accessId'];
            $_SESSION['user']['accessAccess'] = $accessId;
            unset($_SESSION['user']['accessGroup']);
        }

        if ($groupId) {
            $groupAccessList = $groupMapper->getGroupAccessList($groupId);
            $activeGroup = $groupMapper->getGroupById($groupId);
            $this->getView()->set('groupAccessList', $groupAccessList);
            $this->getView()->set('activeGroupId', $groupId);
            $this->getView()->set('activeGroup', $activeGroup);
        }

        if ($accessId) {
            list($Type, $Id) = explode('_', $accessId);
            $groupAccessList = $groupMapper->getAccessAccessList($Type, $Id);
            $this->getView()->set('accessAccessList', $groupAccessList);
            $this->getView()->set('activeaccessId', $accessId);
        }

        $moduleMapper = new ModuleMapper();
        $modules = $moduleMapper->getModules() ?? [];

        $pageMapper = new PageMapper();
        $pages = $pageMapper->getPageList() ?? [];

        $articleMapper = new ArticleMapper();
        $articles = $articleMapper->getArticles() ?? [];

        $boxMapper = new BoxMapper();
        $boxes = $boxMapper->getSelfBoxList('') ?? [];

        $accessTypes = [
            'module' => $modules,
            'page' => $pages,
            'article' => $articles,
            'box' => $boxes,
        ];

        $this->getView()->set('accessTypes', $accessTypes);
    }

    /**
     * Saves the group/access access rights.
     */
    public function saveAccessAction()
    {
        $postData = $this->getRequest()->getPost();

        if (isset($postData['groupAccess'], $postData['groupId'])) {
            if ((int)$postData['groupId'] !== 1) {
                $groupAccessData = $postData['groupAccess'];
                $groupMapper = new GroupMapper();

                foreach ($groupAccessData as $type => $groupsAccessTypeData) {
                    foreach ($groupsAccessTypeData as $value => $accessLevel) {
                        $groupMapper->saveAccessData($_SESSION['user']['accessGroup'], $value, $accessLevel, $type);
                    }
                }
            }

            $this->redirect(['action' => 'access']);
        } elseif (isset($postData['accessAccess'], $postData['accessId'])) {
            list($Type, $Id) = explode('_', $_SESSION['user']['accessAccess']);
            $accessAccessData = $postData['accessAccess'];
            $groupMapper = new GroupMapper();

            foreach ($accessAccessData as $groupId => $accessLevel) {
                $groupMapper->saveAccessData($groupId, $Id, $accessLevel, $Type);
            }

            $this->redirect(['action' => 'access']);
        }
    }
}
