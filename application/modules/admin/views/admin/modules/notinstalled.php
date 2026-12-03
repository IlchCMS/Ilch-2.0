<?php

/** @var \Ilch\View $this */
?>

<link href="<?=$this->getModuleUrl('static/css/extsearch.css') ?>" rel="stylesheet">
<h1><?=$this->getTrans('modulesNotInstalled') ?></h1>
<?php if (!empty($this->get('modulesNotInstalled'))): ?>
    <?php

    /** @var \Modules\Admin\Models\Module[] $modulesNotInstalled */
    $modulesNotInstalled = $this->get('modulesNotInstalled');

    $modulesOnUpdateServer = $this->get('modulesOnUpdateServer');
    $moduleUpdateCheck = $this->get('moduleUpdateCheck');
    $cacheFilename = ROOT_PATH . '/cache/' . md5($this->get('updateserver')) . '.cache';
    $cacheFileDate = null;
    if (file_exists($cacheFilename)) {
        $cacheFileDate = new \Ilch\Date(date('Y-m-d H:i:s.', filemtime($cacheFilename)));
    }
    ?>
    <p><a href="<?=$this->getUrl(['action' => 'refreshurl', 'from' => 'notinstalled']) ?>" class="btn btn-primary"><?=$this->getTrans('searchForUpdates') ?></a> <span class="small"><?=(!empty($cacheFileDate)) ? $this->getTrans('lastUpdateOn') . ' ' . $this->getTrans($cacheFileDate->format('l', true)) . $cacheFileDate->format(', d. ', true) . $this->getTrans($cacheFileDate->format('F', true)) . $cacheFileDate->format(' Y H:i', true) : $this->getTrans('lastUpdateOn') . ': ' . $this->getTrans('lastUpdateUnknown') ?></span></p>
    <div id="modules" class="table-responsive">
        <table class="table table-hover table-striped">
            <colgroup>
                <col class="col-xl-2" />
                <col class="col-xl-1" />
                <col />
            </colgroup>
            <thead>
                <tr>
                    <th><?=$this->getTrans('name') ?></th>
                    <th><?=$this->getTrans('version') ?></th>
                    <th><?=$this->getTrans('desc') ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($modulesNotInstalled as $module): ?>
                    <?php
                    $content = $module->getContentForLocale($this->getTranslator()->getLocale());

                    $moduleOnUpdateServerFound = null;
                    foreach ($modulesOnUpdateServer as $moduleOnUpdateServer) {
                        if ($moduleOnUpdateServer->key == $module->getKey()) {
                            $moduleOnUpdateServerFound = $moduleOnUpdateServer;
                            break;
                        }
                    }

                    $phpExtension = [];
                    if ($module->getPHPExtension()) {
                        foreach (array_keys($module->getPHPExtension()) as $extension) {
                            $phpExtension[] = extension_loaded($extension)
                                ? '<span class="text-success">' . $this->escape($extension) . '</span>'
                                : '<span class="text-danger">' . $this->escape($extension) . '</span>';
                        }

                        $phpExtension = implode(', ', $phpExtension);
                    }

                    $phpVersion = $moduleUpdateCheck->isPhpVersionTooLow($module)
                        ? '<span class="text-danger">' . $this->escape($module->getPHPVersion()) . '</span>'
                        : '<span class="text-success">' . $this->escape($module->getPHPVersion()) . '</span>';

                    $ilchCore = $moduleUpdateCheck->isCoreVersionTooLow($module, $this->get('coreVersion'))
                        ? '<span class="text-danger">' . $this->escape($module->getIlchCore()) . '</span>'
                        : '<span class="text-success">' . $this->escape($module->getIlchCore()) . '</span>';
                    ?>
                    <tr id="Module_<?=$module->getKey() ?>">
                        <td>
                            <?=$this->escape($content['name']) ?>
                            <br />
                            <small>
                                <?=$this->getTrans('author') ?>:
                                <?php if ($module->getLink() != ''): ?>
                                    <a href="<?=$this->escape($module->getLink()) ?>" title="<?=$this->escape($module->getAuthor()) ?>" target="_blank" rel="noopener">
                                        <i><?=$this->escape($module->getAuthor()) ?></i>
                                    </a>
                                <?php else: ?>
                                    <i><?=$this->escape($module->getAuthor()) ?></i>
                                <?php endif; ?>
                            </small>
                            <br /><br />
                            <?php if ($moduleUpdateCheck->isPhpExtensionMissing($module)): ?>
                                <button class="btn disabled"
                                        title="<?=$this->getTrans('phpExtensionError') ?>">
                                    <i class="fa-regular fa-floppy-disk"></i>
                                </button>
                            <?php elseif ($moduleUpdateCheck->isPhpVersionTooLow($module)): ?>
                                <button class="btn disabled"
                                        title="<?=$this->getTrans('phpVersionError') ?>">
                                    <i class="fa-regular fa-floppy-disk"></i>
                                </button>
                            <?php elseif ($moduleUpdateCheck->isCoreVersionTooLow($module, $this->get('coreVersion'))): ?>
                                <button class="btn disabled"
                                        title="<?=$this->getTrans('ilchCoreError') ?>">
                                    <i class="fa-regular fa-floppy-disk"></i>
                                </button>
                            <?php elseif ($moduleUpdateCheck->isModuleTooOld($module)): ?>
                                <button class="btn disabled"
                                        title="<?=$this->getTrans('moduleTooOld') ?>">
                                    <i class="fa-regular fa-floppy-disk"></i>
                                </button>
                            <?php elseif (!$moduleUpdateCheck->ownDependenciesMet($this->get('versionsOfModules'), $this->get('dependencies')[$module->getKey()] ?? null, true)): ?>
                                <button class="btn disabled"
                                        title="<?=$this->getTrans('dependencyError') ?>">
                                    <i class="fa-regular fa-floppy-disk"></i>
                                </button>
                            <?php else: ?>
                                <form method="POST" action="<?=$this->getUrl(['action' => 'install', 'key' => $module->getKey(), 'from' => 'notinstalled']) ?>">
                                    <?=$this->getTokenField() ?>
                                    <button type="submit"
                                            class="btn btn-outline-secondary showOverlay"
                                            title="<?=$this->getTrans('installModule') ?>">
                                        <i class="fa-regular fa-floppy-disk"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php if ($moduleOnUpdateServerFound): ?>
                                <a href="<?=$this->getUrl(['action' => 'show', 'id' => $moduleOnUpdateServerFound->id]) ?>" title="<?=$this->getTrans('info') ?>">
                                    <span class="btn btn-outline-secondary">
                                        <i class="fa-solid fa-info text-info"></i>
                                    </span></a>
                            <?php else: ?>
                                <span class="btn btn-outline-secondary"
                                      data-bs-toggle="modal"
                                      data-bs-target="#infoModal<?=$module->getKey() ?>"
                                      title="<?=$this->getTrans('info') ?>">
                                    <i class="fa-solid fa-info text-info"></i>
                                </span>
                            <?php endif; ?>
                            <a href="<?=$this->getUrl(['action' => 'delete', 'key' => $module->getKey()], null, true) ?>" class="btn btn-outline-secondary" title="<?=$this->getTrans('delete') ?>">
                                <i class="fa-regular fa-trash-can text-warning"></i>
                            </a>
                        </td>
                        <td><?=$this->escape($module->getVersion()) ?></td>
                        <td>
                            <?php if (!empty($content['description'])): ?>
                                <?=$this->escape($content['description']) ?>
                            <?php endif; ?>
                            <?=($moduleOnUpdateServerFound && $moduleOnUpdateServerFound->official) ? '<span class="ilch-official">ilch</span>' : '' ?>
                        </td>
                    </tr>

                    <?php
                    if ($module->getLink() != '') {
                        $author = '<a href="' . $this->escape($module->getLink()) . '" title="' . $this->escape($module->getAuthor()) . '" target="_blank" rel="noopener">' . $this->escape($module->getAuthor()) . '</a>';
                    } else {
                        $author = $this->escape($module->getAuthor());
                    }
                    $moduleInfo = '<b>' . $this->getTrans('name') . ':</b> ' . $this->escape($content['name']) . '<br />
                            <b>' . $this->getTrans('version') . ':</b> ' . $this->escape($module->getVersion()) . '<br />
                            <b>' . $this->getTrans('author') . ':</b> ' . $author . '<br /><br />
                            <b>' . $this->getTrans('requirements') . '</b><br />
                            <b>' . $this->getTrans('ilchCoreVersion') . ':</b> ' . $ilchCore . '<br />
                            <b>' . $this->getTrans('phpVersion') . ':</b> ' . $phpVersion . '<br />';
                    if ($module->getPHPExtension()) {
                        $moduleInfo .= '<b>' . $this->getTrans('phpExtensions') . ':</b> ' . $phpExtension . '<br />';
                    }
                    if ($module->getDepends()) {
                        $moduleInfo .= '<b>' . $this->getTrans('dependencies') . ':</b><br />';

                        foreach ($module->getDepends() as $key => $value) {
                            $moduleInfo .= $this->escape($key) . ' '. $this->escape(str_replace(',', '', $value)) . '<br />';
                        }
                    }
                    $moduleInfo .= '<br /><b>' . $this->getTrans('desc') . ':</b><br />' . $this->escape($content['description']);
                    ?>
                    <?=$this->getDialog('infoModal' . $module->getKey(), $this->getTrans('menuModules') . ' ' . $this->getTrans('info'), $moduleInfo) ?>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="loadingoverlay" hidden>
        <div class="d-flex justify-content-center">
          <div class="spinner-border" style="width: 6rem; height: 6rem;" role="status">
            <span class="visually-hidden"><?=$this->getTrans('processingPleaseWait') ?></span>
          </div>
        </div>
    </div>
<?php else: ?>
    <?=$this->getTrans('noNotInstalledModules') ?>
<?php endif; ?>

<script>
let delayedShow;

$(document).ready(function() {
    $(".showOverlay").on('click', function(){
        let loadingOverlay = $(".loadingoverlay");

        delayedShow = setTimeout(function(){
            loadingOverlay.removeAttr('hidden');
        }, 200);

        setTimeout(function(){
            loadingOverlay.attr('hidden', '');
        }, 30000);
    });

    clearTimeout(delayedShow);
    $(".loadingoverlay").attr('hidden', '');
});
</script>
