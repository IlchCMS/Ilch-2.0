<?php

/** @var \Ilch\Layout\Admin $this */

/** @var \Ilch\Config\Database $config */
$config = \Ilch\Registry::get('config');

/** @var \Ilch\Accesses $accesses */
$accesses = $this->get('accesses');
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <title><?=$config->get('page_title') ?> - Ilch - <?=$this->getTrans('admincenter') ?></title>

    <!-- META -->
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
    <meta name="description" content="Ilch - <?=$this->getTrans('admincenter') ?>">

    <!-- FAVICON -->
    <link rel="shortcut icon" type="image/x-icon" href="<?=$this->getStaticUrl('img/favicon.ico') ?>">

    <!-- STYLES -->
    <link href="<?=$this->getStaticUrl('js/ckeditor5/ckeditor5.css') ?>" rel="stylesheet" type="text/css">
    <link href="<?=$this->getStaticUrl('js/ckeditor5/styles.css') ?>" rel="stylesheet" type="text/css">
    <link href="<?=$this->getVendorUrl('twbs/bootstrap/dist/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?=$this->getVendorUrl('fortawesome/font-awesome/css/all.min.css') ?>" rel="stylesheet">
    <link href="<?=$this->getVendorUrl('fortawesome/font-awesome/css/v4-shims.min.css') ?>" rel="stylesheet">
    <link href="<?=$this->getStaticUrl('css/ilch.css') ?>" rel="stylesheet">
    <link href="<?=$this->getStaticUrl('../application/modules/admin/static/css/main.css') ?>" rel="stylesheet">
    <link href="<?=$this->getVendorUrl('npm-asset/jquery-ui/dist/themes/ui-lightness/jquery-ui.min.css') ?>" rel="stylesheet">
    <link href="<?=$this->getStaticUrl('css/bootstrap-choices.css') ?>" rel="stylesheet">
    <link href="<?=$this->getStaticUrl('js/choices/build/choices.min.css') ?>" rel="stylesheet">
    <link href="<?=$this->getStaticUrl('../application/modules/admin/static/css/admin.css') ?>" rel="stylesheet">
    <link href="<?=$this->getStaticUrl('js/highlight/default.min.css') ?>" rel="stylesheet" type="text/css">

    <script>
        const baseUrl = <?=json_encode(BASE_URL, JSON_HEX_TAG | JSON_HEX_APOS) ?>;
        // Set a bunch of variables to later display translated messages. Used in ../application/modules/admin/static/js/functions.js
        var enableSelectedEntries = <?=json_encode($this->getTrans('enableSelectedEntries')) ?>;
        var deleteSelectedEntries = <?=json_encode($this->getTrans('deleteSelectedEntries')) ?>;
        var deleteEntry = <?=json_encode($this->getTrans('deleteEntry')) ?>;
    </script>

    <!-- SCRIPTS -->
    <script type="importmap">
        {
            "imports": {
                "ckeditor5": "<?=$this->getStaticUrl('js/ckeditor5/ckeditor5.js') ?>",
                "ckeditor5/": "<?=$this->getStaticUrl('js/ckeditor5/') ?>",
                "Ilchps": "<?=$this->getStaticUrl('js/ckeditor5/ckeditor5-ilchps/dist/browser/index.es.js') ?>",
                "Ilchmedia": "<?=$this->getStaticUrl('js/ckeditor5/ckeditor5-ilchmedia/dist/browser/index.es.js') ?>"
            }
        }
    </script>
    <script src="<?=$this->getVendorUrl('npm-asset/jquery/dist/jquery.min.js') ?>"></script>
    <script src="<?=$this->getVendorUrl('npm-asset/jquery-ui/dist/jquery-ui.min.js') ?>"></script>
    <script src="<?=$this->getStaticUrl('js/jquery.mjs.nestedSortable.js') ?>"></script>
    <script src="<?=$this->getVendorUrl('twbs/bootstrap/dist/js/bootstrap.bundle.min.js') ?>"></script>
    <script src="<?=$this->getStaticUrl('../application/modules/admin/static/js/functions.js') ?>"></script>
    <script src="<?=$this->getStaticUrl('js/choices/build/choices.min.js') ?>"></script>
    <script src="<?=$this->getStaticUrl('js/choices.Tokenfield.js') ?>"></script>
    <script src="<?=$this->getStaticUrl('js/validate/jquery.validate.min.js') ?>"></script>
    <script src="<?=$this->getStaticUrl('js/validate/additional-methods.min.js') ?>"></script>
    <script src="<?=$this->getStaticUrl('js/validate/ilch-validate.js') ?>"></script>
    <script>window.IlchCkeditorLocale = "<?=substr($this->getTranslator()->getLocale(), 0, 2) ?>";</script>
    <script type="module" src="<?=$this->getStaticUrl('js/editor-setup.js') ?>"></script>
    <?php if (strncmp($this->getTranslator()->getLocale(), 'en', 2) !== 0) : ?>
    <script src="<?=$this->getStaticUrl('js/ckeditor5/translations/' . substr($this->getTranslator()->getLocale(), 0, 2) . '.umd.js') ?>"></script>
    <?php endif; ?>
    <script src="<?=$this->getStaticUrl('js/highlight/highlight.min.js') ?>"></script>
    <script src="<?=$this->getStaticUrl('js/jquery.key.js') ?>"></script>
    <script>hljs.highlightAll();</script>
    <script>
        $.key('alt+a', function() { window.location.href ='<?=$this->getUrl(['module' => 'article', 'controller' => 'index', 'action' => 'index']) ?>'; });
        $.key('alt+u', function() { window.location.href ='<?=$this->getUrl(['module' => 'user', 'controller' => 'index', 'action' => 'index']) ?>'; });
        $.key('alt+s', function() { window.location.href ='<?=$this->getUrl(['module' => 'admin', 'controller' => 'settings', 'action' => 'index']) ?>'; });
        $.key('alt+h', function() { window.location.href ='<?=$this->getUrl(['module' => 'admin', 'controller' => 'infos', 'action' => 'index']) ?>'; });
        $.key('alt+k', function() { window.location.href ='<?=$this->getUrl(['module' => 'admin', 'controller' => 'infos', 'action' => 'shortcuts']) ?>'; });
        $.key('alt+i', function() { window.open('https://ilch.de/', '_blank'); });

        $(function () {
            const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
            const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))
        });

        let choicesOptions = {
            removeItemButton: true,
            shouldSort: false,
            loadingText: '<?=$this->getTranslator()->trans('choicesLoadingText') ?>',
            noResultsText: '<?=$this->getTranslator()->trans('choicesNoResultsText') ?>',
            noChoicesText: '<?=$this->getTranslator()->trans('choicesNoChoicesText') ?>',
            itemSelectText: '<?=$this->getTranslator()->trans('choicesItemSelectText') ?>',
            uniqueItemText: '<?=$this->getTranslator()->trans('choicesUniqueItemText') ?>',
            customAddItemText: '<?=$this->getTranslator()->trans('choicesCustomAddItemText') ?>',
            addItemText: (value) => {
                return '<?=$this->getTranslator()->trans('choicesAddItemText') ?>'.replace(/\${value}/g, value);
            },
            removeItemIconText: '<?=$this->getTranslator()->trans('choicesRemoveItemIconText') ?>',
            removeItemLabelText: (value) => {
                return '<?=$this->getTranslator()->trans('choicesRemoveItemLabelText') ?>'.replace(/\${value}/g, value);
            },
            maxItemCount: (maxItemCount) => {
                return '<?=$this->getTranslator()->trans('choicesMaxItemText') ?>'.replace(/\${maxItemCount}/g, maxItemCount);
            },
        };
    </script>
    <?php
    if (\Ilch\DebugBar::isInitialized()) {
        echo \Ilch\DebugBar::getInstance()->getJavascriptRenderer()->renderHead();
    }
    ?>
