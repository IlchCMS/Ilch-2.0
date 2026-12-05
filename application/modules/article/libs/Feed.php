<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Article\Libs;

use Modules\Article\Models\Article as ArticleModel;

/**
 * Builds RSS 2.0 and Atom 1.0 feed XML for articles.
 *
 * @since 2.2.23
 */
class Feed
{
    /**
     * The marker that separates the teaser part from the rest of the content.
     */
    private const PREVIEW_STOP = '[PREVIEWSTOP]';

    /**
     * Generates the RSS 2.0 feed.
     *
     * @param ArticleModel[] $articles
     * @param array $context {
     *     @type string $siteTitle The title of the site, used as channel title.
     *     @type string $siteDescription The description of the channel.
     *     @type string $locale The locale of the site, e.g. 'en'.
     *     @type string $channelUrl The absolute URL of the article module start page.
     *     @type string $feedUrl The absolute URL of this feed.
     *     @type string $permaUrlPrefix The absolute URL prefix for articles with a
     *         permalink, e.g. 'http://example.com/index.php/'. The permalink is
     *         appended to it.
     *     @type string $articleUrlPrefix The absolute URL prefix of the article show
     *         page for articles without a permalink, e.g.
     *         'http://example.com/article/index/show/id/'. The article id is
     *         appended to it.
     * }
     * @return string
     */
    public function rss(array $articles, array $context): string
    {
        $xml = new \DOMDocument('1.0', 'utf-8');
        $xml->formatOutput = true;

        $rss = $xml->createElement('rss');
        $rss->setAttribute('version', '2.0');
        $xml->appendChild($rss);

        $channel = $xml->createElement('channel');
        $rss->appendChild($channel);

        $channel->appendChild($xml->createElement('title', $context['siteTitle']));
        $channel->appendChild($xml->createElement('description', $context['siteDescription']));
        $channel->appendChild($xml->createElement('language', $this->languageCode($context['locale'])));
        $channel->appendChild($xml->createElement('link', $context['channelUrl']));
        $channel->appendChild($xml->createElement('lastBuildDate', $this->formatRssDate($this->newestDate($articles))));

        foreach ($articles as $article) {
            $item = $xml->createElement('item');

            $item->appendChild($xml->createElement('title', (string) $article->getTitle()));

            $description = $xml->createElement('description');
            $description->appendChild($xml->createCDATASection($this->itemDescription($article)));
            $item->appendChild($description);

            $authorName = $article->getAuthorName();
            if ($authorName !== null && $authorName !== '') {
                $item->appendChild($xml->createElement('author', $authorName));
            }

            $articleUrl = $this->articleUrl($article, $context);
            $item->appendChild($xml->createElement('link', $articleUrl));
            $item->appendChild($xml->createElement('pubDate', $this->formatRssDate($this->articleDate($article))));

            $guid = $xml->createElement('guid');
            $guid->setAttribute('isPerma', 'false');
            $guid->appendChild($xml->createTextNode($articleUrl));
            $item->appendChild($guid);

            $channel->appendChild($item);
        }

        return $xml->saveXML();
    }

    /**
     * Generates the Atom 1.0 feed.
     *
     * @param ArticleModel[] $articles
     * @param array $context Same context as for rss().
     * @return string
     */
    public function atom(array $articles, array $context): string
    {
        $xml = new \DOMDocument('1.0', 'utf-8');
        $xml->formatOutput = true;

        $feed = $xml->createElement('feed');
        $feed->setAttribute('xmlns', 'http://www.w3.org/2005/Atom');
        $xml->appendChild($feed);

        $feed->appendChild($xml->createElement('title', $context['siteTitle']));
        $feed->appendChild($xml->createElement('id', $context['feedUrl']));
        $feed->appendChild($xml->createElement('updated', $this->formatAtomDate($this->newestDate($articles))));

        $subtitle = $xml->createElement('subtitle');
        $subtitle->setAttribute('type', 'html');
        $subtitle->appendChild($xml->createTextNode($context['siteDescription']));
        $feed->appendChild($subtitle);

        $selfLink = $xml->createElement('link');
        $selfLink->setAttribute('rel', 'self');
        $selfLink->setAttribute('href', $context['feedUrl']);
        $feed->appendChild($selfLink);

        $alternateLink = $xml->createElement('link');
        $alternateLink->setAttribute('rel', 'alternate');
        $alternateLink->setAttribute('type', 'text/html');
        $alternateLink->setAttribute('href', $context['channelUrl']);
        $feed->appendChild($alternateLink);

        foreach ($articles as $article) {
            $entry = $xml->createElement('entry');

            $entry->appendChild($xml->createElement('title', (string) $article->getTitle()));

            $entry->appendChild($xml->createElement('id', $this->articleUrl($article, $context)));
            $entry->appendChild($xml->createElement('published', $this->formatAtomDate($this->articleDate($article))));
            $entry->appendChild($xml->createElement('updated', $this->formatAtomDate($this->articleDate($article))));

            $summary = $xml->createElement('summary');
            $summary->setAttribute('type', 'html');
            $summary->appendChild($xml->createTextNode($this->itemDescription($article)));
            $entry->appendChild($summary);

            $feed->appendChild($entry);
        }

        return $xml->saveXML();
    }

