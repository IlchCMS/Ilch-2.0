<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Modules\Admin\Mappers;

use Ilch\Date;
use Ilch\Database\Mysql\Expression\Comparison;
use Ilch\Pagination;
use Modules\Admin\Models\Page as EntriesModel;

class Page extends \Ilch\Mapper
{
    public string $tablename = 'pages';
    public string $tablenameContent = 'pages_content';

    /**
     * Returns whether the module is installed.
     *
     * @return bool
     */
    public function checkDB(): bool
    {
        return $this->db()->ifTableExists($this->tablename) && $this->db()->ifTableExists($this->tablenameContent);
    }

    /**
     * Gets the entries by param.
     *
     * @param array $where
     * @param array $orderBy
     * @param Pagination|null $pagination
     * @return EntriesModel[]|null
     */
    public function getEntriesBy(array $where = [], array $orderBy = ['p.id' => 'DESC'], ?Pagination $pagination = null): ?array
    {
        $select = $this->db()->select()
            ->fields(['p.id', 'p.date_created'])
            ->from(['p' => $this->tablename])
            ->join(['pc' => $this->tablenameContent], 'p.id = pc.page_id', 'LEFT', ['pc.page_id', 'pc.content', 'pc.description', 'pc.keywords', 'pc.locale', 'pc.title', 'pc.perma'])
            ->where($where)
            ->group(['p.id', 'pc.title', 'pc.perma'])
            ->order($orderBy);

        if ($pagination !== null) {
            $select->limit($pagination->getLimit())
                ->useFoundRows();
            $result = $select->execute();
            $pagination->setRows($result->getFoundRows());
        } else {
            $result = $select->execute();
        }

        $entriesRows = $result->fetchRows();
        if (empty($entriesRows)) {
            return null;
        }
        $entries = [];

        foreach ($entriesRows as $entryRow) {
            $entryModel = new EntriesModel();

            $entryModel->setByArray($entryRow);
            $entries[] = $entryModel;
        }

        return $entries;
    }

    /**
     * Gets the page lists for overview.
     *
     * @param string $locale
     * @param array $orderBy
     * @return EntriesModel[]|null
     */
    public function getPageList(string $locale = '', array $orderBy = ['p.id' => 'DESC']): ?array
    {
        return $this->getEntriesBy(['pc.locale' => $this->db()->escape($locale)], $orderBy);
    }

    /**
     * Returns the page model found by the id and locale.
     *
     * @param int $id
     * @param string $locale
     * @return EntriesModel|null
     */
    public function getPageByIdLocale(int $id, string $locale = ''): ?EntriesModel
    {
        $page = $this->getEntriesBy(['p.id' => $id, 'pc.locale' => $this->db()->escape($locale)], []);

        if (!empty($page)) {
            return reset($page);
        }

        return null;
    }

    /**
     * Returns all page permalinks.
     *
     * @return array|null
     */
    public function getPagePermas(): ?array
    {
        $permas = $this->db()->select()
            ->fields(['page_id', 'locale', 'perma'])
            ->from([$this->tablenameContent])
            ->execute()
            ->fetchRows();

        $permaArray = [];

        if (empty($permas)) {
            return null;
        }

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
     * Checks whether the given permalink is used by a page.
     *
     * @param string $perma The permalink to check
     * @param int|null $ignorePageId Id of a page whose own rows should not count
     * @return bool
     */
    public function permaExists(string $perma, ?int $ignorePageId = null): bool
    {
        if ($perma === '') {
            return false;
        }

        $where = new Comparison('LOWER(`perma`)', '=', $this->db()->escape(strtolower($perma), true));

        $select = $this->db()->select(['page_id'])
            ->from($this->tablenameContent)
            ->where([$where]);

        if ($ignorePageId !== null) {
            $select = $select->andWhere(['page_id !=' => $ignorePageId]);
        }

        return $select->execute()->getNumRows() > 0;
    }

    /**
     * Inserts or updates a page model in the database.
     *
     * @param EntriesModel $page
     * @return int
     */
    public function save(EntriesModel $page): int
    {
        if ($page->getId()) {
            if ($this->getPageByIdLocale($page->getId(), $page->getLocale())) {
                $this->db()->update($this->tablenameContent)
                    ->values([
                        'title' => $page->getTitle(),
                        'description' => $page->getDescription(),
                        'keywords' => $page->getKeywords(),
                        'content' => $page->getContent(),
                        'perma' => $page->getPerma()
                    ])
                    ->where([
                        'page_id' => $page->getId(),
                        'locale' => $page->getLocale()
                    ])
                    ->execute();
            } else {
                $this->db()->insert($this->tablenameContent)
                    ->values([
                        'page_id' => $page->getId(),
                        'description' => $page->getDescription(),
                        'keywords' => $page->getKeywords(),
                        'title' => $page->getTitle(),
                        'content' => $page->getContent(),
                        'perma' => $page->getPerma(),
                        'locale' => $page->getLocale()
                    ])
                    ->execute();
            }
            return $page->getId();
        } else {
            $date = new Date();
            $pageId = $this->db()->insert($this->tablename)
                ->values(['date_created' => $date->toDb()])
                ->execute();

            $this->db()->insert($this->tablenameContent)
                ->values([
                    'page_id' => $pageId,
                    'description' => $page->getDescription(),
                    'keywords' => $page->getKeywords(),
                    'title' => $page->getTitle(),
                    'content' => $page->getContent(),
                    'perma' => $page->getPerma(),
                    'locale' => $page->getLocale()
                ])
                ->execute();
            return $pageId;
        }
    }

    /**
     * Deletes a page with the given id.
     *
     * @param int $id
     * @return bool
     */
    public function delete(int $id): bool
    {
        $this->db()->delete($this->tablename)
            ->where(['id' => $id])
            ->execute();

        return $this->db()->delete($this->tablenameContent)
            ->where(['page_id' => $id])
            ->execute();
    }
}
