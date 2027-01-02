<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Layout;

use Ilch\Accesses;
use Ilch\Request;
use Ilch\Router;
use Ilch\Translator;
use Modules\Admin\Mappers\LayoutAdvSettings;
use Modules\Admin\Mappers\Page as PageMapper;
use Modules\Admin\Models\Box;
use Modules\Admin\Models\LayoutAdvSettings as LayoutAdvSettingsModel;
use Modules\Admin\Mappers\Box as BoxMapper;

/**
 * Class Frontend
 * @package Ilch\Layout
 * @method \Ilch\Layout\Helper\Title\Model getTitle() get the title model
 * @method \Ilch\Layout\Helper\Header\Model header() get the header model
 * @method string getMenu(int $menuId, string $tpl = '', array $options = []) rendering of a menu
 * @method \Ilch\Layout\Helper\Menu\Model[] getMenus() get all menus
 * @method \Ilch\Layout\Helper\Hmenu\Model getHmenu() get the hmenu
 */
class Frontend extends Base
{
    private array $settings = [];
    private ?\Ilch\Config\Database $config = null;
    private bool $configLoaded = false;
    private ?Accesses $accessMapper = null;

    /**
     * Adds layout helper.
     *
     * @param Request $request
     * @param Translator $translator
     * @param Router $router
     * @param string|null $baseUrl
     * @todo adds helper dynamic from folder.
     */
    public function __construct(Request $request, Translator $translator, Router $router, ?string $baseUrl = null)
    {
        parent::__construct($request, $translator, $router, $baseUrl);
        $this->addHelper('getTitle', 'layout', new \Ilch\Layout\Helper\GetTitle());
        $this->addHelper('header', 'layout', new \Ilch\Layout\Helper\Header($this));
        $this->addHelper('getHmenu', 'layout', new \Ilch\Layout\Helper\GetHmenu($this));
        $this->addHelper('getMenu', 'layout', new \Ilch\Layout\Helper\GetMenu($this));
        $this->addHelper('getMenus', 'layout', new \Ilch\Layout\Helper\GetMenus($this));
    }

    /**
     * Returns the cached Accesses instance.
     * Creates it on first call and reuses it afterwards.
     *
     * @return Accesses
     */
    private function getAccessMapper(): Accesses
    {
        if ($this->accessMapper === null) {
            $this->accessMapper = new Accesses($this->getRequest());
        }

        return $this->accessMapper;
    }

    /**
     * Gets page favicon from config.
     *
     * @return string
     */
    public function getFavicon(): string
    {
        $favicon = $this->getConfigKey('favicon');

        if (empty($favicon)) {
            return 'static/img/favicon.ico';
        }

        return $favicon;
    }

    /**
     * Gets page favicon from config.
     *
     * @return string
     */
    public function getAppleIcon(): string
    {
        $appleIcon = $this->getConfigKey('apple_icon');

        if (empty($appleIcon)) {
            return 'static/img/appleicon.png';
        }

        return $appleIcon;
    }

    /**
     * Gets page keywords from meta settings.
     *
     * @return string
     */
    public function getKeywords(): string
    {
        $metaKeywords = $this->get('metaKeywords');

        if (!empty($metaKeywords)) {
            return $metaKeywords;
        }

        return $this->getConfigKey('keywords');
    }

    /**
     * Gets page description from config or meta settings.
     *
     * @return string
     */
    public function getDescription(): string
    {
        $metaDescription = $this->get('metaDescription');

        if (!empty($metaDescription)) {
            return $metaDescription;
        }

        return $this->getConfigKey('description');
    }

    /**
     * Get the meta tag as string
     *
     * @param string $key
     * @return string
     * @since 2.1.0
     */
    public function getMetaTagString(string $key): string
    {
        /** @var Helper\MetaTag\Model $metaTagModel */
        $metaTagModel = $this->get('metaTags')[$key];

        // If either name or http-equiv is specified, then the content attribute must also be specified. Otherwise, it must be omitted.
        if ($metaTagModel->getName()) {
            return sprintf('<meta name="%s" content="%s">', $this->escape($metaTagModel->getName()), $this->escape($metaTagModel->getContent()));
        }

        if ($metaTagModel->getHTTPEquiv()) {
            return sprintf('<meta http-equiv="%s" content="%s">', $this->escape($metaTagModel->getHTTPEquiv()), $this->escape($metaTagModel->getContent()));
        }

        return sprintf('<meta charset="%s">', $this->escape($metaTagModel->getCharset()));
    }