    /**
     * The description for a feed item: the teaser if set, otherwise the content
     * truncated at the preview marker, otherwise the full content.
     *
     * @param ArticleModel $article
     * @return string
     */
    private function itemDescription(ArticleModel $article): string
    {
        $description = $article->getTeaser();

        if ($description === null || $description === '') {
            $description = $article->getContent();

            if ($description !== null) {
                $description = str_replace('&nbsp;', ' ', $description);

                if (strpos($description, self::PREVIEW_STOP) !== false) {
                    $description = explode(self::PREVIEW_STOP, $description)[0];
                }
            }
        }

        return (string) $description;
    }

    /**
     * Builds the canonical URL of the article.
     *
     * Articles with a permalink use the permalink URL (e.g.
     * 'http://example.com/index.php/my-perma.html'), which is routed by the
     * module. Articles without a permalink use the numeric id URL
     * (e.g. 'http://example.com/article/index/show/id/7').
     *
     * @param ArticleModel $article
     * @param array $context See the context of rss().
     * @return string
     */
    private function articleUrl(ArticleModel $article, array $context): string
    {
        $perma = $article->getPerma();
        if ($perma !== null && $perma !== '') {
            // The router urldecodes the request URI, so the permalink must be
            // URL encoded (spaces, umlauts, ...).
            return $context['permaUrlPrefix'] . rawurlencode($perma);
        }

        return $context['articleUrlPrefix'] . (string) $article->getId();
    }

    /**
     * Gets the date of the article, falling back to the current time.
     *
     * @param ArticleModel $article
     * @return \Ilch\Date
     */
    private function articleDate(ArticleModel $article): \Ilch\Date
    {
        $dateCreated = $article->getDateCreated();

        return ($dateCreated !== null && $dateCreated !== '')
            ? new \Ilch\Date($dateCreated)
            : new \Ilch\Date();
    }

    /**
     * Gets the newest date of the given articles, or the current time if there
     * are no articles.
     *
     * @param ArticleModel[] $articles
     * @return \Ilch\Date
     */
    private function newestDate(array $articles): \Ilch\Date
    {
        $newest = null;

        foreach ($articles as $article) {
            $date = $this->articleDate($article);

            if ($newest === null || $date > $newest) {
                $newest = $date;
            }
        }

        return $newest ?? new \Ilch\Date();
    }

    /**
     * Formats the date as RFC 2822, as required by RSS 2.0.
     *
     * The "O" specifier is used for the numeric zone offset (e.g. +0200),
     * as required by RFC 2822.
     *
     * @param \Ilch\Date $date
     * @return string
     */
    private function formatRssDate(\Ilch\Date $date): string
    {
        return $date->format('D, j M Y H:i:s O', true);
    }

    /**
     * Formats the date as RFC 3339, as required by Atom 1.0.
     *
     * @param \Ilch\Date $date
     * @return string
     */
    private function formatAtomDate(\Ilch\Date $date): string
    {
        return $date->format('c', true);
    }

    /**
     * Gets the two-letter language code of the given locale.
     *
     * @param string $locale
     * @return string
     */
    private function languageCode(string $locale): string
    {
        return substr($locale, 0, 2);
    }
}
