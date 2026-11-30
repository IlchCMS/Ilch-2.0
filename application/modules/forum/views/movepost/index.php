<?php

/** @var \Ilch\View $this */

use Ilch\View;
use Modules\Forum\Models\ForumItem;

/** @var \Modules\Forum\Models\ForumTopic $topic */
$topic = $this->get('topic');
/** @var \Modules\Forum\Models\ForumItem $forum */
$forum = $this->get('forum');
/** @var \Modules\Forum\Models\ForumItem $cat */
$cat = $this->get('cat');
/** @var \Modules\Forum\Models\ForumItem[] $forumItems */
$forumItems = $this->get('forumItems');
/** @var \Modules\Forum\Models\Prefix[]|null $prefixes */
$prefixes = $this->get('prefixes');
/** @var int[] $selectedPostIds */
$selectedPostIds = $this->get('selectedPostIds');
/** @var bool $allPosts */
$allPosts = (bool) $this->get('allPosts');

$adminAccess = null;
if ($this->getUser()) {
    $adminAccess = $this->getUser()->isAdmin();
}

/**
 * @param ForumItem $item
 * @param View $obj
 */
function recForum(ForumItem $item, View $obj)
{
    $subItems = $item->getSubItems();
    $adminAccess = null;
    if ($obj->getUser()) {
        $adminAccess = $obj->getUser()->isAdmin();
    }
    $subItemsFalse = false;
    if (!empty($subItems) && ($item->getType() === 0)) {
        foreach ($subItems as $subItem) {
            if ($adminAccess || $subItem->getReadAccess()) {
                $subItemsFalse = true;
            }
        }
    }
    if ($subItemsFalse && $item->getType() === 0) {
        echo '<optgroup label="' . $obj->escape($item->getTitle()) . '">';
    }
    if ($adminAccess || $item->getReadAccess()) {
        if ($item->getType() != 0) {
            $selected = '';
            if ($item->getId() == $obj->originalInput('targetForumId')) {
                $selected = 'selected="selected"';
            }
            echo '<option value="' . $item->getId() . '" ' . $selected . '>' . $obj->escape($item->getTitle()) . '</option>';
        }
    }
    if (!empty($subItems)) {
        foreach ($subItems as $subItem) {
            recForum($subItem, $obj);
        }
    }
}
?>

<link href="<?=$this->getModuleUrl('static/css/forum.css') ?>" rel="stylesheet">

