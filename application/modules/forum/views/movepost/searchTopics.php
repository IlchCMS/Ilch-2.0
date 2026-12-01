<?php
/**
 * JSON response for the AJAX target topic search of the movepost form.
 * {topics: [{id: int, title: string, prefix: string, forumName: string}, ...]}
 *
 * @var \Ilch\View $this
 *
 * @var \Modules\Forum\Models\ForumTopic[] $topics
 * @var array $forumTitles
 */
$topics = [];
$forumTitles = $this->get('forumTitles');
foreach ($this->get('topics') as $topic) {
    $prefix = $topic->getTopicPrefix();
    $topics[] = [
        'id' => (int) $topic->getId(),
        'title' => $topic->getTopicTitle(),
        'prefix' => ($prefix !== null && (int) $prefix->getId() > 0) ? $prefix->getPrefix() : '',
        'forumName' => $forumTitles[(int) $topic->getForumId()] ?? '',
    ];
}

echo json_encode(['topics' => $topics]);