</head>
<body id="body" class="">
<script>
    /*
     * Custom validate messages.
     */
    jQuery.extend(jQuery.validator.messages, {
        required: <?=json_encode($this->getTrans('validateRequired')) ?>,
        email: <?=json_encode($this->getTrans('validateEmail')) ?>
    });
</script>

<!-- HEADER -->
<header id="header">
    <!-- TOP NAVBAR -->
    <nav class="navbar navbar-expand-lg topnavbar navbar-light bg-light">
        <!-- TOP NAVBAR LEFT -->
        <div class="navbar-header leftbar">
            <?php if ($this->hasSidebar()) : ?>
                <div id="hide-menu" class="btn-header float-start">
                    <a id="toggleLeftMenu" title="<?=$this->getTrans('toggleMenu') ?>" data-bs-toggle="collapse" data-bs-target="#left-panel">
                        <i class="fa-solid fa-outdent"></i>
                    </a>
                </div>
            <?php endif; ?>
            <img title="Version <?=$config->get('version') ?>" class="float-start logo hidden-sm" src="<?=$this->getStaticUrl('img/ilch_logo_2.png') ?>"  alt="Version <?=$config->get('version') ?>"/>
            <div class="d-sm-block d-md-block d-lg-none">
                <a class="float-start <?=($this->getRequest()->getModuleName() === 'admin' && $this->getRequest()->getControllerName() === 'index') ? 'active' : ''?> home" href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'index', 'action' => 'index']) ?>">
                    <i class="fa-solid fa-house"></i>
                </a>
                <button type="button" class="float-end navbar-toggler" data-bs-toggle="collapse" data-bs-target="#rightbar">
                    <i class="fa-solid fa-table-cells"></i>
                </button>
            </div>
        </div>
        <!-- TOP NAVBAR LEFT END -->
        <!-- TOP NAVBAR RIGHT -->
        <nav id="rightbar" class="rightbar navbar-collapse collapse">
            <ul class="nav navbar-nav me-auto">
                <li class="d-none d-lg-block<?=($this->getRequest()->getModuleName() === 'admin' && $this->getRequest()->getControllerName() === 'index') ? ' active' : '' ?>">
                    <a href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'index', 'action' => 'index']) ?>">
                        <i class="fa-solid fa-house"></i>
                    </a>
                </li>
                <?php if ($this->getUser()->isAdmin()) : ?>
                    <li <?=($this->getRequest()->getModuleName() === 'admin' && $this->getRequest()->getControllerName() === 'menu') ? 'class="active"' : '' ?>>
                        <a href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'menu', 'action' => 'index']) ?>">
                            <i class="fa-solid fa-list-ol hidden-sm hidden-md"></i> <?=$this->getTrans('navigation') ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php
                /** @var \Modules\User\Models\User $user */
                $user = \Ilch\Registry::get('user');
                $modulesHtml = $systemModuleHtml = $layoutModuleHtml = '';

                /** @var \Modules\Admin\Models\Module $module */
                foreach ($this->get('modules') as $module) {
                    if ($user->hasAccess('module_' . $module->getKey()) || ($module->getKey() == 'article' && ($accesses && $accesses->hasAccess('Admin', null, $accesses::TYPE_ARTICLE)))) {
                        $content = $module->getContentForLocale($this->getTranslator()->getLocale());
                        if (strncmp($module->getIconSmall(), 'fa-', 3) === 0) {
                            $smallIcon = '<i class="fa ' . $module->getIconSmall() . '"></i>';
                        } else {
                            $smallIcon = '<img src="' . $this->getStaticUrl('../application/modules/' . $module->getKey() . '/config/' . $module->getIconSmall()) . '" />';
                        }

                        if ($accesses && ($accesses->hasAccess('Admin_' . $module->getKey(), $module->getKey()))) {
                            if ($module->getSystemModule()) {
                                $systemModuleHtml .= '<a class="list-group-item" href="' . $this->getUrl(['module' => $module->getKey(), 'controller' => 'index', 'action' => 'index']) . '">
                                        ' . $smallIcon . $content['name'] . '
                                        </a>';
                            } elseif ($module->getLayoutModule()) {
                                $layoutModuleHtml .= '<a class="list-group-item" href="' . $this->getUrl(['module' => $module->getKey(), 'controller' => 'index', 'action' => 'index']) . '">
                                        ' . $smallIcon . $content['name'] . '
                                        </a>';
                            } else {
                                $modulesHtml .= '<a class="list-group-item" href="' . $this->getUrl(['module' => $module->getKey(), 'controller' => 'index', 'action' => 'index']) . '">
                                        ' . $smallIcon . $content['name'] . '
                                        </a>';
                            }
                        }
                    }
                }
                ?>
                <?php if (!empty($modulesHtml) || !empty($systemModuleHtml) || !empty($layoutModuleHtml)) : ?>
                    <li id="ilch_dropdown" class="dropdown<?=($this->getRequest()->getModuleName() !== 'admin') ? ' active' : '' ?>">
                        <a class="list-group-item nav-link dropdown-toggle" data-bs-toggle="dropdown" data-bs-target="#navbar" href="#">
                            <i class="fa-solid fa-puzzle-piece hidden-sm hidden-md"></i> <?=$this->getTrans('modules') ?>
                        </a>
                        <ul class="dropdown-menu full" id="navbar">
                            <?php if ($this->getUser()->isAdmin()) : ?>
                                <a href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'modules', 'action' => 'index']) ?>">
                                    <i class="fa-solid fa-list-ol"></i> <?=$this->getTrans('overview') ?>
                                </a>
                                <li><hr class="dropdown-divider"></li>
                            <?php endif; ?>
                            <li class="list-group-item ilch--flex-wrap">
                                <div class="list-group list-group-horizontal">
                                    <?=$systemModuleHtml ?>
                                </div>
                            </li>
                            <?php if (!empty($modulesHtml) && !empty($systemModuleHtml)) : ?>
                            <li><hr class="dropdown-divider"></li>
                            <li class="list-group-item ilch--flex-wrap">
                                <div class="list-group list-group-horizontal">
                                    <?=$modulesHtml ?>
                                </div>
                            </li>
                            <?php endif; ?>
                            <?php if (!empty($layoutModuleHtml)) : ?>
                            <li class="list-group-item ilch--flex-wrap">
                                <li><hr class="dropdown-divider"></li>
                                <div class="list-group list-group-horizontal">
                                    <?=$layoutModuleHtml ?>
                                </div>
                            </li>
                            <?php endif; ?>
                        </ul>
                    </li>
                <?php endif; ?>
                <?php if ($accesses && $accesses->hasAccess('Admin', null, $accesses::TYPE_PAGE)) : ?>
                    <li <?=($this->getRequest()->getModuleName() === 'admin' && $this->getRequest()->getControllerName() === 'page') ? 'class="active"' : '' ?>>
                        <a href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'page', 'action' => 'index']) ?>">
                            <i class="fa-regular fa-file-lines hidden-sm hidden-md"></i> <?=$this->getTrans('menuSites') ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($accesses && $accesses->hasAccess('Admin', null, $accesses::TYPE_BOX)) : ?>
                    <li <?=($this->getRequest()->getModuleName() === 'admin' && $this->getRequest()->getControllerName() === 'boxes') ? 'class="active"' : '' ?>>
                        <a href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'boxes', 'action' => 'index']) ?>">
                            <i class="fa-solid fa-inbox hidden-sm hidden-md"></i> <?=$this->getTrans('menuBoxes') ?>
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($user->isAdmin()) : ?>
                    <li <?=($this->getRequest()->getModuleName() === 'admin' && $this->getRequest()->getControllerName() === 'layouts') ? 'class="active"' : '' ?>>
                        <a href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'layouts', 'action' => 'index']) ?>">
                            <i class="fa-regular fa-image hidden-sm hidden-md"></i> <?=$this->getTrans('menuLayouts') ?>
                        </a>
                    </li>
                <?php endif; ?>
            </ul>
            <ul class="nav navbar-nav navbar-right d-flex">
                <?php if ($this->getUser()->isAdmin()) : ?>
                    <li class="<?=($this->getRequest()->getModuleName() === 'admin' && ($this->getRequest()->getControllerName() === 'settings' || $this->getRequest()->getControllerName() === 'backup' || $this->getRequest()->getControllerName() === 'emails')) ? 'active' : '' ?>">
                        <a href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'settings', 'action' => 'index']) ?>">
                            <i class="fa-solid fa-gears"></i> <span class="d-lg-none"><?=$this->getTrans('menuSettings') ?></span>
                        </a>
                    </li>
                <?php endif; ?>
                <li>
                    <a title="<?=$this->getTrans('openFrontend') ?>" target="_blank" href="<?=$this->getUrl() ?>">
                        <i class="fa-solid fa-share"></i> <span class="d-lg-none"><?=$this->getTrans('menuFrontend') ?></span>
                    </a>
                </li>
                <li class="dropdown<?=($this->getRequest()->getModuleName() === 'admin' &&  $this->getRequest()->getControllerName() === 'infos') ? ' active' : '' ?>">
                    <a class="dropdown-toggle" data-bs-toggle="dropdown" data-bs-target="#menu" target="_blank" href="<?=$this->getUrl() ?>">
                        <i class="fa-solid fa-circle-question"></i> <span class="d-lg-none"><?=$this->getTrans('menuInfos') ?></span> <b class="caret"></b>
                    </a>
                    <ul id="menu" class="dropdown-menu admin-info">
                        <li>
                            <a href="https://www.ilch.de" target="_blank" rel="noopener">
                                <i class="fa-solid fa-house"></i>
                                <?=$this->getTrans('officialSite') ?>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a href="https://www.ilch.de/forum.html" target="_blank" rel="noopener">
                                <i class="fa-regular fa-comments"></i>
                                <?=$this->getTrans('officialSupportForum') ?>
                            </a>
                        </li>
                        <li>
                            <a href="https://github.com/IlchCMS/Ilch-2.0/wiki" target="_blank" rel="noopener">
                                <i class="fa-solid fa-book"></i>
                                <?=$this->getTrans('documentationFAQ') ?>
                            </a>
                        </li>
                        <?php if ($this->getUser()->isAdmin()) : ?>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <a href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'infos', 'action' => 'index']) ?>">
                                    <i class="fa-solid fa-circle-info"></i>
                                    <?=$this->getTrans('menuInfos') ?>
                                </a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </li>
                <?php if (!empty($this->getUser()->getFirstName())) : ?>
                    <?php $name = $this->getUser()->getFirstName() . ' ' . $this->getUser()->getLastName(); ?>
                <?php else : ?>
                    <?php $name = $this->getUser()->getName(); ?>
                <?php endif; ?>
                <li class="dropdown dropdown-user">
                    <a class="dropdown-toggle" data-bs-toggle="dropdown" data-bs-target="#dropdown-user" target="_blank" href="<?=$this->getUrl() ?>">
                        <i class="fa-solid fa-user hidden-sm hidden-md"></i> <?=$this->escape($name) ?>
                        <b class="caret"></b>
                    </a>
                    <ul id="dropdown-user" class="dropdown-menu">
                        <li class="logout">
                            <a href="<?=$this->getUrl(['module' => 'admin', 'controller' => 'login', 'action' => 'logout']) ?>">
                                <i class="fa-solid fa-power-off"></i> <?=$this->getTrans('logout') ?>
                            </a>
                        </li>
                    </ul>
                </li>
                <!-- Search Block -->
                <li>
                    <i id="search-header" class="fa-solid fa-magnifying-glass search-btn"><span class="search-text d-lg-none"><?=$this->getTrans('search') ?></span></i>
                    <div id="search-div" class="search-close">
                        <form method="post" action="<?=$this->getUrl(['module' => 'admin', 'controller' => 'nav', 'action' => 'index']) ?>">
                            <div class="input-group">
                                <?=$this->getTokenField() ?>
                                <input type="text" name="search" class="form-control" placeholder="<?=$this->getTrans('search') ?>">
                                <button type="submit" class="btn btn-secondary"><?=$this->getTrans('go') ?></button>
                            </div>
                        </form>
                    </div>
                </li>
                <!-- Search Block End -->
            </ul>
        </nav>
        <!-- TOP NAVBAR RIGHT END -->
    </nav>
    <!-- TOP NAVBAR END -->
