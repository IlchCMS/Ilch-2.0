<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Article\Controllers;

use Ilch\Comments;
use Modules\Article\Libs\Feed;
use Modules\Article\Mappers\Article as ArticleMapper;
use Modules\Article\Models\Article as ArticleModel;
use Modules\Article\Mappers\Category as CategoryMapper;
use Modules\Comment\Mappers\Comment as CommentMapper;
use Modules\User\Mappers\User as UserMapper;
use Modules\Article\Config\Config as ArticleConfig;
use Ilch\Layout\Helper\MetaTag\Model as MetaTagModel;

class Index extends \Ilch\Controller\Frontend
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
        $commentMapper = new CommentMapper();
        $userMapper = new UserMapper();
        $pagination = new \Ilch\Pagination();

        $this->getLayout()->header()
            ->css('static/css/article.css');
        $this->getLayout()->getTitle()
            ->add($this->getTranslator()->trans('menuArticle'));
        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuArticle'), ['action' => 'index']);

        $pagination->setRowsPerPage(!$this->getConfig()->get('article_articlesPerPage') ? $this->getConfig()->get('defaultPaginationObjects') : $this->getConfig()->get('article_articlesPerPage'));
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
            ->set('articles', $articleMapper->getArticlesByAccess($readAccess, $this->locale, $pagination))
            ->set('pagination', $pagination);
    }

    public function showAction()
    {
        $articleMapper = new ArticleMapper();
        $categoryMapper = new CategoryMapper();
        $commentMapper = new CommentMapper();
        $userMapper = new UserMapper();
        $config = \Ilch\Registry::get('config');

        $this->getLayout()->getTitle()
            ->add($this->getTranslator()->trans('menuArticle'));
        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuArticle'), ['action' => 'index']);

        // Preview from creating/editing an article
        if ($this->getRequest()->isPost() & $this->getRequest()->getParam('preview') === 'true') {
            $this->getLayout()->getTitle()
                ->add($this->getTranslator()->trans('preview'));
            $this->getLayout()->getHmenu()
                ->add($this->getTranslator()->trans('preview'), ['action' => 'index']);

            $catIds = '';
            if ($this->getRequest()->getPost('cats')) {
                $catIds = implode(',', $this->getRequest()->getPost('cats'));
            }

            $groups = '';
            if (!empty($this->getRequest()->getPost('groups'))) {
                $groups = implode(',', $this->getRequest()->getPost('groups'));
            }

            $article = new ArticleModel();
            $article->setCatId($catIds)
                ->setAuthorId($this->getUser()->getId())
                ->setDescription($this->getRequest()->getPost('description'))
                ->setKeywords($this->getRequest()->getPost('keywords'))
                ->setTitle($this->getRequest()->getPost('title'))
                ->setDateCreated(new \Ilch\Date($this->getRequest()->getPost('date_created')))
                ->setTeaser($this->getRequest()->getPost('teaser'))
                ->setContent($this->getRequest()->getPost('content'))
                ->setPerma($this->getRequest()->getPost('permaLink'))
                ->setTopArticle($this->getRequest()->getPost('topArticle'))
                ->setCommentsDisabled($this->getRequest()->getPost('commentsDisabled'))
                ->setReadAccess($groups)
                ->setImage($this->getRequest()->getPost('image'))
                ->setImageSource($this->getRequest()->getPost('imageSource'))
                ->setVisits(0)
                ->setVotes('');
        } else {
            $article = $articleMapper->getArticleByIdLocale($this->getRequest()->getParam('id'), $this->locale);
        }

        if ($article === null) {
            $this->redirect(['module' => 'error', 'controller' => 'index', 'action' => 'index', 'error' => 'Article', 'errorText' => 'notFound']);
            return;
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

        $adminAccess = null;
        if ($this->getUser()) {
            $adminAccess = $this->getUser()->isAdmin();
        }

        $hasReadAccess = (is_in_array($readAccess, explode(',', $article->getReadAccess())) || $adminAccess === true);

        if ($this->getUser() && $hasReadAccess && !$article->getCommentsDisabled()) {
            if ($this->getRequest()->getPost('saveComment')) {
                if (!$this->getRequest()->getPost('comment_text')) {
                    $this->redirect()
                        ->withMessage('emptyCommentText', 'danger')
                        ->to(['action' => 'show', 'id' => $this->getRequest()->getParam('id')]);
                }

                $comments = new Comments();
                $key = sprintf(ArticleConfig::COMMENT_KEY_TPL, $this->getRequest()->getParam('id'));

                if ($this->getRequest()->getPost('fkId')) {
                    $key .= '/id_c/' . $this->getRequest()->getPost('fkId');
                }

                $comments->saveComment($key, $this->getRequest()->getPost('comment_text'), $this->getUser()->getId());
                $this->redirect(['action' => 'show', 'id' => $this->getRequest()->getParam('id')]);
            }

            if ($this->getRequest()->getParam('commentId') && ($this->getRequest()->getParam('key') === 'up' || $this->getRequest()->getParam('key') === 'down')) {
                $commentId = $this->getRequest()->getParam('commentId');
                $comments = new Comments();

                $comments->saveVote($commentId, $this->getUser()->getId(), ($this->getRequest()->getParam('key') === 'up'));
                $this->redirect(['action' => 'show', 'id' => $this->getRequest()->getParam('id') . '#comment_' . $commentId]);
            }
        }

        $this->getLayout()->header()
            ->css('static/css/article.css')
            ->css('../comment/static/css/comment.css');
        $this->getLayout()->getTitle()
            ->add($this->getTranslator()->trans('menuCats'));
        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('menuCats'), ['controller' => 'cats', 'action' => 'index']);

        $catIds = [];
        if ($article->getCatId()) {
            $catIds = explode(',', $article->getCatId());
        }

        foreach ($catIds as $catId) {
            $articlesCats = $categoryMapper->getCategoryById($catId);
            $this->getLayout()->getTitle()->add($articlesCats->getName());
            $this->getLayout()->getHmenu()->add($articlesCats->getName(), ['controller' => 'cats', 'action' => 'show', 'id' => $catId]);
        }

        if ($hasReadAccess) {
            $this->getLayout()->getTitle()->add($article->getTitle());
            $this->getLayout()->getHmenu()->add($article->getTitle(), ['action' => 'show', 'id' => $article->getId()]);

            $this->getLayout()->set('metaDescription', $article->getDescription());
            $this->getLayout()->set('metaKeywords', $article->getKeywords());

            $metaTagModel = new MetaTagModel();
            $metaTagModel->setName('og:title')
                ->setContent($article->getTitle());
            $this->getLayout()->add('metaTags', 'og:title', $metaTagModel);

            if (!empty($article->getDescription())) {
                $metaTagModel = new MetaTagModel();
                $metaTagModel->setName('og:description')
                    ->setContent($article->getDescription());
                $this->getLayout()->add('metaTags', 'og:description', $metaTagModel);
            }

            $metaTagModel = new MetaTagModel();
            $metaTagModel->setName('og:type')
                ->setContent('article');
            $this->getLayout()->add('metaTags', 'og:type', $metaTagModel);

            if (!empty($article->getImage())) {
                $metaTagModel = new MetaTagModel();
                $metaTagModel->setName('og:image')
                    ->setContent(BASE_URL . '/' . $article->getImage());
                $this->getLayout()->add('metaTags', 'og:image', $metaTagModel);
            }

            if (!empty($article->getLocale())) {
                $metaTagModel = new MetaTagModel();
                $metaTagModel->setName('og:locale')
                    ->setContent($article->getLocale());
                $this->getLayout()->add('metaTags', 'og:locale', $metaTagModel);
            }
        }

        $articleModel = new ArticleModel();
        $articleModel->setId($article->getId())
            ->setVisits($article->getVisits() + 1);
        $articleMapper->saveVisits($articleModel);

        $this->getView()->set('userMapper', $userMapper)
            ->set('commentsCount', $commentMapper->getCountComments(sprintf(ArticleConfig::COMMENT_KEY_TPL, $this->getRequest()->getParam('id'))))
            ->set('categoryMapper', $categoryMapper)
            ->set('config', $config)
            ->set('article', $article)
            ->set('hasReadAccess', $hasReadAccess);
    }

    public function voteAction()
    {
        $id = $this->getRequest()->getParam('id');

        if ($this->getConfig()->get('article_articleRating')) {
            $articleMapper = new ArticleMapper();
            $userMapper = new UserMapper();

            $article = $articleMapper->getArticleByIdLocale($id, $this->locale);

            // Check readaccess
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

            $adminAccess = null;
            if ($this->getUser()) {
                $adminAccess = $this->getUser()->isAdmin();
            }

            if ($article !== null) {
                $hasReadAccess = (is_in_array($readAccess, explode(',', $article->getReadAccess())) || $adminAccess === true);

                if ($hasReadAccess) {
                    $articleMapper->saveVotes($id, $this->getUser()->getId());
                }
            }
        }

        $this->redirect(['action' => $this->getRequest()->getParam('from'), 'id' => $id]);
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
     * Sends the RSS/Atom feed of all articles that the requesting user may read.
     *
     * @param string $type 'rss' or 'atom'
     * @since 2.2.23
     */
    private function sendFeed(string $type)
    {
        $articleMapper = new ArticleMapper();
        $userMapper = new UserMapper();

        $groupIds = $this->getFeedGroupIds($userMapper);
        $limit = $this->getFeedLimit();
        $newest = $articleMapper->getFeedNewestDate($this->locale, $groupIds);

        $etag = $this->createFeedEtag($type, $newest, $groupIds, $limit);

        if ($this->isFeedNotModified($etag)) {
            header('ETag: ' . $etag);
            header('Cache-Control: max-age=300');
            http_response_code(304);
            exit();
        }

        header('Content-Type: application/' . $type . '+xml; charset=utf-8');
        header('ETag: ' . $etag);
        header('Cache-Control: max-age=300');

        $articles = $articleMapper->getFeedArticles($this->locale, $limit, $groupIds);

        $feed = new Feed();
        $context = $this->createFeedContext($type);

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
     * @param int|null $catId
     * @return string
     * @since 2.2.23
     */
    private function createFeedEtag(string $type, ?string $newest, ?array $groupIds, int $limit, ?int $catId = null): string
    {
        $parts = [
            $type,
            $this->locale,
            (string) ($catId ?? ''),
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
     * @return array
     * @since 2.2.23
     */
    private function createFeedContext(string $type): array
    {
        return [
            'siteTitle' => (string) $this->getConfig()->get('page_title'),
            'siteDescription' => $this->getTranslator()->trans('rssDesc', $this->getConfig()->get('page_title')),
            'locale' => $this->getTranslator()->getLocale(),
            'channelUrl' => $this->getLayout()->getUrl(['controller' => 'index', 'action' => 'index']),
            'feedUrl' => $this->getLayout()->getUrl(['action' => $type]),
            // Permalinks are routed as <base>/index.php/<perma>, see the
            // AfterDatabaseLoad plugin of this module.
            'permaUrlPrefix' => $this->getLayout()->getBaseUrl() . 'index.php/',
            'articleUrlPrefix' => $this->getLayout()->getUrl(['controller' => 'index', 'action' => 'show', 'id' => '']) . '/',
        ];
    }
}
