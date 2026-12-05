<?php

/** @var \Ilch\View $this */
?>
<h1><?=$this->getTrans('settings') ?></h1>
<form method="POST">
    <?=$this->getTokenField() ?>
    <div class="row mb-3<?=$this->validation()->hasError('articlesPerPage') ? ' has-error' : '' ?>">
        <label for="articlesPerPageInput" class="col-lg-2 col-form-label">
            <?=$this->getTrans('articlesPerPage') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="articlesPerPageInput"
                   name="articlesPerPage"
                   min="1"
                   value="<?=($this->get('articlesPerPage') != '') ? $this->escape($this->get('articlesPerPage')) : $this->originalInput('articlesPerPage') ?>" />
        </div>
    </div>
    <div class="row mb-3<?=$this->validation()->hasError('articlesPerPageArchive') ? ' has-error' : '' ?>">
        <label for="articlesPerPageArchiveInput" class="col-lg-2 col-form-label">
            <?=$this->getTrans('articlesPerPageArchive') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="articlesPerPageArchiveInput"
                   name="articlesPerPageArchive"
                   min="1"
                   value="<?=($this->get('articlesPerPageArchive') != '') ? $this->escape($this->get('articlesPerPageArchive')) : $this->originalInput('articlesPerPageArchive') ?>" />
        </div>
    </div>
    <div class="row mb-3<?=$this->validation()->hasError('articlesPerPageCats') ? ' has-error' : '' ?>">
        <label for="articlesPerPageCatsInput" class="col-lg-2 col-form-label">
            <?=$this->getTrans('articlesPerPageCats') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="articlesPerPageCatsInput"
                   name="articlesPerPageCats"
                   min="1"
                   value="<?=($this->get('articlesPerPageCats') != '') ? $this->escape($this->get('articlesPerPageCats')) : $this->originalInput('articlesPerPageCats') ?>" />
        </div>
    </div>
    <div class="row mb-3<?=$this->validation()->hasError('articlesPerPageKeywords') ? ' has-error' : '' ?>">
        <label for="articlesPerPageKeywordsInput" class="col-lg-2 col-form-label">
            <?=$this->getTrans('articlesPerPageKeywords') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="articlesPerPageKeywordsInput"
                   name="articlesPerPageKeywords"
                   min="1"
                   value="<?=($this->get('articlesPerPageKeywords') != '') ? $this->escape($this->get('articlesPerPageKeywords')) : $this->originalInput('articlesPerPageKeywords') ?>" />
        </div>
    </div>
    <div class="row mb-3<?=$this->validation()->hasError('articleRating') ? ' has-error' : '' ?>">
        <div class="col-lg-2 col-form-label">
            <?=$this->getTrans('articleRating') ?>
        </div>
        <div class="col-lg-4">
            <div class="flipswitch">
                <input type="radio" class="flipswitch-input" id="articleRating-on" name="articleRating" value="1" <?=($this->get('articleRating') == '1') ? 'checked="checked"' : '' ?> />
                <label for="articleRating-on" class="flipswitch-label flipswitch-label-on"><?=$this->getTrans('on') ?></label>
                <input type="radio" class="flipswitch-input" id="articleRating-off" name="articleRating" value="0" <?=($this->get('articleRating') != '1') ? 'checked="checked"' : '' ?> />
                <label for="articleRating-off" class="flipswitch-label flipswitch-label-off"><?=$this->getTrans('off') ?></label>
                <span class="flipswitch-selection"></span>
            </div>
        </div>
    </div>
    <div class="row mb-3<?=$this->validation()->hasError('disableComments') ? ' has-error' : '' ?>">
        <div class="col-lg-2 col-form-label">
            <?=$this->getTrans('disableComments') ?>
        </div>
        <div class="col-lg-4">
            <div class="flipswitch">
                <input type="radio" class="flipswitch-input" id="disableComments-on" name="disableComments" value="1" <?=($this->get('disableComments') == '1') ? 'checked="checked"' : '' ?> />
                <label for="disableComments-on" class="flipswitch-label flipswitch-label-on"><?=$this->getTrans('on') ?></label>
                <input type="radio" class="flipswitch-input" id="disableComments-off" name="disableComments" value="0" <?=($this->get('disableComments') != '1') ? 'checked="checked"' : '' ?> />
                <label for="disableComments-off" class="flipswitch-label flipswitch-label-off"><?=$this->getTrans('off') ?></label>
                <span class="flipswitch-selection"></span>
            </div>
        </div>
    </div>

    <h2><?=$this->getTrans('feedSettings') ?></h2>
    <div class="row mb-3<?=$this->validation()->hasError('feedLimit') ? ' has-error' : '' ?>">
        <label for="feedLimit" class="col-lg-2 col-form-label">
            <?=$this->getTrans('feedLimit') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="feedLimit"
                   name="feedLimit"
                   min="1"
                   value="<?=($this->get('feedLimit') != '') ? $this->escape($this->get('feedLimit')) : $this->originalInput('feedLimit') ?>" />
        </div>
    </div>

    <h2><?=$this->getTrans('boxSettings') ?></h2>
    <b><?=$this->getTrans('boxArticle') ?></b>
    <div class="row mb-3<?=$this->validation()->hasError('boxArticleLimit') ? ' has-error' : '' ?>">
        <label for="boxArticleLimit" class="col-lg-2 col-form-label">
            <?=$this->getTrans('boxArticleLimit') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="boxArticleLimit"
                   name="boxArticleLimit"
                   min="1"
                   value="<?=($this->get('boxArticleLimit') != '') ? $this->escape($this->get('boxArticleLimit')) : $this->originalInput('boxArticleLimit') ?>" />
        </div>
    </div>
    <b><?=$this->getTrans('boxArchive') ?></b>
    <div class="row mb-3<?=$this->validation()->hasError('boxArchiveLimit') ? ' has-error' : '' ?>">
        <label for="boxArchiveLimit" class="col-lg-2 col-form-label">
            <?=$this->getTrans('boxArchiveLimit') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="boxArchiveLimit"
                   name="boxArchiveLimit"
                   min="1"
                   value="<?=($this->get('boxArchiveLimit') != '') ? $this->escape($this->get('boxArchiveLimit')) : $this->originalInput('boxArchiveLimit') ?>" />
        </div>
    </div>
    <b><?=$this->getTrans('boxKeywords') ?></b>
    <div class="row mb-3<?=$this->validation()->hasError('boxKeywordsH2') ? ' has-error' : '' ?>">
        <label for="boxKeywordsH2" class="col-lg-2 col-form-label">
            <?=$this->getTrans('boxKeywordsH2') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="boxKeywordsH2"
                   name="boxKeywordsH2"
                   min="1"
                   value="<?=($this->get('boxKeywordsH2') != '') ? $this->escape($this->get('boxKeywordsH2')) : $this->originalInput('boxKeywordsH2') ?>"
                   required />
        </div>
    </div>
    <div class="row mb-3<?=$this->validation()->hasError('boxKeywordsH3') ? ' has-error' : '' ?>">
        <label for="boxKeywordsH3" class="col-lg-2 col-form-label">
            <?=$this->getTrans('boxKeywordsH3') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="boxKeywordsH3"
                   name="boxKeywordsH3"
                   min="1"
                   value="<?=($this->get('boxKeywordsH3') != '') ? $this->escape($this->get('boxKeywordsH3')) : $this->originalInput('boxKeywordsH3') ?>"
                   required />
        </div>
    </div>
    <div class="row mb-3<?=$this->validation()->hasError('boxKeywordsH4') ? ' has-error' : '' ?>">
        <label for="boxKeywordsH4" class="col-lg-2 col-form-label">
            <?=$this->getTrans('boxKeywordsH4') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="boxKeywordsH4"
                   name="boxKeywordsH4"
                   min="1"
                   value="<?=($this->get('boxKeywordsH4') != '') ? $this->escape($this->get('boxKeywordsH4')) : $this->originalInput('boxKeywordsH4') ?>"
                   required />
        </div>
    </div>
    <div class="row mb-3<?=$this->validation()->hasError('boxKeywordsH5') ? ' has-error' : '' ?>">
        <label for="boxKeywordsH5" class="col-lg-2 col-form-label">
            <?=$this->getTrans('boxKeywordsH5') ?>
        </label>
        <div class="col-lg-1">
            <input type="number"
                   class="form-control"
                   id="boxKeywordsH5"
                   name="boxKeywordsH5"
                   min="1"
                   value="<?=($this->get('boxKeywordsH5') != '') ? $this->escape($this->get('boxKeywordsH5')) : $this->originalInput('boxKeywordsH5') ?>"
                   required />
        </div>
    </div>

    <?=$this->getSaveBar() ?>
</form>
