<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Forum\Controllers;

use Ilch\Controller\Frontend;
use Ilch\Date;
use Ilch\Validation;
use Modules\Forum\Mappers\Forum as ForumMapper;
use Modules\Forum\Mappers\Prefixes as PrefixMapper;
use Modules\Forum\Mappers\Topic as TopicMapper;
use Modules\Forum\Mappers\Post as PostMapper;
use Modules\Forum\Models\ForumItem;
use Modules\Forum\Models\ForumTopic as ForumTopicModel;
use Modules\Forum\Models\Prefix as PrefixModel;

class Movepost extends Frontend
{
    public function indexAction()
    {
        $forumMapper = new ForumMapper();
        $topicMapper = new TopicMapper();
        $postMapper = new PostMapper();

        $user = $this->getUser();
        $topicId = (int) $this->getRequest()->getParam('topicid');

        if (!$user || !($user->hasAccess('module_forum') || $user->isAdmin())) {
            $this->addMessage('noAccessForum', 'danger');
            $this->redirect(['controller' => 'showposts', 'action' => 'index', 'topicid' => $topicId]);
        }

        // The selection travels with the request: POSTed from the selection
        // form of the source topic (stage 1) or from this form (stage 2),
        // or restored from the session after a validation error.
        $request = $this->getRequest();
        if ($request->isPost()) {
            $requestedIds = $request->getPost('postids');
            $allPosts = (bool) $request->getPost('allPosts');
        } else {
            $requestedIds = $request->getOldInput('postids');
            $allPosts = (bool) $request->getOldInput('allPosts');
        }

        $sourceTopic = $topicMapper->getTopicById($topicId);
        if ($sourceTopic === null) {
            if ($request->isPost()) {
                $this->addMessage('topicNotFound', 'danger');
                $this->redirect(['controller' => 'index', 'action' => 'index']);
            }
            $this->redirect(['module' => 'error', 'controller' => 'index', 'action' => 'index', 'error' => 'Topic', 'errorText' => 'notFound']);
        }

        // Only posts of the source topic may be moved: intersect the
        // submitted ids with the ids the topic actually has.
        $topicPosts = $postMapper->getPostsByTopicId($topicId);
        $topicPostIds = [];
        foreach ($topicPosts as $post) {
            $topicPostIds[] = (int) $post->getId();
        }

        if ($allPosts) {
            $postIds = $topicPostIds;
        } else {
            $postIds = array_values(array_intersect($topicPostIds, array_map('intval', (array) $requestedIds)));
        }

        if (empty($postIds)) {
            $this->addMessage('noPostsSelected', 'danger');
            $this->redirect(['controller' => 'showposts', 'action' => 'index', 'topicid' => $topicId]);
        }

        if ($request->isSecure() && $request->getPost('movePosts')) {
            $targetTopicId = 0;
            $targetForumId = 0;

            if ($request->getPost('moveTo') === 'newtopic') {
                $targetForumId = (int) $request->getPost('targetForumId');
                $targetForum = $forumMapper->getForumByIdUser($targetForumId, $user);
                if ($targetForum === null) {
                    $this->addMessage('forumNotFound', 'danger');
                    $this->redirect(['controller' => 'showposts', 'action' => 'index', 'topicid' => $topicId]);
                }

                $validation = Validation::create($request->getPost(), [
                    'newTopicTitle' => 'required',
                ]);

                if (!$validation->isValid()) {
                    $this->addMessage($validation->getErrorBag()->getErrorMessages(), 'danger', true);
                    $this->redirect()
                        ->withInput()
                        ->withErrors($validation->getErrorBag())
                        ->to(['controller' => 'movepost', 'action' => 'index', 'topicid' => $topicId]);
                }

                // The prefix select is built from the source forum's prefix
                // list; reset it if the prefix does not exist in the target.
                $prefixId = (int) ($request->getPost('newTopicPrefix') ?? 0);
                $forumPrefixes = $targetForum->getPrefixes();
                if (
                    $prefixId !== 0
                    && ($forumPrefixes === null || !in_array((string) $prefixId, array_map('strval', explode(',', $forumPrefixes))))
                ) {
                    $prefixId = 0;
                }

                $topicModel = new ForumTopicModel();
                $prefixModel = new PrefixModel();
                $prefixModel->setId($prefixId);
                $topicModel->setTopicPrefix($prefixModel)
                    ->setTopicTitle($this->getRequest()->getPost('newTopicTitle'))
                    ->setForumId($targetForumId)
                    ->setCreatorId($user->getId())
                    ->setType(0)
                    ->setDateCreated(new Date());
                $targetTopicId = $topicMapper->save($topicModel);
            } else {
                $targetTopicId = (int) $request->getPost('targetTopicId');
                if ($targetTopicId === 0) {
                    $this->addMessage('noTargetTopicSelected', 'danger');
                    $this->redirect()
                        ->withInput()
                        ->to(['controller' => 'movepost', 'action' => 'index', 'topicid' => $topicId]);
                }
                $targetTopic = $topicMapper->getTopicById($targetTopicId);
                if ($targetTopic === null) {
                    $this->addMessage('topicNotFound', 'danger');
                    $this->redirect(['controller' => 'showposts', 'action' => 'index', 'topicid' => $topicId]);
                }
                $targetForumId = (int) $targetTopic->getForumId();
            }

            $moved = $postMapper->moveByIds($postIds, $targetTopicId, $targetForumId);
            if ($moved === 0) {
                $this->addMessage('movePostsNoChange', 'danger');
                $this->redirect(['controller' => 'showposts', 'action' => 'index', 'topicid' => $topicId]);
            }

            $this->redirect()
                ->withMessage('saveSuccess')
                ->to(['controller' => 'showposts', 'action' => 'index', 'topicid' => $targetTopicId]);
        }

        $forum = $forumMapper->getForumByTopicIdUser($topicId, $user);
        if ($forum === null) {
            $this->redirect(['module' => 'error', 'controller' => 'index', 'action' => 'index', 'error' => 'Topic', 'errorText' => 'notFound']);
        }
        $cat = $forumMapper->getCatByParentId($forum->getParentId());

        $this->getLayout()->getTitle()
            ->add($this->getTranslator()->trans('forum'))
            ->add($cat->getTitle())
            ->add($forum->getTitle())
            ->add($this->getTranslator()->trans('movePostsTo'));
        $this->getLayout()->getHmenu()
            ->add($this->getTranslator()->trans('forum'), ['controller' => 'index', 'action' => 'index'])
            ->add($cat->getTitle(), ['controller' => 'showcat', 'action' => 'index', 'id' => $cat->getId()])
            ->add($forum->getTitle(), ['controller' => 'showtopics', 'action' => 'index', 'forumid' => $forum->getId()])
            ->add($this->getTranslator()->trans('movePostsTo'), ['action' => 'index', 'topicid' => $topicId]);

        // The forum tree is only needed for the "new topic" forum select.
        // Existing topics are resolved on demand by the AJAX search
        // (searchTopicsAction) instead of loading all topics of all
        // readable forums at once.
        $forumItems = $forumMapper->getForumItemsByParentIdsUser([0], $user);

        $this->getView()->set('topic', $sourceTopic)
            ->set('forum', $forum)
            ->set('cat', $cat)
            ->set('forumItems', $forumItems)
            ->set('prefixes', (new PrefixMapper())->getPrefixes())
            ->set('selectedPostIds', $postIds)
            ->set('allPosts', $allPosts);
    }