    /**
     * Get the link tag as string.
     *
     * @param string $key
     * @return string
     * @since 2.1.22
     */
    public function getLinkTagString(string $key): string
    {
        /** @var Helper\LinkTag\Model $linkTagModel */
        $linkTagModel = $this->get('linkTags')[$key];

        // If the rel attribute is absent, has no keywords, or if none of the keywords used are allowed according
        // to the definitions in this specification, then the element does not create any links.
        // The href attribute must be present and must contain a valid non-empty URL potentially surrounded by spaces.
        // If the href attribute is absent, then the element does not define a link.
        // If both the href and imagesrcset attributes are absent, then the element does not define a link.
        if (empty($linkTagModel->getRel()) && empty($linkTagModel->getHref())) {
            return '';
        }

        $linkTagString = '<link';

        if ($linkTagModel->getRel()) {
            $linkTagString .= sprintf(' rel="%s"', $this->escape($linkTagModel->getRel()));
        }

        if ($linkTagModel->getHref()) {
            $linkTagString .= sprintf(' href="%s"', $this->escape($linkTagModel->getHref()));
        }

        if ($linkTagModel->getCrossorigin()) {
            $linkTagString .= sprintf(' crossorigin="%s"', $this->escape($linkTagModel->getCrossorigin()));
        }

        if ($linkTagModel->getHreflang()) {
            $linkTagString .= sprintf(' hreflang="%s"', $this->escape($linkTagModel->getHreflang()));
        }

        if (((strpos($linkTagModel->getRel(), 'icon') !== false) || (strpos($linkTagModel->getRel(), 'apple-touch-icon') !== false)) && $linkTagModel->getSizes()) {
            // The attribute must only be specified on link elements that have a rel attribute that specifies the icon keyword or the apple-touch-icon keyword.
            $linkTagString .= sprintf(' sizes="%s"', $this->escape($linkTagModel->getSizes()));
        }

        if ($linkTagModel->getType()) {
            $linkTagString .= sprintf(' type="%s"', $this->escape($linkTagModel->getType()));
        }

        if ($linkTagModel->getMedia()) {
            $linkTagString .= sprintf(' media="%s"', $this->escape($linkTagModel->getMedia()));
        }

        if ($linkTagModel->getTitle()) {
            $linkTagString .= sprintf(' title="%s"', $this->escape($linkTagModel->getTitle()));
        }

        if (((strpos($linkTagModel->getRel(), 'stylesheet') !== false) || (strpos($linkTagModel->getRel(), 'preload') !== false) || (strpos($linkTagModel->getRel(), 'modulepreload') !== false)) && $linkTagModel->getIntegrity()) {
            // The attribute must only be specified on link elements that have a rel attribute that contains the stylesheet, preload, or modulepreload keyword.
            $linkTagString .= sprintf(' integrity="%s"', $this->escape($linkTagModel->getIntegrity()));
        }

        if ($linkTagModel->getReferrerpolicy()) {
            $linkTagString .= sprintf(' referrerpolicy="%s"', $this->escape($linkTagModel->getReferrerpolicy()));
        }

        if ((strpos($linkTagModel->getRel(), 'preload') !== false) && (strcasecmp($linkTagModel->getAs(), 'image') === 0)) {
            // The imagesrcset and imagesizes attributes must only be specified on link elements that have both a rel attribute that specifies the preload keyword, as well as an as attribute in the "image" state.
            if ($linkTagModel->getImagesrcset()) {
                $linkTagString .= sprintf(' imagesrcset="%s"', $this->escape($linkTagModel->getImagesrcset()));
            }

            if ($linkTagModel->getImagesizes()) {
                $linkTagString .= sprintf(' imagesizes="%s"', $this->escape($linkTagModel->getImagesizes()));
            }
        }

        if (((strpos($linkTagModel->getRel(), 'preload') !== false) || (strpos($linkTagModel->getRel(), 'modulepreload') !== false)) && $linkTagModel->getAs()) {
            // The attribute must be specified on link elements that have a rel attribute that contains the preload keyword.
            // It may be specified on link elements that have a rel attribute that contains the modulepreload keyword; in such cases it must have a value which is a script-like destination.
            // For other link elements, it must not be specified.
            $linkTagString .= sprintf(' as="%s"', $this->escape($linkTagModel->getAs()));
        }

        if ((strpos($linkTagModel->getRel(), 'stylesheet') !== false) && $linkTagModel->getBlocking()) {
            // It is used by link type stylesheet, and it must only be specified on link elements that have a rel attribute containing that keyword.
            $linkTagString .= sprintf(' blocking="%s"', $this->escape($linkTagModel->getBlocking()));
        }

        if ((strpos($linkTagModel->getRel(), 'mask-icon') !== false) && $linkTagModel->getColor()) {
            // The attribute must only be specified on link elements that have a rel attribute that contains the mask-icon keyword.
            $linkTagString .= sprintf(' color="%s"', $this->escape($linkTagModel->getColor()));
        }

        if ($linkTagModel->isDisabled()) {
            $linkTagString .= ' disabled';
        }

        if ($linkTagModel->getFetchpriority()) {
            $linkTagString .= sprintf(' fetchpriority="%s"', $this->escape($linkTagModel->getFetchpriority()));
        }

        return $linkTagString . '>';
    }

