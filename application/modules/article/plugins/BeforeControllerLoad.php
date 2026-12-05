<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Article\Plugins;

use Ilch\Layout\Helper\LinkTag\Model as LinkTagModel;

/**
 * Advertises the RSS/Atom feeds of the article module in the head of every
 * frontend page, so feed readers can discover them automatically.
 *
 * On a category page the feed of that category is advertised as well.
 */
class BeforeControllerLoad
{
    public function __construct(array $pluginData)
    {
        $request = $pluginData['request'];
        $layout = $pluginData['layout'];

        if ($request->isAdmin()) {
            return;
        }

        $this->addFeedLink($layout, 'application/rss+xml', 'feedRss', [
            'module' => 'article',
            'controller' => 'index',
            'action' => 'rss'
        ], 'articleFeedRss');

        $this->addFeedLink($layout, 'application/atom+xml', 'feedAtom', [
            'module' => 'article',
            'controller' => 'index',
            'action' => 'atom'
        ], 'articleFeedAtom');

        $catId = null;
        if (
            $request->getModuleName() === 'article'
            && $request->getControllerName() === 'cats'
            && $request->getActionName() === 'show'
        ) {
            $id = $request->getParam('id');

            if (!empty($id) && is_numeric($id)) {
                $catId = (int) $id;
            }
        }

        if ($catId !== null) {
            $this->addFeedLink($layout, 'application/rss+xml', 'feedRss', [
                'module' => 'article',
                'controller' => 'cats',
                'action' => 'rss',
                'id' => $catId
            ], 'articleFeedCatRss');

            $this->addFeedLink($layout, 'application/atom+xml', 'feedAtom', [
                'module' => 'article',
                'controller' => 'cats',
                'action' => 'atom',
                'id' => $catId
            ], 'articleFeedCatAtom');
        }
    }

    /**
     * Adds an alternate feed link tag to the layout.
     *
     * @param \Ilch\Layout\Frontend $layout
     * @param string $type The MIME type of the feed.
     * @param string $transKey The translation key for the title of the link.
     * @param array $url The URL parts of the feed.
     * @param string $key The key of the link tag.
     */
    private function addFeedLink(\Ilch\Layout\Frontend $layout, string $type, string $transKey, array $url, string $key): void
    {
        $linkTagModel = new LinkTagModel();
        $linkTagModel->setRel('alternate')
            ->setType($type)
            ->setHref($layout->getUrl($url))
            ->setTitle($layout->getTranslator()->trans($transKey));

        $layout->add('linkTags', $key, $linkTagModel);
    }
}
