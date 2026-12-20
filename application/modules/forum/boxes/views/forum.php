<?php

/** @var \Ilch\View $this */

use Ilch\Date;

/** @var bool $DESCPostorder */
$DESCPostorder = $this->get('DESCPostorder');
/** @var int $postsPerPage */
$postsPerPage = $this->get('postsPerPage');
?>

<link href="<?=$this->getBoxUrl('static/css/forum.css') ?>" rel="stylesheet">

<?php if (!empty($this->get('lastActiveTopicsToShow'))) : ?>
    <ul class="list-unstyled">
        <?php
        /** @var \Modules\Forum\Models\ForumTopic $topic */
        foreach ($this->get('lastActiveTopicsToShow') as $topic) : ?>
            <li style="line-height: 15px;">
                <?php if ($this->getUser()) : ?>
                    <?php if ($topic['lastPost']->getRead()) : ?>
                        <i class="fa-regular fa-file forum-box-topic-icon" aria-label="<?=$this->getTrans('read') ?>"></i>
                    <?php else : ?>
                        <i class="fa-regular fa-file forum-box-topic-icon forum-box-topic-icon-unread" aria-label="<?=$this->getTrans('unread') ?>"></i>
                    <?php endif; ?>
                <?php else : ?>
                    <i class="fa-regular fa-file forum-box-topic-icon" aria-label="<?=$this->getTrans('read') ?>"></i>
                <?php endif; ?>
                <a href="<?=$this->getUrl(['module' => 'forum', 'controller' => 'showposts', 'action' => 'index', 'topicid' => $topic['topicId'], 'page' => ($DESCPostorder ? 1 : ceil($topic['countPosts'] / $postsPerPage))]) ?>#<?=$topic['lastPost']->getId() ?>">
                    <?=$this->escape($topic['topicTitle']) ?>
                </a>
                <br />
                <small>
                    <?php $date = new Date($topic['lastPost']->getDateCreated()); ?>
                    <?=$this->getTrans('by') ?> <a href="<?=$this->getUrl(['module' => 'user', 'controller' => 'profil', 'action' => 'index', 'user' => $topic['lastPost']->getAutor()->getId()]) ?>"><?=$this->escape($topic['lastPost']->getAutor()->getName()) ?></a><br>
                    <?=$date->format('d.m.y - H:i', true) ?> <?=$this->getTrans('clock') ?>
                </small>
            </li>
        <?php endforeach; ?>
    </ul>
<?php else : ?>
    <?=$this->getTrans('noPosts') ?>
<?php endif; ?>
