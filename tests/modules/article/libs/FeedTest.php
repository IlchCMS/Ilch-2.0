<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Modules\Article\Libs;

use Modules\Article\Models\Article as ArticleModel;
use PHPUnit\Framework\TestCase;

/**
 * Tests the feed building class.
 *
 * @package ilch_phpunit
 */
class FeedTest extends TestCase
{
    /**
     * @var Feed
     */
    private Feed $feed;

    public function setUp(): void
    {
        parent::setUp();
        $this->feed = new Feed();
    }

    /**
     * The context as passed by the controllers.
     *
     * @param array $overrides
     * @return array
     */
    private function context(array $overrides = []): array
    {
        return array_merge([
            'siteTitle' => 'TestSite',
            'siteDescription' => 'All articles from TestSite',
            'locale' => 'en',
            'channelUrl' => 'http://example.com/article/index/index',
            'feedUrl' => 'http://example.com/article/index/rss',
            'permaUrlPrefix' => 'http://example.com/index.php/',
            'articleUrlPrefix' => 'http://example.com/article/index/show/id/',
        ], $overrides);
    }

    /**
     * Creates an article with a sensible default state.
     *
     * @param array $overrides Field name without the "set" prefix => value.
     * @return ArticleModel
     */
    private function article(array $overrides = []): ArticleModel
    {
        $article = new ArticleModel();
        $article->setId(1)
            ->setCatId('1')
            ->setAuthorName('admin')
            ->setTitle('TestTitle')
            ->setTeaser('TestTeaser')
            ->setContent('<p>TestContent</p>')
            ->setPerma('testtitle.html')
            ->setDateCreated('2021-05-08 08:10:38');

        foreach ($overrides as $field => $value) {
            $article->{'set' . $field}($value);
        }

        return $article;
    }

    /**
     * Parses the given XML and fails if it is not well-formed.
     *
     * @param string $xml
     * @return \DOMDocument
     */
    private function parse(string $xml): \DOMDocument
    {
        $document = new \DOMDocument();
        $loaded = @$document->loadXML($xml);

        if (!$loaded) {
            $error = \libxml_get_last_error();
            $message = $error !== false ? ' ' . trim($error->message, " \f\n\r\t\v\x00") : '';

            self::fail('The feed XML is not well-formed:' . $message);
        }

        return $document;
    }

    /**
     * Creates a namespaced XPath object for Atom documents.
     *
     * @param \DOMDocument $document
     * @return \DOMXPath
     */
    private function atomXPath(\DOMDocument $document): \DOMXPath
    {
        $xpath = new \DOMXPath($document);
        $xpath->registerNamespace('a', 'http://www.w3.org/2005/Atom');

        return $xpath;
    }

    /**
     * Gets the text content of the first node matching the XPath expression.
     *
     * @param \DOMXPath $xpath
     * @param string $expression
     * @return string
     */
    private function text(\DOMXPath $xpath, string $expression): string
    {
        $node = $xpath->query($expression);

        self::assertGreaterThan(0, $node->count(), 'No node found for XPath expression ' . $expression);

        return $node->item(0)->textContent;
    }