    /**
     * Get the script tag as string.
     *
     * @param string $key
     * @return string
     * @since 2.1.50
     */
    public function getScriptTagString(string $key): string
    {
        /** @var Helper\ScriptTag\Model $scriptTagModel */
        $scriptTagModel = $this->get('scriptTags')[$key];
        $scriptTagString = '<script';

        // When used to include data blocks, the data must be embedded inline, the format of the data must be given using the type attribute,
        // and the contents of the script element must conform to the requirements defined for the format used.
        if ($scriptTagModel->getType()) {
            $scriptTagString .= sprintf(' type="%s"', $this->escape($scriptTagModel->getType()));
        }

        // For import map script elements, the src, async, nomodule, defer, crossorigin, integrity, and referrerpolicy attributes must not be specified.
        // A document must not have more than one import map script element.
        // For data blocks: The src, async, nomodule, defer, crossorigin, integrity, referrerpolicy, and fetchpriority attributes must not be specified.
        if (strcasecmp($scriptTagModel->getType(), 'importmap') !== 0 && !$scriptTagModel->isDataBlock()) {
            if ($scriptTagModel->getSrc()) {
                $scriptTagString .= sprintf(' src="%s"', $this->escape($scriptTagModel->getSrc()));
            }

            if ($scriptTagModel->getCrossorigin()) {
                $scriptTagString .= sprintf(' crossorigin="%s"', $this->escape($scriptTagModel->getCrossorigin()));
            }

            if ($scriptTagModel->getIntegrity() && $scriptTagModel->getSrc()) {
                // The integrity attribute must not be specified when the src attribute is not specified.
                $scriptTagString .= sprintf(' integrity="%s"', $this->escape($scriptTagModel->getIntegrity()));
            }

            if ($scriptTagModel->getReferrerpolicy()) {
                $scriptTagString .= sprintf(' referrerpolicy="%s"', $this->escape($scriptTagModel->getReferrerpolicy()));
            }

            if ($scriptTagModel->isAsync() && $scriptTagModel->getSrc() || ($scriptTagModel->isAsync() && strcasecmp($scriptTagModel->getType(), 'module') === 0)) {
                // Classic scripts may specify defer or async, but must not specify either unless the src attribute is present.
                // Module scripts are not affected by the defer attribute, but are affected by the async attribute (regardless of the state of the src attribute).
                $scriptTagString .= ' async';
            }

            if ($scriptTagModel->isDefer() && $scriptTagModel->getSrc() && strcasecmp($scriptTagModel->getType(), 'module') !== 0) {
                // Classic scripts may specify defer or async, but must not specify either unless the src attribute is present.
                // Module scripts may specify the async attribute, but must not specify the defer attribute.
                $scriptTagString .= ' defer';
            }

            if ($scriptTagModel->isNomodule() && strcasecmp($scriptTagModel->getType(), 'module') !== 0) {
                // The nomodule attribute must not be specified on module scripts (and will be ignored if it is).
                $scriptTagString .= ' nomodule';
            }
        }

        if ($scriptTagModel->getBlocking()) {
            // As of implementing this there is just one valid value ("render"), but implement this with more
            // valid values in the future in mind.
            $scriptTagString .= sprintf(' blocking="%s"', $this->escape($scriptTagModel->getBlocking()));
        }

        if ($scriptTagModel->getFetchpriority() && !$scriptTagModel->isDataBlock()) {
            $scriptTagString .= sprintf(' fetchpriority="%s"', $this->escape($scriptTagModel->getFetchpriority()));
        }

        $scriptTagString .= '>';

        if (!$scriptTagModel->getSrc() || strcasecmp($scriptTagModel->getType(), 'importmap') === 0 || $scriptTagModel->isDataBlock()) {
            // This can be inline code, import map JSON representation format, data block, ...
            // Normally if a source is specified there can't be inline "text", but allow this for import maps and data blocks
            // if the type points to an import map or a data block.
            $scriptTagString .= sprintf('%s', $scriptTagModel->getInline());
        }

        $scriptTagString .= '</script>';
        return $scriptTagString;
    }

