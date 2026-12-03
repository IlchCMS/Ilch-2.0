<?php

/** @var \Ilch\View $this */

/** @var \Modules\Admin\Models\Module[] $modules */
$modules = $this->get('modules');
$modulesOnUpdateServer = $this->get('modulesOnUpdateServer');
$versionsOfModules = $this->get('versionsOfModules');
$coreVersion = $this->get('coreVersion');
$dependencies = $this->get('dependencies');
$configurations = $this->get('configurations');
$moduleUpdateCheck = $this->get('moduleUpdateCheck');
$found = false;
$cacheFilename = ROOT_PATH . '/cache/' . md5($this->get('updateserver')) . '.cache';
$cacheFileDate = null;
if (file_exists($cacheFilename)) {
    $cacheFileDate = new \Ilch\Date(date('Y-m-d H:i:s.', filemtime($cacheFilename)));
}

// Determine whether at least one enabled update exists to show the "Update all" button.
$updateAllAvailable = false;

foreach ($modules as $module) {
    if ($module->getSystemModule() || !$this->getUser()->hasAccess('module_' . $module->getKey())) {
        continue;
    }

    $key = $module->getKey();
    $moduleUpdates = [];

    if (!empty($configurations[$key]['version']) && version_compare($module->getVersion(), $configurations[$key]['version'], '<')) {
        $moduleUpdates['local'] = json_decode(json_encode($configurations[$key]));
    }

    foreach ($modulesOnUpdateServer as $moduleOnUpdateServer) {
        if ($moduleOnUpdateServer->key === $key && version_compare($versionsOfModules[$moduleOnUpdateServer->key]['version'], $moduleOnUpdateServer->version, '<')) {
            $moduleUpdates['updateserver'] = $moduleOnUpdateServer;
            break;
        }
    }

    foreach ($moduleUpdates as $moduleUpdateInformation) {
        if (!$moduleUpdateCheck->isUpdateDisabled($moduleUpdateInformation, $coreVersion, $dependencies, $versionsOfModules)) {
            $updateAllAvailable = true;
            break;
        }
    }

    if ($updateAllAvailable) {
        break;
    }
}
?>

<link href="<?=$this->getModuleUrl('static/css/extsearch.css') ?>" rel="stylesheet">

<h1><?=$this->getTrans('updatesAvailable') ?></h1>
<p>
    <a href="<?=$this->getUrl(['action' => 'refreshurl', 'from' => 'updates']) ?>" class="btn btn-primary"><?=$this->getTrans('searchForUpdates') ?></a>
    <span class="small"><?=(!empty($cacheFileDate)) ? $this->getTrans('lastUpdateOn') . ' ' . $this->getTrans($cacheFileDate->format('l', true)) . $cacheFileDate->format(', d. ', true) . $this->getTrans($cacheFileDate->format('F', true)) . $cacheFileDate->format(' Y H:i', true) : $this->getTrans('lastUpdateOn') . ': ' . $this->getTrans('lastUpdateUnknown') ?></span>
</p>
<?php if ($updateAllAvailable): ?>
    <p>
        <form method="POST" action="<?=$this->getUrl(['action' => 'updateAll', 'from' => 'updates']) ?>">
            <?=$this->getTokenField() ?>
            <button type="submit" class="btn btn-primary showOverlay" title="<?=$this->getTrans('updateAll') ?>"><?=$this->getTrans('updateAll') ?></button>
        </form>
    </p>
<?php endif; ?>
<div class="checkbox">
  <label><input class="me-2" type="checkbox" name="setgotokey" onclick="gotokeyAll();" <?=$this->get('gotokey') ? 'checked' : '' ?>/><?=$this->getTrans('gotokey') ?></label>