    /**
     * Tests the channel element of an RSS feed.
     */
    public function testRssChannel()
    {
        $document = $this->parse($this->feed->rss([$this->article()], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertSame('rss', $document->documentElement->nodeName);
        self::assertSame('2.0', $document->documentElement->getAttribute('version'));
        self::assertSame('TestSite', $this->text($xpath, '//channel/title'));
        self::assertSame('All articles from TestSite', $this->text($xpath, '//channel/description'));
        self::assertSame('en', $this->text($xpath, '//channel/language'));
        self::assertSame('http://example.com/article/index/index', $this->text($xpath, '//channel/link'));
        self::assertSame('Sat, 8 May 2021 10:10:38 +0200', $this->text($xpath, '//channel/lastBuildDate'));
    }

    /**
     * Tests the channel language of an RSS feed for a multi letter locale.
     */
    public function testRssChannelLanguageFromLocale()
    {
        $document = $this->parse($this->feed->rss([], $this->context(['locale' => 'de-DE'])));
        $xpath = new \DOMXPath($document);

        self::assertSame('de', $this->text($xpath, '//channel/language'));
    }

    /**
     * Tests the item element of an RSS feed.
     */
    public function testRssItem()
    {
        $document = $this->parse($this->feed->rss([$this->article()], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertCount(1, $xpath->query('//item'));
        self::assertSame('TestTitle', $this->text($xpath, '//item/title'));
        self::assertSame('TestTeaser', $this->text($xpath, '//item/description'));
        self::assertSame('admin', $this->text($xpath, '//item/author'));
        self::assertSame('http://example.com/index.php/testtitle.html', $this->text($xpath, '//item/link'));
        self::assertSame('Sat, 8 May 2021 10:10:38 +0200', $this->text($xpath, '//item/pubDate'));
        self::assertSame('http://example.com/index.php/testtitle.html', $this->text($xpath, '//item/guid'));

        $guid = $xpath->query('//item/guid')[0];
        self::assertSame('false', $guid->getAttribute('isPerma'));
    }

    /**
     * Tests that the RSS item description uses the teaser if one is set,
     * even when the content contains a preview stop marker.
     */
    public function testRssItemDescriptionUsesTeaser()
    {
        $article = $this->article(['content' => 'Intro part[PREVIEWSTOP]Hidden part']);

        $document = $this->parse($this->feed->rss([$article], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertSame('TestTeaser', $this->text($xpath, '//item/description'));
    }

    /**
     * Tests that the RSS item description falls back to the content
     * truncated at the preview stop marker if no teaser is set.
     */
    public function testRssItemDescriptionFallsBackToPreview()
    {
        $article = $this->article(['teaser' => '', 'content' => 'Intro part[PREVIEWSTOP]Hidden part']);

        $document = $this->parse($this->feed->rss([$article], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertSame('Intro part', $this->text($xpath, '//item/description'));
    }

    /**
     * Tests that the RSS item description falls back to the full content
     * if no teaser is set and there is no preview stop marker.
     */
    public function testRssItemDescriptionFallsBackToFullContent()
    {
        $article = $this->article(['teaser' => '', 'content' => '<p>Full content</p>']);

        $document = $this->parse($this->feed->rss([$article], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertSame('<p>Full content</p>', $this->text($xpath, '//item/description'));
    }

    /**
     * Tests that nbsp entities in the content are replaced by plain spaces.
     */
    public function testRssItemDescriptionReplacesNbsp()
    {
        $article = $this->article(['teaser' => '', 'content' => 'Spaced&nbsp;content']);

        $document = $this->parse($this->feed->rss([$article], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertSame('Spaced content', $this->text($xpath, '//item/description'));
    }

    /**
     * Tests that the RSS item URL uses the permalink if available.
     */
    public function testRssItemUrlUsesPerma()
    {
        $article = $this->article(['perma' => 'my-perma.html']);

        $document = $this->parse($this->feed->rss([$article], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertSame('http://example.com/index.php/my-perma.html', $this->text($xpath, '//item/link'));
        self::assertSame('http://example.com/index.php/my-perma.html', $this->text($xpath, '//item/guid'));
    }

    /**
     * Tests that permalinks containing spaces or umlauts are URL encoded.
     */
    public function testRssItemUrlEncodesPerma()
    {
        $article = $this->article(['perma' => 'meine titel ä.html']);

        $document = $this->parse($this->feed->rss([$article], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertSame('http://example.com/index.php/meine%20titel%20%C3%A4.html', $this->text($xpath, '//item/link'));
    }

    /**
     * Tests that the RSS item URL falls back to the numeric id if no
     * permalink is available.
     */
    public function testRssItemUrlFallsBackToId()
    {
        $article = $this->article(['id' => 7, 'perma' => null]);

        $document = $this->parse($this->feed->rss([$article], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertSame('http://example.com/article/index/show/id/7', $this->text($xpath, '//item/link'));
        self::assertSame('http://example.com/article/index/show/id/7', $this->text($xpath, '//item/guid'));
    }

    /**
     * Tests that the RSS item author is omitted if the author name is empty.
     */
    public function testRssItemAuthorOmittedWhenEmpty()
    {
        $article = $this->article(['authorName' => null]);

        $document = $this->parse($this->feed->rss([$article], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertCount(0, $xpath->query('//item/author'));
    }

    /**
     * Tests that the RSS feed keeps the given article order and that the
     * newest date wins as lastBuildDate.
     */
    public function testRssMultipleItems()
    {
        $articles = [
            $this->article(['id' => 2, 'dateCreated' => '2021-05-09 08:10:38']),
            $this->article(['id' => 3, 'dateCreated' => '2021-05-10 08:10:38']),
        ];

        $document = $this->parse($this->feed->rss($articles, $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertCount(2, $xpath->query('//item'));
        self::assertSame('Mon, 10 May 2021 10:10:38 +0200', $this->text($xpath, '//channel/lastBuildDate'));
    }

    /**
     * Tests an empty RSS feed.
     */
    public function testRssEmptyFeed()
    {
        $document = $this->parse($this->feed->rss([], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertCount(0, $xpath->query('//item'));
        self::assertMatchesRegularExpression(
            '/^[A-Z][a-z]{2}, \d{1,2} [A-Z][a-z]{2} \d{4} \d{2}:\d{2}:\d{2} [+-]\d{4}$/',
            $this->text($xpath, '//channel/lastBuildDate')
        );
    }

    /**
     * Tests the feed element of an Atom feed.
     */
    public function testAtomFeed()
    {
        $context = $this->context(['feedUrl' => 'http://example.com/article/index/atom']);
        $document = $this->parse($this->feed->atom([$this->article()], $context));
        $xpath = $this->atomXPath($document);

        self::assertSame('feed', $document->documentElement->nodeName);
        self::assertSame('http://www.w3.org/2005/Atom', $document->documentElement->getAttribute('xmlns'));
        self::assertSame('TestSite', $this->text($xpath, '//a:feed/a:title'));
        self::assertSame('http://example.com/article/index/atom', $this->text($xpath, '//a:feed/a:id'));
        self::assertSame('2021-05-08T10:10:38+02:00', $this->text($xpath, '//a:feed/a:updated'));
        self::assertSame('All articles from TestSite', $this->text($xpath, '//a:feed/a:subtitle'));
        self::assertSame('html', $xpath->query('//a:feed/a:subtitle')[0]->getAttribute('type'));

        $links = $xpath->query('//a:feed/a:link');
        self::assertCount(2, $links);
        self::assertSame('self', $links[0]->getAttribute('rel'));
        self::assertSame('http://example.com/article/index/atom', $links[0]->getAttribute('href'));
        self::assertSame('alternate', $links[1]->getAttribute('rel'));
        self::assertSame('text/html', $links[1]->getAttribute('type'));
        self::assertSame('http://example.com/article/index/index', $links[1]->getAttribute('href'));
    }

    /**
     * Tests the entry element of an Atom feed.
     */
    public function testAtomEntry()
    {
        $document = $this->parse($this->feed->atom([$this->article()], $this->context()));
        $xpath = $this->atomXPath($document);

        self::assertCount(1, $xpath->query('//a:entry'));
        self::assertSame('TestTitle', $this->text($xpath, '//a:entry/a:title'));
        self::assertSame('http://example.com/index.php/testtitle.html', $this->text($xpath, '//a:entry/a:id'));
        self::assertSame('2021-05-08T10:10:38+02:00', $this->text($xpath, '//a:entry/a:published'));
        self::assertSame('2021-05-08T10:10:38+02:00', $this->text($xpath, '//a:entry/a:updated'));
        self::assertSame('TestTeaser', $this->text($xpath, '//a:entry/a:summary'));
        self::assertSame('html', $xpath->query('//a:entry/a:summary')[0]->getAttribute('type'));
    }

    /**
     * Tests that the Atom summary falls back to the content truncated at
     * the preview stop marker if no teaser is set.
     */
    public function testAtomSummaryFallsBackToPreview()
    {
        $article = $this->article(['teaser' => '', 'content' => 'Intro part[PREVIEWSTOP]Hidden part']);

        $document = $this->parse($this->feed->atom([$article], $this->context()));
        $xpath = $this->atomXPath($document);

        self::assertSame('Intro part', $this->text($xpath, '//a:entry/a:summary'));
    }

    /**
     * Tests that special characters in the description are escaped in the
     * Atom feed but readable again.
     */
    public function testAtomSummaryEscapesSpecialCharacters()
    {
        $article = $this->article(['teaser' => 'Special <tag> & "quotes"']);

        $document = $this->parse($this->feed->atom([$article], $this->context()));
        $xpath = $this->atomXPath($document);

        self::assertSame('Special <tag> & "quotes"', $this->text($xpath, '//a:entry/a:summary'));

        $summary = $xpath->query('//a:entry/a:summary')[0];
        self::assertInstanceOf(\DOMText::class, $summary->firstChild);
        self::assertSame('Special <tag> & "quotes"', $summary->firstChild->nodeValue);
    }

    /**
     * Tests that special characters in the description are readable in the
     * RSS feed (stored in a CDATA section).
     */
    public function testRssDescriptionKeepsSpecialCharacters()
    {
        $article = $this->article(['teaser' => 'Special <tag> & "quotes"']);

        $document = $this->parse($this->feed->rss([$article], $this->context()));
        $xpath = new \DOMXPath($document);

        self::assertSame('Special <tag> & "quotes"', $this->text($xpath, '//item/description'));

        $description = $xpath->query('//item/description')[0];
        self::assertInstanceOf(\DOMCDATASection::class, $description->firstChild);
    }

    /**
     * Tests an empty Atom feed.
     */
    public function testAtomEmptyFeed()
    {
        $document = $this->parse($this->feed->atom([], $this->context()));
        $xpath = $this->atomXPath($document);

        self::assertCount(0, $xpath->query('//a:entry'));
        self::assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}[+-]\d{2}:\d{2}$/',
            $this->text($xpath, '//a:feed/a:updated')
        );
    }
}