    /**
     * Get key from config.
     *
     * @param string $key
     * @return string
     */
    public function getConfigKey(string $key): string
    {
        // Load config from registry only on first call
        if (!$this->configLoaded) {
            $this->config = \Ilch\Registry::get('config');
            $this->configLoaded = true;
        }

        if ($this->config !== null && $key !== '') {
            return $this->config->get($key) ?? '';
        }

        return '';
    }

    /**
     * Gets the box with the given key.
     *
     * @param string $moduleKey
     * @param string $boxKey
     * @param null|string $customView
     * @return string
     */
    public function getBox(string $moduleKey, string $boxKey = '', ?string $customView = null): string
    {
        if (empty($boxKey)) {
            $boxKey = $moduleKey;
        }

        if (
            $this->getAccessMapper()->hasAccess('Module', $moduleKey)
            || ($moduleKey == 'user' && $boxKey == 'login')
            || ($moduleKey == 'admin' && in_array($boxKey, ['layoutswitch', 'langswitch']))
        ) {
            $class = '\\Modules\\' . ucfirst($moduleKey) . '\\Boxes\\' . ucfirst($boxKey);

            if (!class_exists($class)) {
                return '';
            }

            $view = new \Ilch\View($this->getRequest(), $this->getTranslator(), $this->getRouter());
            $this->getTranslator()->load(APPLICATION_PATH . '/modules/' . $moduleKey . '/translations');
            $boxObj = new $class($this, $view, $this->getRequest(), $this->getRouter(), $this->getTranslator());
            $boxObj->render();

            if ($customView !== null) {
                $viewPath = APPLICATION_PATH . '/' . dirname($this->getFile()) . '/views/modules/' . $moduleKey . '/boxes/views/' . $customView . '.php';
            } elseif (file_exists(APPLICATION_PATH . '/' . dirname($this->getFile()) . '/views/modules/' . $moduleKey . '/boxes/views/' . $boxKey . '.php')) {
                $viewPath = APPLICATION_PATH . '/' . dirname($this->getFile()) . '/views/modules/' . $moduleKey . '/boxes/views/' . $boxKey . '.php';
            } else {
                $viewPath = APPLICATION_PATH . '/modules/' . $moduleKey . '/boxes/views/' . $boxKey . '.php';
            }

            $view->setLayoutKey($this->getLayoutKey());
            $view->setBoxUrl('application/modules/' . $moduleKey);

            return $view->loadScript($viewPath);
        }
        return '';
    }

