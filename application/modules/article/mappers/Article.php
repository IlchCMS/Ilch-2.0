<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Article\Mappers;

use Ilch\Database\Mysql\Expression\Comparison;
use Modules\Article\Models\Article as ArticleModel;
use Modules\Comment\Mappers\Comment as CommentMapper;
use Modules\Article\Config\Config as ArticleConfig;

class Article extends \Ilch\Mapper
{
    /**
     * Get articles.
     *
     * @param string $locale
     * @param \Ilch\Pagination|null $pagination
     * @return ArticleModel[]|array
     */
    public function getArticles(string $locale = '', ?\Ilch\Pagination $pagination = null): ?array
    {
        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.article_id', 'pc.author_id', 'pc.visits', 'pc.content', 'pc.description', 'pc.keywords', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            ->where(['pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'pc.article_id', 'pc.author_id', 'pc.visits', 'pc.content', 'pc.description', 'pc.keywords', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->order(['top' => 'DESC', 'date_created' => 'DESC']);

        if ($pagination !== null) {
            $select->limit($pagination->getLimit())
                ->useFoundRows();
            $result = $select->execute();
            $pagination->setRows($result->getFoundRows());
        } else {
            $result = $select->execute();
        }

        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get articles and taking the group IDs into account.
     *
     * @param array|string $groupIds A string like '1,2,3' or an array like [1,2,3]
     * @param string $locale
     * @param null $pagination
     * @return array|null
     * @since 2.1.44
     */
    public function getArticlesByAccess(array|string $groupIds = '3', string $locale = '', $pagination = null): ?array
    {
        if (\is_string($groupIds)) {
            $groupIds = explode(',', $groupIds);
        }

        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.article_id', 'pc.author_id', 'pc.visits', 'pc.content', 'pc.description', 'pc.keywords', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            ->where(['ra.group_id' => $groupIds, 'pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'pc.article_id', 'pc.author_id', 'pc.visits', 'pc.content', 'pc.description', 'pc.keywords', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->order(['top' => 'DESC', 'date_created' => 'DESC']);

        if ($pagination !== null) {
            $select->limit($pagination->getLimit())
                ->useFoundRows();
            $result = $select->execute();
            $pagination->setRows($result->getFoundRows());
        } else {
            $result = $select->execute();
        }

        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get articles by cat id.
     *
     * @param int $catId
     * @param string $locale
     * @param \Ilch\Pagination|null $pagination
     * @return ArticleModel[]|array
     */
    public function getArticlesByCats(int $catId, string $locale = '', ?\Ilch\Pagination $pagination = null): ?array
    {
        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            // Exact match: LIKE '%1%' would also match cats 11, 21, 101.
            ->where(['p.cat_id' => $catId, 'pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id'])
            ->order(['id' => 'DESC']);

        if ($pagination !== null) {
            $select->limit($pagination->getLimit())
                ->useFoundRows();
            $result = $select->execute();
            $pagination->setRows($result->getFoundRows());
        } else {
            $result = $select->execute();
        }
        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get articles by category id and taking the group IDs into account.
     *
     * @param int $catId
     * @param array|string $groupIds A string like '1,2,3' or an array like [1,2,3]
     * @param string $locale
     * @param null $pagination
     * @return array|null
     * @since 2.1.44
     */
    public function getArticlesByCatsAccess(int $catId, array|string $groupIds = '3', string $locale = '', $pagination = null): ?array
    {
        if (\is_string($groupIds)) {
            $groupIds = explode(',', $groupIds);
        }

        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            // Exact match: LIKE '%1%' would also match cats 11, 21, 101.
            ->where(['ra.group_id' => $groupIds, 'p.cat_id' => $catId, 'pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id'])
            ->order(['id' => 'DESC']);

        if ($pagination !== null) {
            $select->limit($pagination->getLimit())
                ->useFoundRows();
            $result = $select->execute();
            $pagination->setRows($result->getFoundRows());
        } else {
            $result = $select->execute();
        }
        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get articles by keyword.
     *
     * @param string $keyword
     * @param string $locale
     * @param \Ilch\Pagination|null $pagination
     * @return ArticleModel[]|array
     */
    public function getArticlesByKeyword(string $keyword, string $locale = '', ?\Ilch\Pagination $pagination = null): ?array
    {
        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            ->where(['pc.keywords LIKE' => '%' . $keyword . '%', 'pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id'])
            ->order(['id' => 'DESC']);

        if ($pagination !== null) {
            $select->limit($pagination->getLimit())
                ->useFoundRows();
            $result = $select->execute();
            $pagination->setRows($result->getFoundRows());
        } else {
            $result = $select->execute();
        }
        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get articles by keyword and taking the group IDs into account.
     *
     * @param string $keyword
     * @param array|string $groupIds A string like '1,2,3' or an array like [1,2,3]
     * @param string $locale
     * @param null $pagination
     * @return array|null
     * @since 2.1.44
     */
    public function getArticlesByKeywordAccess(string $keyword, array|string $groupIds = '3', string $locale = '', $pagination = null): ?array
    {
        if (\is_string($groupIds)) {
            $groupIds = explode(',', $groupIds);
        }

        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            ->where(['ra.group_id' => $groupIds, 'pc.keywords LIKE' => '%' . $keyword . '%', 'pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id'])
            ->order(['id' => 'DESC']);

        if ($pagination !== null) {
            $select->limit($pagination->getLimit())
                ->useFoundRows();
            $result = $select->execute();
            $pagination->setRows($result->getFoundRows());
        } else {
            $result = $select->execute();
        }
        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get the newest articles for the RSS/Atom feed, respecting read access.
     *
     * @param string $locale
     * @param int $limit
     * @param array|null $groupIds User group IDs; null = no access filtering (admin)
     * @param int|null $catId
     * @return ArticleModel[]
     * @since 2.2.23
     */
    public function getFeedArticles(string $locale = '', int $limit = 20, ?array $groupIds = null, ?int $catId = null): array
    {
        $where = ['pc.locale' => $this->db()->escape($locale)];

        if ($catId !== null) {
            // Exact match: LIKE '%1%' would also match cats 11, 21, 101.
            $where['p.cat_id'] = $catId;
        }

        if ($groupIds !== null) {
            $where['ra.group_id'] = $groupIds;
        }

        $articleArray = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.article_id', 'pc.author_id', 'pc.visits', 'pc.content', 'pc.description', 'pc.keywords', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            ->where($where)
            ->group(['p.id'])
            ->order(['p.date_created' => 'DESC', 'p.id' => 'DESC'])
            ->limit($limit)
            ->execute()
            ->fetchRows();

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get the newest creation date of the articles that belong to the feed.
     *
     * @param string $locale
     * @param array|null $groupIds User group IDs; null = no access filtering (admin)
     * @param int|null $catId
     * @return string|null
     * @since 2.2.23
     */
    public function getFeedNewestDate(string $locale = '', ?array $groupIds = null, ?int $catId = null): ?string
    {
        $where = ['pc.locale' => $this->db()->escape($locale)];

        if ($catId !== null) {
            // Exact match: LIKE '%1%' would also match cats 11, 21, 101.
            $where['p.cat_id'] = $catId;
        }

        if ($groupIds !== null) {
            $where['ra.group_id'] = $groupIds;
        }

        $newest = $this->db()->select()
            ->fields(['newest' => 'MAX(p.date_created)'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.article_id'])
            ->where($where)
            ->execute()
            ->fetchCell('newest');

        return $newest === false || $newest === null ? null : (string) $newest;
    }

    /**
     * Get articles of the month of the given date
     *
     * @param \DateTime $date
     * @param \Ilch\Pagination|null $pagination
     * @param string $locale
     * @return ArticleModel[]|array
     */
    public function getArticlesByDate(\DateTime $date, ?\Ilch\Pagination $pagination = null, string $locale = ''): ?array
    {
        $db = $this->db();

        $dateTo = clone $date;
        $dateTo->modify('first day of next month');

        $dateFrom = $date->format($db::FORMAT_DATETIME);
        $dateTo = $dateTo->format($db::FORMAT_DATETIME);

        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            ->where(['p.date_created >=' => $dateFrom, 'p.date_created <' => $dateTo, 'pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id'])
            ->order(['p.id' => 'DESC']);

        if ($pagination !== null) {
            $select->limit($pagination->getLimit())
                ->useFoundRows();
            $result = $select->execute();
            $pagination->setRows($result->getFoundRows());
        } else {
            $result = $select->execute();
        }
        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get articles of the month of the given date and taking the group IDs into account.
     *
     * @param \DateTime $date
     * @param array|string $groupIds A string like '1,2,3' or an array like [1,2,3]
     * @param null $pagination
     * @param string $locale
     * @return array|null
     * @since 2.1.44
     */
    public function getArticlesByDateAccess(\DateTime $date, array|string $groupIds = '3', $pagination = null, string $locale = ''): ?array
    {
        $db = $this->db();

        $dateTo = clone $date;
        $dateTo->modify('first day of next month');

        $dateFrom = $date->format($db::FORMAT_DATETIME);
        $dateTo = $dateTo->format($db::FORMAT_DATETIME);

        if (\is_string($groupIds)) {
            $groupIds = explode(',', $groupIds);
        }

        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            ->where(['ra.group_id' => $groupIds, 'p.date_created >=' => $dateFrom, 'p.date_created <' => $dateTo, 'pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id'])
            ->order(['p.id' => 'DESC']);

        if ($pagination !== null) {
            $select->limit($pagination->getLimit())
                ->useFoundRows();
            $result = $select->execute();
            $pagination->setRows($result->getFoundRows());
        } else {
            $result = $select->execute();
        }
        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get articles count by cat id
     *
     * @param int $catId
     * @return int
     */
    public function getCountArticlesByCatId(int $catId): int
    {
        // Exact match: LIKE '%1%' would also match cats 11, 21, 101.
        return (int)$this->db()->select('COUNT(*)')
            ->from('articles')
            ->where(['cat_id' => $catId])
            ->execute()
            ->fetchCell();
    }

    /**
     * Get articles count by category id and taking the group IDs into account.
     *
     * @param int $catId
     * @param array|string $groupIds A string like '1,2,3' or an array like [1,2,3]
     * @return int
     * @since 2.1.44
     */
    public function getCountArticlesByCatIdAccess(int $catId, array|string $groupIds = '3'): int
    {
        if (\is_string($groupIds)) {
            $groupIds = explode(',', $groupIds);
        }

        // Exact match: LIKE '%1%' would also match cats 11, 21, 101.
        return (int)$this->db()->select('COUNT(DISTINCT(id))')
            ->from('articles')
            ->join(['articles_access'], 'id = article_id', 'LEFT')
            ->where(['group_id' => $groupIds, 'cat_id' => $catId])
            ->execute()
            ->fetchCell();
    }

    /**
     * Get articles count by month and year
     *
     * @param string|null $date
     * @return int
     * @throws \Ilch\Database\Exception
     */
    public function getCountArticlesByMonthYear(?string $date = null): int
    {
        $sql = 'SELECT COUNT(*)
                FROM `[prefix]_articles`';

        if ($date != null) {
            $sql .= ' WHERE YEAR(date_created) = YEAR("' . $this->db()->escape($date)
                . '") AND MONTH(date_created) = MONTH("' . $this->db()->escape($date) . '")';
        }

        return (int)$this->db()->queryCell($sql);
    }

    /**
     * Get articles count by month and year and taking the group IDs into account.
     *
     * @param string|null $date
     * @param array|string $groupIds A string like '1,2,3' or an array like [1,2,3]
     * @return int
     * @throws \Ilch\Database\Exception
     * @since 2.1.44
     */
    public function getCountArticlesByMonthYearAccess(?string $date = null, array|string $groupIds = '3'): int
    {
        if (\is_string($groupIds)) {
            $groupIds = explode(',', $groupIds);
        }

        $sql = 'SELECT COUNT(DISTINCT(id))
                FROM `[prefix]_articles`
                LEFT JOIN `[prefix]_articles_access` ON `id` = `article_id`
                WHERE `group_id` IN (';

        foreach ($groupIds as $groupId) {
            $sql .= (int)$groupId . ',';
        }
        $sql = rtrim($sql, ',') . ') ';

        if ($date != null) {
            $sql .= ' AND YEAR(date_created) = YEAR("' . $this->db()->escape($date)
                . '") AND MONTH(date_created) = MONTH("' . $this->db()->escape($date) . '")';
        }

        return (int)$this->db()->queryCell($sql);
    }

    /**
     * Get a list for the archive-box.
     *
     * @param int|null $limit
     * @return array []|ArticleModel[]
     * @throws \Ilch\Database\Exception
     * @todo: Remove the group (aggregate) function MAX() workaround, which avoids duplicated entries in the archive-box if possible.
     */
    public function getArticleDateList(?int $limit = null): array
    {
        $sql = 'SELECT MAX(`date_created`) AS `date_created`
                FROM `[prefix]_articles`
                GROUP BY YEAR(date_created), MONTH(date_created)
                ORDER BY `date_created` DESC';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . (int)$limit;
        }

        $articleArray = $this->db()->queryArray($sql);

        if (empty($articleArray)) {
            return [];
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articleModel = new ArticleModel();
            $articleModel->setDateCreated($articleRow['date_created']);
            $articles[] = $articleModel;
        }

        return $articles;
    }

    /**
     * Get a list for the archive box and take the group IDs into account.
     *
     * @param array|string $groupIds A string like '1,2,3' or an array like [1,2,3]
     * @param int|null $limit
     * @return array
     * @throws \Ilch\Database\Exception
     * @todo: Remove the group (aggregate) function MAX() workaround, which avoids duplicated entries in the archive-box if possible.
     * @since 2.1.44
     */
    public function getArticleDateListAccess(array|string $groupIds = '3', ?int $limit = null): array
    {
        $sql = 'SELECT MAX(`date_created`) AS `date_created`
                FROM `[prefix]_articles`
                LEFT JOIN `[prefix]_articles_access` ON `article_id` = `id`';

        if (\is_string($groupIds)) {
            $groupIds = explode(',', $groupIds);
        }

        $sql .= ' WHERE `group_id` IN (';
        foreach ($groupIds as $groupId) {
            $sql .= (int)$groupId . ',';
        }
        $sql = rtrim($sql, ',') . ') ';

        $sql .= 'GROUP BY YEAR(date_created), MONTH(date_created)
                ORDER BY `date_created` DESC';

        if ($limit !== null) {
            $sql .= ' LIMIT ' . $limit;
        }

        $articleArray = $this->db()->queryArray($sql);

        if (empty($articleArray)) {
            return [];
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articleModel = new ArticleModel();
            $articleModel->setDateCreated($articleRow['date_created']);
            $articles[] = $articleModel;
        }

        return $articles;
    }

    /**
     * Get article lists for overview.
     *
     * @param string $locale
     * @param int|null $limit
     * @return ArticleModel[]|null
     */
    public function getArticleList(string $locale = '', ?int $limit = null): ?array
    {
        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['m' => 'media'], 'pc.img = m.url', 'LEFT', ['m.url_thumb', 'm.url'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            ->where(['pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id', 'p.cat_id', 'p.date_created', 'pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes', 'm.url_thumb', 'm.url'])
            ->order(['date_created' => 'DESC']);

        if ($limit !== null) {
            $select->limit($limit);
        }
        $result = $select->execute();
        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Get article list for overview and take the group IDs into account.
     *
     * @param array|string $groupIds A string like '1,2,3' or an array like [1,2,3]
     * @param string $locale
     * @param int|null $limit
     * @return array|null
     * @since 2.1.44
     */
    public function getArticleListAccess(array|string $groupIds = '3', string $locale = '', ?int $limit = null): ?array
    {
        if (\is_string($groupIds)) {
            $groupIds = explode(',', $groupIds);
        }

        $select = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->join(['m' => 'media'], 'pc.img = m.url', 'LEFT', ['m.url_thumb', 'm.url'])
            ->join(['u' => 'users'], 'pc.author_id = u.id', 'LEFT', ['u.name'])
            ->where(['ra.group_id' => $groupIds, 'pc.locale' => $this->db()->escape($locale)])
            ->group(['p.id', 'p.cat_id', 'p.date_created', 'pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.img', 'pc.img_source', 'pc.votes', 'm.url_thumb', 'm.url'])
            ->order(['date_created' => 'DESC']);

        if ($limit !== null) {
            $select->limit($limit);
        }
        $result = $select->execute();
        $articleArray = $result->fetchRows();

        if (empty($articleArray)) {
            return null;
        }

        $articles = [];
        foreach ($articleArray as $articleRow) {
            $articles[] = $this->loadFromArray($articleRow);
        }

        return $articles;
    }

    /**
     * Returns article model found by the key.
     *
     * @param int $id
     * @param string|null $locale
     * @return ArticleModel|null
     */
    public function getArticleByIdLocale(int $id, ?string $locale = null): ?ArticleModel
    {
        // No locale given (e.g. "locale" missing from the request) means the
        // default/main locale, which is stored as an empty string in the DB.
        $locale = $locale ?? '';

        $articleRow = $this->db()->select()
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.locale', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->group(['p.id'])
            ->where(['p.id' => $id, 'pc.locale' => $this->db()->escape($locale)])
            ->execute()
            ->fetchAssoc();

        if (empty($articleRow)) {
            return null;
        }

        return $this->loadFromArray($articleRow);
    }

    /**
     * Get a list of the keywords.
     *
     * @param int|null $limit
     * @return ArticleModel[]|array
     */
    public function getKeywordsList(?int $limit = null): array
    {
        $sql = $this->db()->select('keywords')
            ->from('articles_content');

        if ($limit !== null) {
            $sql = $sql->limit((int)$limit);
        }

        $keywordsArray = $sql->execute()
            ->fetchRows();

        if (empty($keywordsArray)) {
            return [];
        }

        $keywordsList = [];
        foreach ($keywordsArray as $keywords) {
            if ($keywords['keywords'] === '') {
                continue;
            }
            $articleModel = new ArticleModel();
            $articleModel->setKeywords($keywords['keywords']);
            $keywordsList[] = $articleModel;
        }

        return $keywordsList;
    }

    /**
     * Get a list of the keywords and take the group IDs into account.
     *
     * @param array|string $groupIds A string like '1,2,3' or an array like [1,2,3]
     * @param int|null $limit
     * @return array
     * @since 2.1.44
     */
    public function getKeywordsListAccess(array|string $groupIds = '3', ?int $limit = null): array
    {
        if (\is_string($groupIds)) {
            $groupIds = explode(',', $groupIds);
        }

        $sql = $this->db()->select('keywords')
            ->from('articles_content')
            ->join(['p' => 'articles'], 'p.id = article_id', 'LEFT')
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT')
            ->where(['ra.group_id' => $groupIds])
            ->group(['p.id']);

        if ($limit !== null) {
            $sql = $sql->limit($limit);
        }

        $keywordsArray = $sql->execute()
            ->fetchRows();

        if (empty($keywordsArray)) {
            return [];
        }

        $keywordsList = [];
        foreach ($keywordsArray as $keywords) {
            if ($keywords['keywords'] === '') {
                continue;
            }
            $articleModel = new ArticleModel();
            $articleModel->setKeywords($keywords['keywords']);
            $keywordsList[] = $articleModel;
        }

        return $keywordsList;
    }

    /**
     * Check if keyword exists.
     *
     * @param string $keyword
     * @return bool
     * @since 2.1.25
     */
    public function keywordExists(string $keyword): bool
    {
        foreach ($this->getKeywordsList() as $articleModel) {
            // Normalize: split on ',' and trim, so articles that store
            // their keywords without spaces ('a,b') also match correctly.
            foreach (explode(',', (string)$articleModel->getKeywords()) as $articleKeyword) {
                if (trim($articleKeyword, " \f\n\r\t\v\x00") === $keyword) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Returns all article permas.
     *
     * @return array|null
     */
    public function getArticlePermas(): ?array
    {
        $permas = $this->db()->select(['article_id', 'locale', 'perma'])
            ->from('articles_content')
            ->execute()
            ->fetchRows();

        if (empty($permas)) {
            return null;
        }

        $permaArray = [];
        foreach ($permas as $perma) {
            // An empty perma must never be routed, e.g. to the start page.
            if ($perma['perma'] === '') {
                continue;
            }

            $permaArray[$perma['perma']] = $perma;
        }

        return $permaArray;
    }

    /**
     * Checks whether the given permalink is used by an article.
     *
     * @param string $perma The permalink to check
     * @param int|null $ignoreArticleId Id of an article whose own rows should not count
     * @return bool
     */
    public function permaExists(string $perma, ?int $ignoreArticleId = null): bool
    {
        if ($perma === '') {
            return false;
        }

        $where = new Comparison('LOWER(`perma`)', '=', $this->db()->escape(strtolower($perma), true));

        $select = $this->db()->select(['article_id'])
            ->from('articles_content')
            ->where([$where]);

        if ($ignoreArticleId !== null) {
            $select = $select->andWhere(['article_id !=' => $ignoreArticleId]);
        }

        return $select->execute()->getNumRows() > 0;
    }

    /**
     * Get the top article.
     *
     * @return ArticleModel|null
     * @deprecated Use getTopArticles() instead. There can be more than one top article.
     */
    public function getTopArticle(): ?ArticleModel
    {
        $articleRow = $this->db()->select('*')
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.locale', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->group(['p.id'])
            ->where(['top' => 1])
            ->execute()
            ->fetchAssoc();

        if (empty($articleRow)) {
            return null;
        }

        return $this->loadFromArray($articleRow);
    }

    /**
     * Get the top articles.
     *
     * @return array|ArticleModel[]
     * @since 2.1.44
     */
    public function getTopArticles(): array
    {
        $articleRows = $this->db()->select('*')
            ->fields(['p.id', 'p.cat_id', 'p.date_created', 'p.top', 'p.commentsDisabled'])
            ->from(['p' => 'articles'])
            ->join(['ra' => 'articles_access'], 'p.id = ra.article_id', 'LEFT', ['read_access' => 'GROUP_CONCAT(ra.group_id)'])
            ->join(['pc' => 'articles_content'], 'p.id = pc.article_id', 'LEFT', ['pc.visits', 'pc.author_id', 'pc.description', 'pc.keywords', 'pc.title', 'pc.teaser', 'pc.perma', 'pc.content', 'pc.locale', 'pc.img', 'pc.img_source', 'pc.votes'])
            ->group(['p.id'])
            ->where(['top' => 1])
            ->execute()
            ->fetchRows();

        if (empty($articleRows)) {
            return [];
        }

        $articleModels = [];
        foreach ($articleRows as $articleRow) {
            $articleModels[] = $this->loadFromArray($articleRow);
        }

        return $articleModels;
    }

    /**
     * Set the top article.
     *
     * @param int $id
     * @param int $value
     */
    public function setTopArticle(int $id, int $value): void
    {
        $this->db()->update('articles')
            ->values(['top' => $value])
            ->where(['id' => $id])
            ->execute();
    }

    /**
     * Updates visits.
     *
     * @param ArticleModel $article
     */
    public function saveVisits(ArticleModel $article): void
    {
        if ($article->getVisits()) {
            $this->db()->update('articles_content')
                ->values(['visits' => $article->getVisits()])
                ->where(['article_id' => $article->getId()])
                ->execute();
        }
    }

    /**
     * Inserts or updates an article.
     *
     * @param ArticleModel $article
     * @return int $id
     */
    public function save(ArticleModel $article): int
    {
        $id = 0;
        $db = $this->db();

        if ($article->getId()) {
            // Existing article
            if ($this->getArticleByIdLocale($article->getId(), $article->getLocale())) {
                // Update existing article with specific id and locale
                $articleValues = [
                    'cat_id' => $article->getCatId(),
                    'commentsDisabled' => (int)$article->getCommentsDisabled()
                ];

                // Only update date_created when the caller actually provided
                // a value. The column is NOT NULL, so writing the model
                // default (null) here would either fail (strict SQL mode)
                // or silently overwrite the existing timestamp with
                // 0000-00-00 00:00:00.
                if (!empty($article->getDateCreated())) {
                    $articleValues['date_created'] = $article->getDateCreated();
                }

                $db->update('articles')
                    ->values($articleValues)
                    ->where(['id' => $article->getId()])
                    ->execute();

                $db->update('articles_content')
                    ->values(['title' => $article->getTitle(),
                        'teaser' => $article->getTeaser(),
                        'description' => $article->getDescription(),
                        'keywords' => $article->getKeywords(),
                        'content' => $article->getContent(),
                        'perma' => $article->getPerma(),
                        'img' => $article->getImage(),
                        'img_source' => $article->getImageSource(),
                        'votes' => $article->getVotes()])
                    ->where(['article_id' => $article->getId(), 'locale' => $article->getLocale()])
                    ->execute();
            } else {
                // Insert content with a new locale for an existing article
                $db->insert('articles_content')
                    ->values(['article_id' => $article->getId(),
                        'author_id' => $article->getAuthorId(),
                        'description' => $article->getDescription(),
                        'keywords' => $article->getKeywords(),
                        'title' => $article->getTitle(),
                        'teaser' => $article->getTeaser(),
                        'content' => $article->getContent(),
                        'perma' => $article->getPerma(),
                        'locale' => $article->getLocale(),
                        'img' => $article->getImage(),
                        'img_source' => $article->getImageSource(),
                        'votes' => $article->getVotes()])
                    ->execute();
            }

            $id = $article->getId();
        } else {
            // Insert new article
            // date_created is NOT NULL, so fall back to the current time
            // when the caller did not provide a date.
            $dateCreated = $article->getDateCreated();
            if (empty($dateCreated)) {
                $dateCreated = (new \DateTime())->format($db::FORMAT_DATETIME);
            }

            $articleId = $db->insert('articles')
                ->values(['cat_id' => $article->getCatId(), 'date_created' => $dateCreated, 'commentsDisabled' => (int)$article->getCommentsDisabled()])
                ->execute();

            $db->insert('articles_content')
                ->values(['article_id' => $articleId,
                    'author_id' => $article->getAuthorId(),
                    'description' => $article->getDescription(),
                    'keywords' => $article->getKeywords(),
                    'title' => $article->getTitle(),
                    'teaser' => $article->getTeaser(),
                    'content' => $article->getContent(),
                    'perma' => $article->getPerma(),
                    'locale' => $article->getLocale(),
                    'img' => $article->getImage(),
                    'img_source' => $article->getImageSource(),
                    'votes' => $article->getVotes()])
                ->execute();

            $id = $articleId;
        }

        $this->setTopArticle($id, (int)$article->getTopArticle());
        $this->saveReadAccess($id, $article->getReadAccess());

        // Search index: re-index the article (all locales, access, category).
        \Ilch\Search\Queue::enqueue('article', \Ilch\Search\Queue::OP_INDEX, 'article', $id);

        return $id;
    }

    /**
     * Update the entries for which user groups are allowed to read an article.
     *
     * @param int $articleId
     * @param string $readAccess example: "1,2,3"
     * @throws \Ilch\Database\Exception
     * @since 2.1.44
     */
    private function saveReadAccess(int $articleId, string $readAccess): void
    {
        // Delete possible old entries to later insert the new ones.
        $this->db()->delete('articles_access')
            ->where(['article_id' => $articleId])
            ->execute();

        // Filter out empty entries so an empty $readAccess leaves no rows
        // instead of inserting a bogus group_id 0 row.
        $groupIds = array_filter(explode(',', $readAccess));

        if (empty($groupIds)) {
            return;
        }

        $sql = 'INSERT INTO [prefix]_articles_access (article_id, group_id) VALUES';
        $sqlWithValues = $sql;
        $rowCount = 0;

        foreach ($groupIds as $groupId) {
            // There is a limit of 1000 rows per insert, but according to some benchmarks found online
            // the sweet spot seams to be around 25 rows per insert. So aim for that.
            if ($rowCount >= 25) {
                $sqlWithValues = rtrim($sqlWithValues, ',') . ';';
                $this->db()->queryMulti($sqlWithValues);
                $rowCount = 0;
                $sqlWithValues = $sql;
            }

            $rowCount++;
            $sqlWithValues .= '(' . $articleId . ',' . (int)$groupId . '),';
        }

        // Insert remaining rows.
        $sqlWithValues = rtrim($sqlWithValues, ',') . ';';
        $this->db()->queryMulti($sqlWithValues);
    }

    /**
     * Save article vote/like.
     *
     * @param int $id
     * @param int $userId
     */
    public function saveVotes(int $id, int $userId): void
    {
        $votes = $this->getVotes($id);
        if ($votes === null || $votes === false) {
            $votes = '';
        }

        // Skip the vote if this user already voted for this article.
        foreach (explode(',', $votes) as $existingUserId) {
            if ((int)$existingUserId === $userId) {
                return;
            }
        }

        $this->db()->update('articles_content')
            ->values(['votes' => $votes . $userId . ','])
            ->where(['article_id' => $id])
            ->execute();
    }

    /**
     * Get the votes/likes for an article.
     *
     * @param int $id
     * @return false|null|string
     */
    public function getVotes(int $id): bool|string|null
    {
        return $this->db()->select('votes')
            ->from('articles_content')
            ->where(['article_id' => $id])
            ->execute()
            ->fetchCell();
    }

    /**
     * Delete an article (with all language contents)
     *
     * @param int $id
     * @return int
     */
    public function delete(int $id): int
    {
        // Rows in articles_access and articles_content get automatically deleted due to foreign key constraints.
        $result = $this->db()->delete('articles')
            ->where(['id' => $id])
            ->execute();

        // Search index: remove all locale documents of the article.
        \Ilch\Search\Queue::enqueue('article', \Ilch\Search\Queue::OP_DELETE, 'article', $id);

        return $result;
    }

    /**
     * Delete an article with all associated comments
     *
     * @param int $id
     * @param CommentMapper|null $commentsMapper
     */
    public function deleteWithComments(int $id, ?CommentMapper $commentsMapper = null): void
    {
        $this->delete($id);
        // An instance of the comments mapper can be passed as argument to this
        // function so it doesn't need to be instantiated every time in case
        // a lot of articles get deleted at once.
        if ($commentsMapper === null) {
            $commentsMapper = new CommentMapper();
        }
        $commentsMapper->deleteByKey(sprintf(ArticleConfig::COMMENT_KEY_TPL, $id));
    }

    /**
     * Returns an article model created from an article row.
     *
     * @param array $articleRow
     * @return ArticleModel
     * @since 2.1.44
     */
    private function loadFromArray(array $articleRow): ArticleModel
    {
        $articleModel = new ArticleModel();

        if (isset($articleRow['id'])) {
            $articleModel->setId($articleRow['id']);
        }

        if (isset($articleRow['cat_id'])) {
            $articleModel->setCatId($articleRow['cat_id']);
        }

        if (isset($articleRow['visits'])) {
            $articleModel->setVisits($articleRow['visits']);
        }

        if (isset($articleRow['author_id'])) {
            $articleModel->setAuthorId($articleRow['author_id']);
        }

        if (isset($articleRow['name'])) {
            $articleModel->setAuthorName($articleRow['name']);
        }

        if (isset($articleRow['description'])) {
            $articleModel->setDescription($articleRow['description']);
        }

        if (isset($articleRow['keywords'])) {
            $articleModel->setKeywords($articleRow['keywords']);
        }

        if (isset($articleRow['title'])) {
            $articleModel->setTitle($articleRow['title']);
        }

        if (isset($articleRow['teaser'])) {
            $articleModel->setTeaser($articleRow['teaser']);
        }

        if (isset($articleRow['perma'])) {
            $articleModel->setPerma($articleRow['perma']);
        }

        if (isset($articleRow['content'])) {
            $articleModel->setContent($articleRow['content']);
        }

        if (isset($articleRow['locale'])) {
            $articleModel->setLocale($articleRow['locale']);
        }

        if (isset($articleRow['date_created'])) {
            $articleModel->setDateCreated($articleRow['date_created']);
        }

        if (isset($articleRow['top'])) {
            $articleModel->setTopArticle($articleRow['top']);
        }

        if (isset($articleRow['commentsDisabled'])) {
            $articleModel->setCommentsDisabled($articleRow['commentsDisabled']);
        }

        if (isset($articleRow['read_access'])) {
            $articleModel->setReadAccess($articleRow['read_access']);
        }

        if (isset($articleRow['img'])) {
            $articleModel->setImage($articleRow['img']);
        }

        if (isset($articleRow['url_thumb'])) {
            $articleModel->setImageThumb($articleRow['url_thumb']);
        }

        if (isset($articleRow['img_source'])) {
            $articleModel->setImageSource($articleRow['img_source']);
        }

        if (isset($articleRow['votes'])) {
            $articleModel->setVotes($articleRow['votes']);
        }

        return $articleModel;
    }
}
