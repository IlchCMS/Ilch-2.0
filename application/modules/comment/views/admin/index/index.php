<?php

/** @var \Ilch\View $this */

/** @var \Modules\Admin\Mappers\Module $modulesMapper */
$modulesMapper = $this->get('modulesMapper');
/** @var array<string, int> $moduleCounts */
$moduleCounts = $this->get('moduleCounts');
/** @var string $locale */
$locale = $this->get('locale');
?>

<h1><?=$this->getTrans('manage') ?></h1>
<form method="POST">
    <?=$this->getTokenField() ?>
    <div class="table-responsive">
        <table class="table table-hover table-striped">
            <colgroup>
                <col />
                <col class="col-xl-1" />
            </colgroup>
            <thead>
                <tr>
                    <th><?=$this->getTrans('commentModul') ?></th>
                    <th class="text-center"><?=$this->getTrans('comments') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php if ($this->get('modules')): ?>
                    <?php foreach ($this->get('modules') as $module): ?>
                        <?php $moduleEntry = $modulesMapper->getModulesByKey($module, $locale); ?>
                        <?php $moduleName = $moduleEntry ? $this->escape($moduleEntry->getName()) : $this->escape($module); ?>
                        <tr>
                            <td><a href="<?=$this->getUrl('admin/comment/index/show/key/' . $module) ?>"><?=$moduleName ?></a>
                            <td class="text-center"><?=$moduleCounts[$module] ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="2"><?=$this->getTrans('noComments') ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</form>