    /**
     * Gets the self box with the given id.
     *
     * @param int $id
     * @param string|null $tpl
     * @return string|Box|null
     * @since 2.1.42
     */
    public function getSelfBoxById(int $id, ?string $tpl = null)
    {
        if ($this->getAccessMapper()->hasAccess('Module', $id, $this->getAccessMapper()::TYPE_BOX)) {
            /** @var \Ilch\Config\Database $config */
            $config = \Ilch\Registry::get('config');
            $locale = '';

            if ((bool)$config->get('multilingual_acp') && $this->getTranslator()->getLocale() != $config->get('content_language')) {
                $locale = $this->getTranslator()->getLocale();
            }
            $boxMapper = new BoxMapper();
            $model = $boxMapper->getSelfBoxByIdLocale($id, $locale);
            if ($model) {
                if ($tpl) {
                    return str_replace(['%s', '%c'], [$this->escape($model->getTitle()), $model->getContent()], $tpl);
                } else {
                    return $model;
                }
            }
        }
        return $tpl ? '' : null;
    }

    /**
     * Gets the self Page with the given id.
     *
     * @param int $id
     * @param string|null $tpl
     * @return \Modules\Admin\Models\Page|string|null
     * @since 2.1.51
     */
    public function getSelfPageById(int $id, ?string $tpl = null)
    {
        if ($this->getAccessMapper()->hasAccess('Module', $id, $this->getAccessMapper()::TYPE_PAGE)) {
            /** @var \Ilch\Config\Database $config */
            $config = \Ilch\Registry::get('config');
            $locale = '';

            if ((bool)$config->get('multilingual_acp') && $this->getTranslator()->getLocale() != $config->get('content_language')) {
                $locale = $this->getTranslator()->getLocale();
            }

            $pageMapper = new PageMapper();
            $page = $pageMapper->getPageByIdLocale($id, $locale);

            if ($page === null) {
                return $tpl ? '' : null;
            }

            if ($tpl) {
                return str_replace(['%s', '%c'], [$this->escape($page->getTitle()), $page->getContent()], $tpl);
            } else {
                return $page;
            }
        }
        return $tpl ? '' : null;
    }

    /**
     * Gets the self Page with the given id.
     *
     * @param string $moduleName
     * @param string|null $tpl
     * @param string $controllerName
     * @param string $actionName
     * @return string|null
     * @since 2.1.51
     */
    public function getModuleContent(string $moduleName, ?string $tpl = null, string $controllerName = 'index', string $actionName = 'index'): ?string
    {
        $findSub = strpos($controllerName, '_');
        $dir = '';

        if ($findSub !== false) {
            $controllerParts = explode('_', $controllerName);
            $controllerName = $controllerParts[1];
            $dir = ucfirst($controllerParts[0]) . '\\';
        }

        if ($this->getAccessMapper()->hasAccess('Module', $moduleName) && $this->getRequest()->getModuleName() != $moduleName) {
            $controller = '\\Modules\\' . ucfirst($moduleName) . '\\Controllers\\' . $dir . ucfirst($controllerName);

            $request = new Request(false);
            $request->setModuleName($moduleName)->setControllerName($controllerName)->setActionName($actionName);
            $router = new Router($request);
            $view = new \Ilch\View($request, $this->getTranslator(), $router);
            $frontend = new Frontend($request, $view->getTranslator(), $router);

            // Check if module exists.
            if (is_dir(APPLICATION_PATH . '/modules/' . $moduleName) && class_exists($controller)) {
                $controller = new $controller($frontend, $view, $request, $router, $frontend->getTranslator());
                $action = $actionName . 'Action';
                if (method_exists($controller, 'init')) {
                    $controller->init();
                }

                if (method_exists($controller, $action)) {
                    $controller->$action();
                }
                $this->getTranslator()->load(APPLICATION_PATH . '/modules/' . $moduleName . '/translations');

                $viewPath = APPLICATION_PATH . '/' . dirname($controller->getLayout()->getFile()) . '/views/modules/' . $moduleName . '/' . $dir . $controllerName . '/' . $actionName . '.php';

                if (!file_exists($viewPath)) {
                    $viewPath = APPLICATION_PATH . '/modules/' . $moduleName . '/views/' . $dir . $controllerName . '/' . $actionName . '.php';
                }

                $viewOutput = $view->loadScript($viewPath);

                if ($tpl) {
                    return str_replace('%c', $viewOutput, $tpl);
                } else {
                    return $viewOutput;
                }
            }
        }
        return $tpl ? '' : null;
    }

