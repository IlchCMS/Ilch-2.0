<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Layout\Helper;

use Ilch\Layout\Frontend;
use Ilch\Registry;
use Ilch\Request;
use Ilch\Router;
use Ilch\Translator;
use PHPUnit\Ilch\DatabaseTestCase;
use PHPUnit\Ilch\PhpunitDataset;
use Modules\User\Config\Config as UserConfig;
use Modules\Admin\Config\Config as AdminConfig;
use Modules\Article\Config\Config as ArticleConfig;

class GetMenuTest extends DatabaseTestCase
{
    protected static int $fillDbOnSetUp = self::PROVISION_ON_SETUP_BEFORE_CLASS;

    protected $phpunitDataset;

    public function setUp(): void
    {
        parent::setUp();
        $this->phpunitDataset = new PhpunitDataset($this->db);
        $this->phpunitDataset->loadFromFile(__DIR__ . '/../../_files/mysql_menu.yml');
    }

    /**
     * @dataProvider dpForTestGetMenu
     *
     * @param array $options
     * @param string $expected
     * @param string $currentUrlModule
     */
    public function testGetMenu(array $options, string $expected, string $currentUrlModule = 'article')
    {
        $request = new Request();
        $request->setModuleName($currentUrlModule);
        $request->setControllerName('index');
        $request->setActionName('index');
        $layout = new Frontend($request, new Translator(), new Router($request), '');
        $layout->initializeHtmlPurifier();

        $out = new GetMenu($layout);

        self::assertSame($expected, $out->getMenu(1, '<h2>%s</h2>%c', $options));
    }

    public static function dpForTestGetMenu(): array
    {
        $menuTitle = '<h2>Menue</h2>';
        $testBox = '<h2>Testbox</h2><p>Inhalt der Testbox</p>';

        return [
            'default options' => [
                'options' => GetMenu::DEFAULT_OPTIONS,
                'expected' => $menuTitle . '<ul class="list-unstyled ilch_menu_ul">'
                    . '<li><a href="/index.php/article/index/index">Artikel</a></li>'
                    . '<li><a href="/index.php/user/index/index">Benutzer</a>'
                    . '<ul class="list-unstyled ilch_menu_ul">'
                        . '<li><a href="/index.php/jobs/index/index">Jobs</a></li>'
                        . '<li><a href="/index.php/birthday/index/index">Geburtstag</a></li>'
                    . '</ul></li><li><a href="/index.php/testseite">Seite</a></li></ul>' . $testBox
            ],
            'different classes for everything, with li-class-active' => [
                'options' => [
                    'menus' => [
                        'ul-class-root' => 'root-ul',
                        'ul-class-child' => 'child-ul',
                        'li-class-root' => 'root-li',
                        'li-class-child' => 'child-li',
                        'li-class-active' => 'active',
                        'a-class' => 'ilch_menu_a',
                        'span-class' => 'ilch_menu_span',
                        'allow-nesting' => true,
                    ],
                    'boxes' => [
                        'render' => true,
                    ],
                ],
                'expected' => $menuTitle . '<ul class="root-ul">'
                    . '<li class="root-li active"><a class="ilch_menu_a" href="/index.php/article/index/index"><span class="ilch_menu_span">Artikel</span></a></li>'
                    . '<li class="root-li"><a class="ilch_menu_a" href="/index.php/user/index/index"><span class="ilch_menu_span">Benutzer</span></a>'
                    . '<ul class="child-ul">'
                        . '<li class="child-li"><a class="ilch_menu_a" href="/index.php/jobs/index/index"><span class="ilch_menu_span">Jobs</span></a></li>'
                        . '<li class="child-li"><a class="ilch_menu_a" href="/index.php/birthday/index/index"><span class="ilch_menu_span">Geburtstag</span></a></li>'
                    . '</ul></li><li class="root-li"><a class="ilch_menu_a" href="/index.php/testseite"><span class="ilch_menu_span">Seite</span></a></li></ul>' . $testBox
            ],
            'test li-class-root-nesting option' => [
                'options' => [
                    'menus' => [
                        'li-class-root-nesting' => 'li-has-children',
                    ],

                ],
                'expected' => $menuTitle . '<ul class="list-unstyled ilch_menu_ul">'
                    . '<li><a href="/index.php/article/index/index">Artikel</a></li>'
                    . '<li class="li-has-children"><a href="/index.php/user/index/index">Benutzer</a>'
                    . '<ul class="list-unstyled ilch_menu_ul">'
                    . '<li><a href="/index.php/jobs/index/index">Jobs</a></li>'
                    . '<li><a href="/index.php/birthday/index/index">Geburtstag</a></li>'
                    . '</ul></li><li><a href="/index.php/testseite">Seite</a></li></ul>' . $testBox
            ],
            'nesting disabled' => [
                'options' => [
                    'menus' => [
                        'ul-class-root' => 'root-ul',
                        'ul-class-child' => 'child-ul',
                        'li-class-root' => 'root-li',
                        'li-class-root-nesting' => 'li-has-children',
                        'li-class-child' => 'child-li',
                        'a-class' => 'ilch_menu_a',
                        'span-class' => 'ilch_menu_span',
                        'allow-nesting' => false,
                    ],
                    'boxes' => [
                        'render' => true,
                    ],
                ],
                'expected' => $menuTitle . '<ul class="root-ul">'
                    . '<li class="root-li"><a class="ilch_menu_a" href="/index.php/article/index/index"><span class="ilch_menu_span">Artikel</span></a></li>'
                    . '<li class="root-li"><a class="ilch_menu_a" href="/index.php/user/index/index"><span class="ilch_menu_span">Benutzer</span></a></li>'
                    . '<li class="root-li"><a class="ilch_menu_a" href="/index.php/jobs/index/index"><span class="ilch_menu_span">Jobs</span></a></li>'
                    . '<li class="root-li"><a class="ilch_menu_a" href="/index.php/birthday/index/index"><span class="ilch_menu_span">Geburtstag</span></a></li>'
                    . '<li class="root-li"><a class="ilch_menu_a" href="/index.php/testseite"><span class="ilch_menu_span">Seite</span></a></li></ul>' . $testBox
            ],
            'boxes disabled with nested active' => [
                'options' => [
                    'menus' => [
                        'ul-class-root' => 'root-ul',
                        'ul-class-child' => 'child-ul',
                        'li-class-root' => 'root-li',
                        'li-class-child' => 'child-li',
                        'li-class-active' => 'active',
                        'a-class' => 'ilch_menu_a',
                        'span-class' => 'ilch_menu_span',
                        'allow-nesting' => true,
                    ],
                    'boxes' => [
                        'render' => false,
                    ],
                ],
                'expected' => $menuTitle . '<ul class="root-ul">'
                    . '<li class="root-li"><a class="ilch_menu_a" href="/index.php/article/index/index"><span class="ilch_menu_span">Artikel</span></a></li>'
                    . '<li class="root-li"><a class="ilch_menu_a" href="/index.php/user/index/index"><span class="ilch_menu_span">Benutzer</span></a>'
                    . '<ul class="child-ul">'
                    . '<li class="child-li active"><a class="ilch_menu_a" href="/index.php/jobs/index/index"><span class="ilch_menu_span">Jobs</span></a></li>'
                    . '<li class="child-li"><a class="ilch_menu_a" href="/index.php/birthday/index/index"><span class="ilch_menu_span">Geburtstag</span></a></li>'
                    . '</ul></li><li class="root-li"><a class="ilch_menu_a" href="/index.php/testseite"><span class="ilch_menu_span">Seite</span></a></li></ul>',
                'currentUrlModule' => 'jobs'
            ],
        ];
    }