</div>
<div id="modules" class="table-responsive">
    <table class="table withEmptyCells table-hover table-striped">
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
            <?php foreach ($modules as $module):
                $content = $module->getContentForLocale($this->getTranslator()->getLocale());
                $moduleUpdate = [];

                if (!empty($configurations[$module->getKey()]['version']) && version_compare($module->getVersion(), $configurations[$module->getKey()]['version'], '<')) {
                    $moduleUpdate['local'] = json_decode(json_encode($configurations[$module->getKey()]));
                }

                foreach ($modulesOnUpdateServer as $moduleOnUpdateServer) {
                    if ($moduleOnUpdateServer->key === $module->getKey()) {
                        $moduleUpdate['updateserver'] = $moduleOnUpdateServer;
                        break;
                    }
                }

                // Only show the module if a newer local config version or a newer updateserver version exists.
                $hasUpdate = !empty($moduleUpdate['local'])
                    || (!empty($moduleUpdate['updateserver'])
                        && version_compare($versionsOfModules[$moduleUpdate['updateserver']->key]['version'], $moduleUpdate['updateserver']->version, '<'));

                if (!$module->getSystemModule() && $this->getUser()->hasAccess('module_' . $module->getKey()) && $hasUpdate):
                    $found = true; ?>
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
                            <a href="<?=$this->getUrl(['module' => $module->getKey(), 'controller' => 'index', 'action' => 'index']) ?>" class="btn btn-outline-secondary" title="<?=$this->getTrans('administrate') ?>">
                                <i class="fa-solid fa-pencil text-success"></i>
                            </a>
                            <?php if (!empty($moduleUpdate['updateserver'])): ?>
                                <a href="<?=$this->getUrl(['action' => 'show', 'id' => $moduleUpdate['updateserver']->id]) ?>" title="<?=$this->getTrans('info') ?>">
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
                            <?php
                            foreach($moduleUpdate as $source => $moduleUpdateInformation) {
                                $icon = ($source === 'local') ? 'fa-solid fa-download': 'fa-solid fa-cloud-arrow-down';
                                if ($moduleUpdateCheck->isPhpExtensionMissing($moduleUpdateInformation)): ?>
                                    <button class="btn disabled"
                                            title="<?=$this->getTrans('phpExtensionError') ?>">
                                        <i class="<?=$icon ?>"></i>
                                    </button>
                                <?php elseif ($moduleUpdateCheck->isPhpVersionTooLow($moduleUpdateInformation)): ?>
                                    <button class="btn disabled"
                                            title="<?=$this->getTrans('phpVersionError') ?>">
                                        <i class="<?=$icon ?>"></i>
                                    </button>
                                <?php elseif ($moduleUpdateCheck->isCoreVersionTooLow($moduleUpdateInformation, $coreVersion)): ?>
                                    <button class="btn disabled"
                                            title="<?=$this->getTrans('ilchCoreError') ?>">
                                        <i class="<?=$icon ?>"></i>
                                    </button>
                                <?php elseif ($moduleUpdateCheck->isModuleTooOld($moduleUpdateInformation)): ?>
                                    <button class="btn disabled"
                                            title="<?=$this->getTrans('moduleTooOld') ?>">
                                        <i class="<?=$icon ?>"></i>
                                    </button>
                                <?php elseif (!empty($moduleUpdateCheck->getUnfulfilledOthersDependencies([$moduleUpdateInformation->key => $moduleUpdateInformation->version], $dependencies))): ?>
                                    <button class="btn disabled"
                                            data-bs-toggle="modal"
                                            data-bs-target="#dependencyInfoModal<?=$moduleUpdateInformation->key ?>"
                                            title="<?=$this->getTrans('dependencyError') ?>">
                                        <i class="<?=$icon ?>"></i>
                                    </button>
                                <?php elseif (!$moduleUpdateCheck->ownDependenciesMet($versionsOfModules, $moduleUpdateInformation)): ?>
                                    <button class="btn disabled"
                                            title="<?=$this->getTrans('dependencyError') ?>">
                                        <i class="<?=$icon ?>"></i>
                                    </button>
                                <?php elseif ($source === 'local' && !empty($moduleUpdateInformation)): ?>
                                    <form method="POST" action="<?=$this->getUrl(['action' => 'localUpdate', 'key' => $moduleUpdateInformation->key, 'from' => 'updates']) ?>">
                                        <?=$this->getTokenField() ?>
                                        <input type="hidden" name="gotokey" value="<?=$this->get('gotokey') ? '1' : '0' ?>" />
                                        <button type="submit"
                                                class="btn btn-outline-secondary showOverlay"
                                                title="<?=$this->getTrans('localModuleUpdate') ?>">
                                            <i class="<?=$icon ?>"></i>
                                        </button>
                                    </form>
                                <?php elseif ($source === 'updateserver' && version_compare($versionsOfModules[$moduleUpdateInformation->key]['version'], $moduleUpdateInformation->version, '<')): ?>
                                    <form method="POST" action="<?=$this->getUrl(['action' => 'update', 'key' => $moduleUpdateInformation->key, 'version' => $moduleUpdateInformation->version, 'from' => 'updates']) ?>">
                                        <?=$this->getTokenField() ?>
                                        <input type="hidden" name="gotokey" value="<?=$this->get('gotokey') ? '1' : '0' ?>" />
                                        <button type="submit"
                                                class="btn btn-outline-secondary showOverlay"
                                                title="<?=$this->getTrans('moduleUpdate') ?>">
                                            <i class="<?=$icon ?>"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            <?php } ?>
                            <?php if (!empty($moduleUpdateCheck->getUnfulfilledOthersDependencies([$module->getKey() => $module->getVersion()], $dependencies))): ?>
                                <button class="btn disabled"
                                        data-bs-toggle="modal"
                                        data-bs-target="#dependencyInfoModal<?=$module->getKey() ?>"
                                        title="<?=$this->getTrans('dependencyError') ?>">
                                    <i class="fa-regular fa-trash-can text-warning"></i>
                                </button>
                            <?php else: ?>
                                <a href="<?=$this->getUrl(['action' => 'uninstall', 'key' => $module->getKey()], null, true) ?>" class="btn btn-outline-secondary" title="<?=$this->getTrans('uninstall') ?>">
                                    <i class="fa-regular fa-trash-can text-warning"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?='<i class="fa-solid fa-folder"></i> ' . $this->getTrans('moduleInstalled') . ': ' . $this->escape($module->getVersion()) ?><br>
                            <?=(!empty($moduleUpdate['local']) && version_compare($moduleUpdate['local']->version, $module->getVersion(), '>')) ? '<i class="fa-solid fa-download"></i> ' . $this->getTrans('moduleAvailable') . ': ' . $this->escape($moduleUpdate['local']->version) . '<br>' : '' ?>
                            <?=(!empty($moduleUpdate['updateserver']) && version_compare($moduleUpdate['updateserver']->version, $module->getVersion(), '>')) ? '<i class="fa-solid fa-cloud-arrow-down"></i> ' . $this->getTrans('moduleAvailable') . ': ' . $this->escape($moduleUpdate['updateserver']->version) : '' ?>
                        </td>
                        <td>
                            <?=$this->escape($content['description']) ?>
                            <?=(!empty($moduleUpdate['updateserver']) && $moduleUpdate['updateserver']->official) ? '<span class="ilch-official">ilch</span>' : '' ?>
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
                                   <b>' . $this->getTrans('author') . ':</b> ' . $author . '<br />
                                   <b>' . $this->getTrans('ilchCoreVersion') . ':</b> ' . (isset($configurations[$module->getKey()]['ilchCore']) ? $this->escape($configurations[$module->getKey()]['ilchCore']) : '') . '<br />
                                   <b>' . $this->getTrans('phpVersion') . ':</b> ' . (isset($configurations[$module->getKey()]['phpVersion']) ? $this->escape($configurations[$module->getKey()]['phpVersion']) : '') . '<br />
                                   <b>' . $this->getTrans('dependencies') . ':</b><br />';
                    $dependenciesForInfo = (!empty($configurations[$module->getKey()]['depends']) ? $configurations[$module->getKey()]['depends'] : []);
                    foreach ($dependenciesForInfo as $key => $value) {
                        $moduleInfo .= $this->escape($key) . ' '. $this->escape(str_replace(',', '', $value)) . '<br />';
                    }

                    $moduleInfo .= '<br /><b>' . $this->getTrans('desc') . ':</b><br />' . $this->escape($content['description']);

                    $dependencyInfo = '<p>' . $this->getTrans('dependencyInfo') . '</p>';
                    foreach ($moduleUpdateCheck->getUnfulfilledOthersDependencies([$module->getKey() => $module->getVersion()], $dependencies) as $key => $value) {
                        $dependencyInfo .= '<b>' . $this->escape($key) . ':</b> ' . $this->escape(key($value)) . $this->escape($value[key($value)]) . '<br />';
                    }

                    echo $this->getDialog('dependencyInfoModal' . $module->getKey(), $this->getTrans('dependencies') . ' ' . $this->getTrans('info'), $dependencyInfo);
                    ?>
                    <?=$this->getDialog('infoModal' . $module->getKey(), $this->getTrans('menuModules') . ' ' . $this->getTrans('info'), $moduleInfo) ?>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$found) : ?>
                <tr>
                    <td colspan="3"><?=$this->getTrans('noUpdatesAvailable') ?></td>
                </tr>
            <?php endif; ?>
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

<script>
let delayedShow;

function gotokeyAll() {
   $("[name='gotokey']").each(function() {
        if ($("[name='setgotokey']").prop('checked')) {
            $(this).prop('value',"1");
        } else {
            $(this).prop('value',"0");
        }
   });
}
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