    /**
     * Gets the header.
     *
     * @return string
     */
    public function getHeader(): string
    {
        $locale = $this->getTranslator()->getLocale();
        $shortLang = substr($locale, 0, 2);
        $isEnglish = strncmp($locale, 'en', 2) === 0;
        $user = $this->getUser();
        $isAdmin = $user && $user->isAdmin();

        $html = '<meta charset="utf-8">
            <title>' . $this->escape($this->getTitle()) . '</title>
            <link rel="icon" href="' . $this->getBaseUrl($this->escape($this->getFavicon())) . '" type="image/x-icon">
            <meta name="keywords" content="' . $this->escape($this->getKeywords()) . '" />
            <meta name="description" content="' . $this->escape($this->getDescription()) . '" />';

        if (is_array($this->get('metaTags'))) {
            foreach ($this->get('metaTags') as $key => $metaTag) {
                $html .= '
                ' . $this->getMetaTagString($key);
            }
        }

        if (is_array($this->get('linkTags'))) {
            foreach ($this->get('linkTags') as $key => $linkTag) {
                $html .= '
                ' . $this->getLinkTagString($key);
            }
        }

        $html .= '
            <script type="importmap">
                {
                    "imports": {
                      "ckeditor5": "' . $this->getStaticUrl('js/ckeditor5/ckeditor5.js') . '",
                      "ckeditor5/": "' . $this->getStaticUrl('js/ckeditor5/') . '",
                      "Ilchps": "' . $this->getStaticUrl('js/ckeditor5/ckeditor5-ilchps/dist/browser/index.es.js') . '",
                      "Ilchmedia": "' . $this->getStaticUrl('js/ckeditor5/ckeditor5-ilchmedia/dist/browser/index.es.js') . '"
                    }
                }
            </script>
            <link href="' . $this->getStaticUrl('js/ckeditor5/ckeditor5.css') . '" rel="stylesheet" type="text/css">
            <link href="' . $this->getStaticUrl('js/ckeditor5/styles.css') . '" rel="stylesheet" type="text/css">
            <link rel="apple-touch-icon" href="' . $this->getBaseUrl($this->escape($this->getAppleIcon())) . '">
            <link href="' . $this->getVendorUrl('fortawesome/font-awesome/css/all.min.css') . '" rel="stylesheet">
            <link href="' . $this->getVendorUrl('fortawesome/font-awesome/css/v4-shims.min.css') . '" rel="stylesheet">
            <link href="' . $this->getStaticUrl('css/ilch.css') . '" rel="stylesheet">
            <link href="' . $this->getVendorUrl('npm-asset/jquery-ui/dist/themes/ui-lightness/jquery-ui.min.css') . '" rel="stylesheet">
            <link href="' . $this->getStaticUrl('js/highlight/default.min.css') . '" rel="stylesheet">
            <link href="' . $this->getVendorUrl('twbs/bootstrap/dist/css/bootstrap.min.css') . '" rel="stylesheet">
            <script src="' . $this->getVendorUrl('npm-asset/jquery/dist/jquery.min.js') . '"></script>
            <script src="' . $this->getVendorUrl('npm-asset/jquery-ui/dist/jquery-ui.min.js') . '"></script>
            <script>const baseUrl = ' . json_encode(BASE_URL, JSON_HEX_TAG | JSON_HEX_APOS) . ';</script>
            <script>window.IlchCkeditorLocale = "' . $shortLang . '";</script>
            <script type="module" src="' . $this->getStaticUrl('js/editor-setup.js') . '"></script>
            <script src="' . $this->getStaticUrl('js/jquery.mjs.nestedSortable.js') . '"></script>
            <script src="' . $this->getStaticUrl('../application/modules/admin/static/js/functions.js') . '"></script>
            <script src="' . $this->getStaticUrl('js/highlight/highlight.min.js') . '"></script>';

        $html .= '
            <script>
                hljs.highlightAll();
                var iframeUrlUserGallery = "' . $this->getUrl('user/iframe/indexckeditor/type/imageckeditor/') . '";
                $(function () {
                    const tooltipTriggerList = document.querySelectorAll(\'[data-bs-toggle="tooltip"]\')
                    const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))
                });
            </script>';

