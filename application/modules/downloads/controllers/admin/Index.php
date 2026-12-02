<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Downloads\Controllers\Admin;

use Ilch\Controller\Admin;
use Modules\Downloads\Mappers\Downloads as DownloadsMapper;
use Modules\Downloads\Mappers\File as FileMapper;
use Modules\Downloads\Models\DownloadsItem;
use Modules\User\Mappers\Group as UserGroupMapper;

class Index extends Admin
{
    public function init(): void
    {
        $items = [
            [
                'name' => 'manage',
                'active' => true,
                'icon' => 'fa-solid fa-table-list',
                'url' => $this->getLayout()->getUrl(['controller' => 'index', 'action' => 'index'])
            ],
            [
                'name' => 'menuSettings',
                'active' => false,
                'icon' => 'fa-solid fa-gears',
                'url' => $this->getLayout()->getUrl(['controller' => 'settings', 'action' => 'index'])
            ]
        ];

        $this->getLayout()->addMenu(
            'menuDownloads',
            $items
        );
    }

    public function indexAction(): void
    {
        $this->getLayout()->getAdminHmenu()
                ->add($this->getTranslator()->trans('downloads'), ['action' => 'index']);

        $downloadsMapper = new DownloadsMapper();
        $fileMapper = new FileMapper();
        $userGroupMapper = new UserGroupMapper();

        // Saves the item tree to database.
        if ($this->getRequest()->isPost()) {
            if ($this->getRequest()->getPost('save')) {
                $sortItems = json_decode($this->getRequest()->getPost('hiddenMenu'));
                $items = $this->getRequest()->getPost('items');
                $oldItems = $downloadsMapper->getDownloadsItems();

                // Deletes old entries from database.
                if (!empty($oldItems)) {
                    foreach ($oldItems as $oldItem) {
                        if (!isset($items[$oldItem->getId()])) {
                            $downloadsMapper->deleteItem($oldItem);
                        }
                    }
                }

                if ($items) {
                    $sortArray = [];

                    foreach ($sortItems as $sortItem) {
                        if ($sortItem->id !== null) {
                            $sortArray[$sortItem->id] = (int)$sortItem->parent_id;
                        }
                    }

                    foreach ($items as $item) {
                        $downloadsItem = new DownloadsItem();

                        if (str_contains($item['id'], 'tmp_')) {
                            $tmpId = str_replace('tmp_', '', $item['id']);
                        } else {
                            $downloadsItem->setId($item['id']);
                        }

                        $downloadsItem->setType($item['type']);
                        $downloadsItem->setTitle($item['title']);
                        $downloadsItem->setDesc($item['desc']);
                        $downloadsItem->setAccess($item['access']);
                        $newId = $downloadsMapper->saveItem($downloadsItem);

                        if (isset($tmpId)) {
                            // Remap the temporary id to the new database id while
                            // keeping the entry's position in the array. The array
                            // order is the dragged DOM order and defines the sort
                            // values assigned below, so moving the entry (e.g. by
                            // unsetting and re-adding it) would push the new item
                            // to the end of the list.
                            $remapped = [];

                            foreach ($sortArray as $id => $parentId) {
                                if ($id == $tmpId) {
                                    $id = $newId;
                                } elseif ($parentId == $tmpId) {
                                    $parentId = $newId;
                                }

                                $remapped[$id] = $parentId;
                            }

                            $sortArray = $remapped;
                        }
                    }

                    $sort = 0;

                    foreach ($sortArray as $id => $parent) {
                        $downloadsItem = new DownloadsItem();
                        $downloadsItem->setId($id);
                        $downloadsItem->setSort($sort);
                        $downloadsItem->setParentId($parent);
                        $downloadsMapper->saveItem($downloadsItem);
                        $sort += 10;
                    }
                }
            }

            $this->addMessage('saveSuccess');
            $this->redirect(['action' => 'index']);
        }

        $downloadsItems = $downloadsMapper->getDownloadsItemsByParent(0);
        $this->getView()->set('downloadsItems', $downloadsItems);
        $this->getView()->set('downloadsMapper', $downloadsMapper);
        $this->getView()->set('fileMapper', $fileMapper);
        $this->getView()->set('userGroupList', $userGroupMapper->getGroupList());

        // Highest existing download item id. The view seeds the temporary ids
        // for new entries with maxItemId + 1, so they can never collide with a
        // real id of an existing item.
        $this->getView()->set('maxItemId', (int)$downloadsMapper->getLastItemId());
    }
}
