<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Gallery\Controllers\Admin;

use Ilch\Controller\Admin;
use Modules\Gallery\Mappers\Gallery as GalleryMapper;
use Modules\Gallery\Mappers\Image as ImageMapper;
use Ilch\Validation;
use Modules\Gallery\Models\GalleryItem;

class Index extends Admin
{
    public function init()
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
            'menuGallery',
            $items
        );
    }

    public function indexAction()
    {
        $galleryMapper = new GalleryMapper();
        $imageMapper = new ImageMapper();

        // Saves the item tree to database.
        if ($this->getRequest()->isPost()) {
            if ($this->getRequest()->getPost('save')) {
                $sortItems = json_decode($this->getRequest()->getPost('hiddenMenu'));
                $items = $this->getRequest()->getPost('items') ?? [];

                foreach ($items as $item) {
                    $validation = Validation::create($item, [
                        'type' => 'required|numeric|integer',
                        'title' => 'required',
                        //'desc' => '',
                    ]);
                    if (!$validation->isValid()) {
                        $this->addMessage($validation->getErrorBag()->getErrorMessages(), 'danger', true);
                        $this->redirect()
                            ->withErrors($validation->getErrorBag())
                            ->to(['action' => 'index']);
                    }
                }

                $oldItems = $galleryMapper->getGalleryItems() ?? [];

                // Delete no longer existing items.
                foreach ($oldItems ?? [] as $oldItem) {
                    if (!key_exists($oldItem->getId(), $items)) {
                        $galleryMapper->deleteItem($oldItem);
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
                        $galleryItem = new GalleryItem();

                        if (str_contains($item['id'], 'tmp_')) {
                            $tmpId = str_replace('tmp_', '', $item['id']);
                        } else {
                            $galleryItem->setId($item['id']);
                        }

                        $galleryItem->setType($item['type']);
                        $galleryItem->setTitle($item['title']);
                        $galleryItem->setDesc($item['desc']);

                        $newId = $galleryMapper->saveItem($galleryItem);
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
                        $galleryMapper->sort($id, $sort, $parent);
                        $sort += 10;
                    }
                }
            }

            $this->addMessage('saveSuccess');
            $this->redirect(['action' => 'index']);
        }

        $this->getView()->set('galleryItems', $galleryMapper->getGalleryItemsByParent(0));
        $this->getView()->set('galleryMapper', $galleryMapper);
        $this->getView()->set('imageMapper', $imageMapper);

        // Highest existing gallery item id. The view seeds the temporary ids for
        // new entries with maxItemId + 1, so they can never collide with a
        // real id of an existing item.
        $this->getView()->set('maxItemId', (int)$galleryMapper->getLastItemId());
    }
}