        if ($isAdmin) {
            $html .= '
                <script>
                    var iframeUrlImageCkeditor = "' . $this->getUrl('admin/media/iframe/indexckeditor/type/imageckeditor/') . '";
                    var iframeUrlVideoCkeditor = "' . $this->getUrl('admin/media/iframe/indexckeditor/type/videockeditor/') . '";
                    var iframeUrlFileCkeditor = "' . $this->getUrl('admin/media/iframe/indexckeditor/type/fileckeditor/') . '";
                    var iframeMediaUploadCkeditor = "' . $this->getUrl('admin/media/iframe/uploadckeditor/') . '";
                </script>';
        }

        if (!$isEnglish) {
            $html .= '<script src="' . $this->getStaticUrl('js/ckeditor5/translations/' . $shortLang . '.umd.js') . '" charset="UTF-8"></script>';
        }

        if (is_array($this->get('scriptTags'))) {
            foreach ($this->get('scriptTags') as $key => $scriptTag) {
                $html .= '
                ' . $this->getScriptTagString($key);
            }
        }

        $html .= $this->header();

        if (\Ilch\DebugBar::isInitialized()) {
            $html .= \Ilch\DebugBar::getInstance()->getJavascriptRenderer()->renderHead();
        }

        if ($this->getConfigKey('cookie_consent') != 0) {
            $html .= $this->buildCookieConsentHtml($shortLang);
        }