</header>
<!-- HEADER END -->
<?php $contentFullClass = 'content_full'; ?>
<?php if ($this->hasSidebar()) : ?>
    <?php $contentFullClass = ''; ?>
    <!-- LEFT PANEL -->
    <aside id="left-panel" class="navbar-collapse collapse">
        <nav>
            <ul>
                <?php
                foreach ($this->getMenus() as $vals => $items) {
                    echo '<li class="heading">
                                <i class="fa-solid fa-puzzle-piece"></i> ' . $this->getTrans($vals) . '
                            </li>';
                    foreach ($items as $key => $value) {
                        $class = '';
                        if ($value['active']) {
                            $class = ' class="active"';
                        }
                        echo '<li' . $class . '>';
                        echo '<a href'
                            . '="' . $value['url'] . '"><i class="' . $value['icon'] . '"></i> ' . $this->getTrans($value['name']) . '</a>';
                        echo '<ul>';
                        foreach ($value as $keys => $values) {
                            if (is_array($values)) {
                                $class = '';
                                if ($values['active']) {
                                    $class = ' class="active"';
                                }
                                echo '<li' . $class . '>';
                                echo '<a href="' . $values['url'] . '"><i class="' . $values['icon'] . '"></i> &nbsp;' . $this->getTrans($values['name']) . '</a>';
                                echo '</li>';
                            }
                        }
                        echo '</li>';
                        echo '</ul>';
                    }
                }
                ?>
            </ul>
        </nav>
        <div class="watermark"></div>
    </aside>
    <!-- LEFT PANEL END -->