    /**
     * Tests that a menu item pointing to a box that has no content for the
     * requested locale and no unlocalized content is skipped instead of
     * causing a fatal error.
     */
    public function testGetMenuSkipsBoxWithoutContentForLocale()
    {
        $config = Registry::get('config');
        $originalMultilingualAcp = $config->get('multilingual_acp');
        $originalContentLanguage = $config->get('content_language');

        // Enable multilingual ACP mode with a requested locale that differs
        // from the content language, so the menu model resolves boxes for
        // the requested locale.
        $config->set('multilingual_acp', '1');
        $config->set('content_language', 'de_DE');

        // Create a box that only has German content and no unlocalized
        // content, plus a root menu item pointing to it.
        $boxId = $this->db->insert('boxes')
            ->values(['date_created' => '2024-01-01 10:00:00'])
            ->execute();
        $this->db->insert('boxes_content')
            ->values([
                'box_id' => $boxId,
                'content' => '<p>Inhalt der deutschen Box</p>',
                'title' => 'Deutsche Box',
                'locale' => 'de_DE',
            ])
            ->execute();
        $this->db->insert('menu_items')
            ->values([
                'menu_id' => 1,
                'sort' => 50,
                'parent_id' => 0,
                'page_id' => 0,
                'box_id' => $boxId,
                'type' => 4,
                'title' => 'Deutsche Box',
            ])
            ->execute();

        try {
            $request = new Request();
            $request->setModuleName('article');
            $request->setControllerName('index');
            $request->setActionName('index');
            $layout = new Frontend($request, new Translator('en_EN'), new Router($request), '');
            $layout->initializeHtmlPurifier();

            $out = new GetMenu($layout);
            $menu = $out->getMenu(1, '<h2>%s</h2>%c', GetMenu::DEFAULT_OPTIONS);

            // The item without content for the requested locale is skipped.
            self::assertStringNotContainsString('Deutsche Box', $menu);
            // The other menu items and boxes are rendered as usual.
            self::assertStringContainsString('Artikel', $menu);
            self::assertStringContainsString('Inhalt der Testbox', $menu);
        } finally {
            $config->set('multilingual_acp', $originalMultilingualAcp);
            $config->set('content_language', $originalContentLanguage);
        }
    }

    /**
     * Returns database schema sql statements to initialize database
     *
     * @return string
     */
    protected static function getSchemaSQLQueries(): string
    {
        $configUser = new UserConfig();
        $configAdmin = new AdminConfig();
        $configArticle = new ArticleConfig();

        return $configAdmin->getInstallSql() . $configUser->getInstallSql() . $configArticle->getInstallSql();
    }
}