        return $html;
    }

    /**
     * Builds the HTML for the cookie consent banner.
     *
     * @param string $shortLang Two-letter language code (e.g. 'de', 'fr')
     * @return string
     */
    private function buildCookieConsentHtml(string $shortLang): string
    {
        $btnBgColor = $this->escape($this->getConfigKey('cookie_consent_btn_bg_color'));
        $btnTextColor = $this->escape($this->getConfigKey('cookie_consent_btn_text_color'));
        $popupBgColor = $this->escape($this->getConfigKey('cookie_consent_popup_bg_color'));
        $popupTextColor = $this->escape($this->getConfigKey('cookie_consent_popup_text_color'));
        $consentPos = $this->escape($this->getConfigKey('cookie_consent_pos'));
        $iconPos = $this->escape($this->getConfigKey('cookie_icon_pos'));
        $consentType = $this->getConfigKey('cookieConsentType');
        $privacyUrl = $this->getUrl(['module' => 'privacy', 'controller' => 'index', 'action' => 'index']);

        $html = '
        <script src="' . $this->getStaticUrl('js/tarteaucitron/build/tarteaucitron.min.js') . '"></script>
        <style>
            #tarteaucitronPersonalize,
            #tarteaucitronSaveButton {
                background-color: ' . $btnBgColor . ' !important;
                color: ' . $btnTextColor . ' !important;
            }

            #tarteaucitronMainLineOffset,
            #tarteaucitronInfo,
            #tarteaucitronSave {
                background-color: ' . $popupBgColor . ' !important;
                color: ' . $popupTextColor . ' !important;
            }
        </style>
        <script>
            var tarteaucitronForceLanguage = "' . $shortLang . '";
            tarteaucitronCustomText = {
                "close": "' . $this->getTrans('dismissBTNText') . '",
                "denyAll": "' . $this->getTrans('denyBTNText') . '",
                "allowAll": "' . $this->getTrans('allowBTNText') . '",
                "disclaimer": "' . $this->getTrans('policyInfoText') . '",
                "privacyUrl": "' . $this->getTrans('policyLinkText') . '",
            };
            tarteaucitron.init({
                privacyUrl: "' . $privacyUrl . '",
                hashtag: "#tarteaucitron",
                cookieName: "tarteaucitron",
                orientation: "' . $consentPos . '",
                cookieslist: true,
                removeCredit: true,
                iconPosition: "' . $iconPos . '",';

        // Set highPrivacy and AcceptAllCta based on the consent type
        if ($consentType === 'opt-in') {
            $html .= '
                highPrivacy: true,
                AcceptAllCta: true,';
        } elseif ($consentType === 'opt-out') {
            $html .= '
                highPrivacy: false,
                AcceptAllCta: false,';
        }

        $html .= '
            })
        </script>';

        $servicesConfig = $this->getConfigKey('cookie_consent_services');
        if ($servicesConfig) {
            $services = explode(',', $servicesConfig);
            $html .= '<script>';
            foreach ($services as $service) {
                $html .= '(tarteaucitron.job = tarteaucitron.job || []).push("' . $this->escape($service) . '");';
            }
            $html .= '</script>';
        }

        return $html;
    }

    /**
     * Gets the custom css.
     *
     * @return string
     */
    public function getCustomCSS(): string
    {
        $css = $this->getConfigKey('custom_css');

        if ($css === '') {
            return '';
        }

        // Remove any closing style tag regardless of casing or whitespace
        $css = preg_replace('/<\/\s*style\s*>/i', '', $css);

        return '<style>' . $css . '</style>';
    }

    /**
     * Gets the footer.
     *
     * @return string
     */
    public function getFooter(): string
    {
        $html = '<script src="' . $this->getStaticUrl('js/ilch.js') . '"></script>';

        if (\Ilch\DebugBar::isInitialized()) {
            $html .= \Ilch\DebugBar::getInstance()->getJavascriptRenderer()->render();
        }

        return $html;
    }

    /**
     * Loads a layout file.
     *
     * @param string $file
     * @param array $data
     * @return void
     */
    public function load(string $file, array $data = [])
    {
        $request = $this->getRequest();
        $layout = new Frontend(
            $request,
            $this->getTranslator(),
            $this->getRouter()
        );
        $layout->setArray($data);
        $layout->setFile($this->getFile(), $this->getLayoutKey());
        $this->loadSettings();

        $layout->loadScript(APPLICATION_PATH . '/' . dirname($this->getFile()) . '/' . $file);
    }

    /**
     * Load settings made by an administrator if they exist or load default ones from layout.
     *
     * @since 2.1.32
     */
    public function loadSettings()
    {
        $advSettingsMapper = new LayoutAdvSettings();

        $settings = $advSettingsMapper->getSettings($this->getLayoutKey());
        if (empty($settings)) {
            // load default values
            $layoutPath = APPLICATION_PATH . '/layouts/' . $this->getLayoutKey();
            if (is_dir($layoutPath)) {
                $configClass = '\\Layouts\\' . ucfirst(basename($layoutPath)) . '\\Config\\Config';
                $config = new $configClass($this->getTranslator());
                if (!empty($config->config['settings'])) {
                    foreach ($config->config['settings'] as $key => $value) {
                        if ($value['type'] !== 'separator') {
                            $this->settings[$key] = $value['default'];
                        }
                    }
                }
            }
        } else {
            $this->settings = $settings;
        }
    }

    /**
     * Get value of setting specified by key.
     *
     * @param string $key name of setting
     * @return string
     * @since 2.1.32
     */
    public function getLayoutSetting(string $key): string
    {
        if (empty($this->settings[$key])) {
            $layoutPath = APPLICATION_PATH . '/layouts/' . $this->getLayoutKey();

            if (!is_dir($layoutPath)) {
                throw new \InvalidArgumentException('Layout directory not found for key "' . $this->getLayoutKey() . '".');
            }

            $configClass = '\\Layouts\\' . ucfirst(basename($layoutPath)) . '\\Config\\Config';
            $config = new $configClass($this->getTranslator());

            if (empty($config->config['settings'][$key])) {
                throw new \InvalidArgumentException('A setting with the key "' . $key . '" doesn\'t exist for this layout.');
            }

            if ($config->config['settings'][$key]['type'] === 'separator') {
                throw new \InvalidArgumentException('"' . $key . '" is a separator and not a setting with a value.');
            }

            $this->settings[$key] = $config->config['settings'][$key]['default'];
        }

        if ($this->settings[$key] instanceof LayoutAdvSettingsModel) {
            return $this->settings[$key]->getValue();
        }

        return $this->settings[$key];
    }
}