<?php endif; ?>
<!-- MAIN -->
<div id="main" role="main" class="<?=(!empty($config->get('admin_layout_hmenu'))) ? 'ribbon-fixed' : '' ?><?= ' ' . $contentFullClass ?>">
    <div id="ribbon"><?=$this->getAdminHmenu() ?></div>
    <!-- CONTENT -->
    <div id="content">
        <?=$this->getContent() ?>
    </div>
    <!-- CONTENT END -->
</div>
<!-- MAIN END -->

<script>
    var iframeUrlImageCkeditor = "<?=$this->getUrl('admin/media/iframe/indexckeditor/type/imageckeditor/') ?>";
    var iframeUrlVideoCkeditor = "<?=$this->getUrl('admin/media/iframe/indexckeditor/type/videockeditor/') ?>";
    var iframeUrlFileCkeditor = "<?=$this->getUrl('admin/media/iframe/indexckeditor/type/fileckeditor/') ?>";
    var iframeMediaUploadCkeditor = "<?=$this->getUrl('admin/media/iframe/uploadckeditor/') ?>";
    var iframeUrlUserGallery = "<?=$this->getUrl('user/iframe/indexckeditor/type/imageckeditor/') ?>";
</script>
<script src="<?=$this->getStaticUrl('js/ilch.js') ?>"></script>
<?=(\Ilch\DebugBar::isInitialized()) ? \Ilch\DebugBar::getInstance()->getJavascriptRenderer()->render() : ''?>
</body>
</html>