    /**
     * Collects the ids of all forums in the given tree that the user may
     * read (admins may read all). Mirrors the access check of the rec()
     * helper used by the topic move form.
     *
     * @param ForumItem[] $items
     * @param bool $adminAccess
     * @return int[]
     */
    private function collectForumIds(array $items, bool $adminAccess): array
    {
        $forumIds = [];
        foreach ($items as $item) {
            if ($item->getType() == 1 && ($adminAccess || $item->getReadAccess())) {
                $forumIds[] = $item->getId();
            }
            $subItems = $item->getSubItems();
            if (!empty($subItems)) {
                $forumIds = array_merge($forumIds, $this->collectForumIds($subItems, $adminAccess));
            }
        }

        return $forumIds;
    }

    /**
     * AJAX endpoint for the target topic search of the movepost form.
     *
     * Returns up to 50 readable topics whose title matches the query as
     * JSON: {topics: [{id, title, prefix, forumName}, ...]}.
     * The source topic is never offered as a target.
     *
     * @return void
     */
    public function searchTopicsAction()
    {
        header('Content-Type: application/json; charset=utf-8');

        $user = $this->getUser();
        if ($user === null || !($user->hasAccess('module_forum') || $user->isAdmin())) {
            $this->getView()->set('topics', []);
            $this->getView()->set('forumTitles', []);
            return;
        }

        $search = trim((string) $this->getRequest()->getParam('query', ''), " \f\n\r\t\v\x00");
        // Escape LIKE wildcards from user input.
        $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search);

        $forumMapper = new ForumMapper();
        $forumItems = $forumMapper->getForumItemsByParentIdsUser([0], $user);
        $forumIds = $this->collectForumIds($forumItems, $user->isAdmin());

        $topics = $forumIds === [] ? [] : (new TopicMapper())->searchTopics($search, $forumIds);

        // Moving the posts to their own topic is pointless.
        $sourceTopicId = (int) $this->getRequest()->getParam('topicid');
        if ($sourceTopicId > 0) {
            unset($topics[$sourceTopicId]);
        }

        $forumTitles = [];
        $this->collectForumTitles($forumItems, $forumTitles);

        $this->getView()->set('topics', $topics)
            ->set('forumTitles', $forumTitles);
    }

    /**
     * Collects the titles of all forums in the given tree as id => title.
     *
     * @param ForumItem[] $items
     * @param array $titles
     * @return void
     */
    private function collectForumTitles(array $items, array &$titles): void
    {
        foreach ($items as $item) {
            if ($item->getType() == 1) {
                $titles[$item->getId()] = $item->getTitle();
            }
            $subItems = $item->getSubItems();
            if (!empty($subItems)) {
                $this->collectForumTitles($subItems, $titles);
            }
        }
    }
}