<div id="forum">
    <div class="forum-head">
        <h1>
            <a href="<?=$this->getUrl(['controller' => 'index', 'action' => 'index']) ?>"><?=$this->getTrans('forum') ?></a>
            <i class="fa-solid fa-chevron-right"></i> <a href="<?=$this->getUrl(['controller' => 'showcat', 'action' => 'index', 'id' => $cat->getId()]) ?>"><?=$this->escape($cat->getTitle()) ?></a>
            <i class="fa-solid fa-chevron-right"></i> <a href="<?=$this->getUrl(['controller' => 'showtopics', 'action' => 'index', 'forumid' => $forum->getId()]) ?>"><?=$this->escape($forum->getTitle()) ?></a>
            <i class="fa-solid fa-chevron-right"></i> <a href="<?=$this->getUrl(['controller' => 'showposts', 'action' => 'index', 'topicid' => $topic->getId()]) ?>"><?=$this->escape($topic->getTopicTitle()) ?></a>
            <i class="fa-solid fa-chevron-right"></i> <?=$this->getTrans('movePostsTo') ?>
        </h1>
    </div>
    <div class="row">
        <div class="col-xl-12">
            <div class="new-post-head ilch-head">
                <?=$this->getTrans('movePostsTo') ?>
            </div>
        </div>
        <div class="col-xl-12">
            <div class="new-topic ilch-bg ilch-border">
                <div class="row mb-3">
                    <div class="col-xl-12">
                        <?php if ($allPosts) : ?>
                            <?=$this->getTrans('allPostsSelected') ?>
                        <?php else : ?>
                            <?=$this->getTrans('postsSelected', count($selectedPostIds)) ?>
                        <?php endif; ?>
                    </div>
                </div>
                <form method="POST" id="movePostsForm">
                    <?=$this->getTokenField() ?>
                    <input type="hidden" name="topicid" value="<?=$topic->getId() ?>" />
                    <input type="hidden" name="allPosts" value="<?=$allPosts ? '1' : '0' ?>" />
                    <?php if (!$allPosts) : ?>
                        <?php foreach ($selectedPostIds as $postId) : ?>
                            <input type="hidden" name="postids[]" value="<?=$postId ?>" />
                        <?php endforeach; ?>
                    <?php endif; ?>
                    <div class="row mb-3">
                        <label class="col-xl-2 col-form-label">
                            <?=$this->getTrans('movePostsTo') ?>
                        </label>
                        <div class="col-xl-10">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="moveTo" id="moveToExisting" value="topic" checked onchange="updateMoveTarget()">
                                <label class="form-check-label" for="moveToExisting"><?=$this->getTrans('moveToExistingTopic') ?></label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="moveTo" id="moveToNew" value="newtopic" onchange="updateMoveTarget()">
                                <label class="form-check-label" for="moveToNew"><?=$this->getTrans('moveToNewTopic') ?></label>
                            </div>
                        </div>
                    </div>
                    <div id="existingTopicRow" class="row mb-3">
                        <label for="targetTopicSearch" class="col-xl-2 col-form-label">
                            <?=$this->getTrans('selectTopic') ?>
                        </label>
                        <div class="col-xl-6">
                            <input type="text"
                                   class="form-control mb-2"
                                   id="targetTopicSearch"
                                   placeholder="<?=$this->getTrans('searchTopicPlaceholder') ?>"
                                   autocomplete="off" />
                            <select class="form-select" id="targetTopicId" name="targetTopicId">
                                <option value="0"></option>
                            </select>
                        </div>
                    </div>
                    <div id="newTopicRow" class="row mb-3" style="display: none;">
                        <label for="targetForumId" class="col-xl-2 col-form-label">
                            <?=$this->getTrans('selectForum') ?>
                        </label>
                        <div class="col-xl-6">
                            <select class="form-select" id="targetForumId" name="targetForumId">
                                <?php foreach ($forumItems as $item) : ?>
                                    <?php recForum($item, $this) ?>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div id="newTitleRow" class="row mb-3<?=$this->validation()->hasError('newTopicTitle') ? ' has-error' : '' ?>" style="display: none;">
                        <label for="newTopicTitle" class="col-xl-2 col-form-label">
                            <?=$this->getTrans('topicTitle') ?>
                        </label>
                        <div class="col-xl-6">
                            <input type="text"
                                   class="form-control"
                                   id="newTopicTitle"
                                   name="newTopicTitle"
                                   value="<?=$this->originalInput('newTopicTitle') ?>" />
                        </div>
                    </div>
                    <?php if ($forum->getPrefixes() != '') : ?>
                        <?php $prefixIds = explode(',', $forum->getPrefixes()); ?>
                        <?php array_unshift($prefixIds, ''); ?>
                        <div id="newPrefixRow" class="row mb-3" style="display: none;">
                            <label for="newTopicPrefix" class="col-xl-2 col-form-label">
                                <?=$this->getTrans('topicPrefix') ?>
                            </label>
                            <div class="col-xl-6">
                                <select class="form-select" id="newTopicPrefix" name="newTopicPrefix">
                                    <?php foreach ($prefixIds as $prefixId) : ?>
                                        <?php $selected = ''; ?>
                                        <?php if ($prefixId == $this->originalInput('newTopicPrefix')) : ?>
                                            <?php $selected = 'selected="selected"'; ?>
                                        <?php endif; ?>
                                        <?php if ($prefixId) : ?>
                                            <option <?=$selected ?> value="<?=$prefixId ?>"><?=$this->escape($prefixes[$prefixId]->getPrefix()) ?></option>
                                        <?php else : ?>
                                            <option <?=$selected ?> value="0"></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="row mb-3">
                        <div class="offset-xl-2 col-xl-10">
                            <button type="submit" class="btn btn-sm btn-primary" name="movePosts" value="movePosts">
                                <?=$this->getTrans('movePosts') ?>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
    const moveTopicSearchUrl = "<?= $this->getUrl(['controller' => 'movepost', 'action' => 'searchTopics', 'topicid' => $topic->getId()]) ?>";

    function fillTargetTopics(results) {
        const select = document.getElementById('targetTopicId');
        select.length = 0;
        select.appendChild(new Option('', '0'));
        for (const topic of results) {
            const prefixText = topic.prefix ? '[' + topic.prefix + '] ' : '';
            select.appendChild(new Option(prefixText + topic.title + ' – ' + topic.forumName, topic.id));
        }
    }

    let topicSearchRequest = null;
    let topicSearchTimer = null;

    function searchTargetTopics(query) {
        if (topicSearchRequest) {
            topicSearchRequest.abort(); // stale response from fast typing
        }

        // Ilch 2 reads parameters from the URL path:
        // index.php/forum/movepost/searchTopics/topicid/<id>/query/<value>
        const url = query === ''
            ? moveTopicSearchUrl
            : moveTopicSearchUrl + '/query/' + encodeURIComponent(query);

        topicSearchRequest = $.getJSON(url, function (data) {
            fillTargetTopics(data.topics || []);
        });
    }

    document.getElementById('targetTopicSearch').addEventListener('input', function () {
        const value = this.value.trim();
        if (topicSearchTimer) {
            clearTimeout(topicSearchTimer);
            topicSearchTimer = null;
        }
        topicSearchTimer = setTimeout(function () {
            topicSearchTimer = null;
            searchTargetTopics(value);
        }, 250);
    });

    // Enter in the search field runs the search immediately instead of
    // waiting for the debounce.
    document.getElementById('targetTopicSearch').addEventListener('keydown', function (event) {
        if (event.key === 'Enter') {
            event.preventDefault();
            if (topicSearchTimer) {
                clearTimeout(topicSearchTimer);
                topicSearchTimer = null;
            }
            searchTargetTopics(this.value.trim());
        }
    });

    function updateMoveTarget() {
        var toNew = document.getElementById('moveToNew').checked;
        document.getElementById('existingTopicRow').style.display = toNew ? 'none' : '';
        document.getElementById('newTopicRow').style.display = toNew ? '' : 'none';
        document.getElementById('newTitleRow').style.display = toNew ? '' : 'none';
        var prefixRow = document.getElementById('newPrefixRow');
        if (prefixRow) {
            prefixRow.style.display = toNew ? '' : 'none';
        }
    }

    // The form must not be submitted while no target topic is selected.
    document.getElementById('movePostsForm').addEventListener('submit', function (event) {
        if (!document.getElementById('moveToNew').checked) {
            const selected = document.getElementById('targetTopicId').value;
            if (selected === '' || selected === '0') {
                event.preventDefault();
                alert('<?= $this->getTrans('noTargetTopicSelected') ?>');
            }
        }
    });

    updateMoveTarget();
    // Initial load: offer the first matching topics, like the user search.
    searchTargetTopics('');
</script>
