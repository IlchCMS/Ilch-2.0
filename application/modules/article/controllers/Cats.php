<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Article\Controllers;

use Modules\Article\Libs\Feed;
use Modules\Article\Mappers\Article as ArticleMapper;
use Modules\Article\Mappers\Category as CategoryMapper;
use Modules\Comment\Mappers\Comment as CommentMapper;
use Modules\User\Mappers\User as UserMapper;

class Cats extends \Ilch\Controller\Frontend
{
    /**
     * @var string
     */
    private $locale;

    public function init()
    {
        $locale = '';

        if ((bool)$this->getConfig()->get('multilingual_acp') && $this->getTranslator()->getLocale() != $this->getConfig()->get('content_language')) {
            $locale = $this->getTranslator()->getLocale();
        }

        $this->locale = $locale;
    }

    public function indexAction()
    {
        $articleMapper = new ArticleMapper();
        $categoryMapper = new CategoryMapper();
        $userMapper = new UserMapper();

        $this->getLayout()->header()
            ->css('static/css/article.css');
        $this->getLayout()->getTitle()
            ->add($this->getTranslator()->trans('menuArticle'))
            ->add($this->getTranslator()->trans('menuCats'));
        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuArticle'), ['controller' => 'index', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuCats'), ['action' => 'index']);

        $user = null;
        if ($this->getUser()) {
            $user = $userMapper->getUserById($this->getUser()->getId());
        }

        $readAccess = [3];
        if ($user) {
            foreach ($user->getGroups() as $us) {
                $readAccess[] = $us->getId();
            }
        }

        $this->getView()->set('articleMapper', $articleMapper)
            ->set('cats', $categoryMapper->getCategories())
            ->set('readAccess', $readAccess);
    }

    public function showAction()
    {
        $articleMapper = new ArticleMapper();
        $categoryMapper = new CategoryMapper();
        $commentMapper = new CommentMapper();
        $userMapper = new UserMapper();
        $pagination = new \Ilch\Pagination();

        $id = $this->getRequest()->getParam('id');
        if (empty($id) || !is_numeric($id)) {
            $this->redirect(['module' => 'error', 'controller' => 'index', 'action' => 'index', 'error' => 'Category', 'errorText' => 'notFound']);
            return;
        }

        $articlesCats = $categoryMapper->getCategoryById($this->getRequest()->getParam('id'));
        if (empty($articlesCats)) {
            $this->redirect(['module' => 'error', 'controller' => 'index', 'action' => 'index', 'error' => 'Category', 'errorText' => 'notFound']);
            return;
        }

        $this->getLayout()->header()
            ->css('static/css/article.css');
        $this->getLayout()->getTitle()
            ->add($this->getTranslator()->trans('menuArticle'))
            ->add($this->getTranslator()->trans('menuCats'))
            ->add($articlesCats->getName());
        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuArticle'), ['controller' => 'index', 'action' => 'index'])
            ->add($this->getTranslator()->trans('menuCats'), ['action' => 'index'])
            ->add($articlesCats->getName(), ['action' => 'show', 'id' => $articlesCats->getId()]);

        $pagination->setRowsPerPage(!$this->getConfig()->get('article_articlesPerPageCats') ? $this->getConfig()->get('defaultPaginationObjects') : $this->getConfig()->get('article_articlesPerPageCats'));
        $pagination->setPage($this->getRequest()->getParam('page'));

        $user = null;
        if ($this->getUser()) {
            $user = $userMapper->getUserById($this->getUser()->getId());
        }

        $readAccess = [3];
        if ($user) {
            foreach ($user->getGroups() as $us) {
                $readAccess[] = $us->getId();
            }
        }

        $this->getView()->set('categoryMapper', $categoryMapper)
            ->set('commentMapper', $commentMapper)
            ->set('article_articleRating', \Ilch\Registry::get('config')->get('article_articleRating'))
            ->set('articles', $articleMapper->getArticlesByCatsAccess($this->getRequest()->getParam('id'), $readAccess, $this->locale, $pagination))
            ->set('pagination', $pagination);
    }

    public function voteAction()
    {
        $articleMapper = new ArticleMapper();
        $articleMapper->saveVotes($this->getRequest()->getParam('id'), $this->getUser()->getId());

        $this->redirect(['action' => $this->getRequest()->getParam('from'), 'id' => $this->getRequest()->getParam('catId')]);
    }

    public function rssAction()
    {
        $this->sendFeed('rss');
    }

    public function atomAction()
    {
        $this->sendFeed('atom');
    }

    /**
     * Sends the RSS/Atom feed of all articles in the category that the
     * requesting user may read.
     *
     * @param string $type 'rss' or 'atom'
     * @since 2.2.23
     */
    private function sendFeed(string $type)
    {
        $articleMapper = new ArticleMapper();
        $categoryMapper = new CategoryMapper();
        $userMapper = new UserMapper();

        $id = $this->getRequest()->getParam('id');
        if (empty($id) || !is_numeric($id)) {
            $this->redirect(['module' => 'error', 'controller' => 'index', 'action' => 'index', 'error' => 'Category', 'errorText' => 'notFound']);
            return;
        }

        $articlesCats = $categoryMapper->getCategoryById($id);
        if (empty($articlesCats)) {
            $this->redirect(['module' => 'error', 'controller' => 'index', 'action' => 'index', 'error' => 'Category', 'errorText' => 'notFound']);
            return;
        }

        $catId = (int) $id;

        $groupIds = $this->getFeedGroupIds($userMapper);
        $limit = $this->getFeedLimit();
        $newest = $articleMapper->getFeedNewestDate($this->locale, $groupIds, $catId);

        $etag = $this->createFeedEtag($type, $newest, $groupIds, $limit, $catId);

        if ($this->isFeedNotModified($etag)) {
            header('ETag: ' . $etag);
            header('Cache-Control: max-age=300');
            http_response_code(304);
            exit();
        }

        header('Content-Type: application/' . $type . '+xml; charset=utf-8');
        header('ETag: ' . $etag);
        header('Cache-Control: max-age=300');

        $articles = $articleMapper->getFeedArticles($this->locale, $limit, $groupIds, $catId);

        $feed = new Feed();
        $context = $this->createFeedContext($type, $catId);

        echo $type === 'rss' ? $feed->rss($articles, $context) : $feed->atom($articles, $context);

        // Stop execution so the page layout is not rendered after the feed.
        exit();
    }

    /**
     * Gets the group IDs used to filter the feed articles.
     *
     * @param UserMapper $userMapper
     * @return array|null null means that no access filtering is applied (admin)
     * @since 2.2.23
     */
    private function getFeedGroupIds(UserMapper $userMapper): ?array
    {
        if ($this->getUser() && $this->getUser()->isAdmin()) {
            return null;
        }

        $user = null;
        if ($this->getUser()) {
            $user = $userMapper->getUserById($this->getUser()->getId());
        }

        $readAccess = [3];
        if ($user) {
            foreach ($user->getGroups() as $us) {
                $readAccess[] = $us->getId();
            }
        }

        return $readAccess;
    }

    /**
     * Gets the number of articles of the feed.
     *
     * @return int
     * @since 2.2.23
     */
    private function getFeedLimit(): int
    {
        $limit = (int) $this->getConfig()->get('article_feedLimit');

        return $limit < 1 ? 20 : $limit;
    }

    /**
     * Creates the ETag of the feed.
     *
     * @param string $type 'rss' or 'atom'
     * @param string|null $newest The newest creation date of the visible articles
     * @param array|null $groupIds
     * @param int $limit
     * @param int $catId
     * @return string
     * @since 2.2.23
     */
    private function createFeedEtag(string $type, ?string $newest, ?array $groupIds, int $limit, int $catId): string
    {
        $parts = [
            $type,
            $this->locale,
            (string) $catId,
            (string) $newest,
            $groupIds === null ? 'admin' : implode(',', $groupIds),
            (string) $limit,
        ];

        return '"' . sha1(implode('|', $parts)) . '"';
    }

    /**
     * Checks whether the client has an up-to-date copy of the feed.
     *
     * @param string $etag
     * @return bool
     * @since 2.2.23
     */
    private function isFeedNotModified(string $etag): bool
    {
        $ifNoneMatch = $_SERVER['HTTP_IF_NONE_MATCH'] ?? '';

        if ($ifNoneMatch === '') {
            return false;
        }

        if ($ifNoneMatch === '*') {
            return true;
        }

        foreach (explode(',', $ifNoneMatch) as $tag) {
            $tag = trim($tag, " \f\n\r\t\v\x00");

            if ($tag === $etag || $tag === 'W/' . $etag) {
                return true;
            }
        }

        return false;
    }

    /**
     * Creates the context for the feed.
     *
     * @param string $type 'rss' or 'atom'
     * @param int $catId
     * @return array
     * @since 2.2.23
     */
    private function createFeedContext(string $type, int $catId): array
    {
        return [
            'siteTitle' => (string) $this->getConfig()->get('page_title'),
            'siteDescription' => $this->getTranslator()->trans('rssDesc', $this->getConfig()->get('page_title')),
            'locale' => $this->getTranslator()->getLocale(),
            'channelUrl' => $this->getLayout()->getUrl(['action' => 'show', 'id' => $catId]),
            'feedUrl' => $this->getLayout()->getUrl(['action' => $type, 'id' => $catId]),
            // Permalinks are routed as <base>/index.php/<perma>, see the
            // AfterDatabaseLoad plugin of this module.
            'permaUrlPrefix' => $this->getLayout()->getBaseUrl() . 'index.php/',
            'articleUrlPrefix' => $this->getLayout()->getUrl(['controller' => 'index', 'action' => 'show', 'id' => '']) . '/',
        ];
    }
}
