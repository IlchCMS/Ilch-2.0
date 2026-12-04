<?php

/** @var \Ilch\View $this */

$cronCheckUrl = $this->get('cronCheckUrl');
?>

<h1><?=$this->getTrans('cronCheckTitle') ?></h1>

<p><?=$this->getTrans('cronCheckHint') ?></p>

<div class="table-responsive">
    <table class="table table-hover table-striped">
        <colgroup>
            <col class="col-xl-3">
            <col />
        </colgroup>
        <tbody>
            <tr>
                <td><?=$this->getTrans('cronCheckUrl') ?></td>
                <td><code><?=$this->escape($cronCheckUrl) ?></code></td>
            </tr>
            <tr>
                <td><?=$this->getTrans('cronCheckCrontab') ?></td>
                <td><code>* * * * * curl -s -o /dev/null '<?=$this->escape($cronCheckUrl) ?>'</code></td>
            </tr>
        </tbody>
    </table>
</div>

<a class="btn btn-primary showOverlay"
   href="<?=$this->getUrl(['action' => 'index', 'regenerate' => '1'], null, true) ?>">
    <i class="fa-solid fa-rotate"></i> <?=$this->getTrans('cronCheckRegenerate') ?>
</a>
<p class="mt-2"><small><?=$this->getTrans('cronCheckRegenNote') ?></small></p>
