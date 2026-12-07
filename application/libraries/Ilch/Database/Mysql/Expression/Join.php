<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Database\Mysql\Expression;

class Join
{
    /** @var string */
    const INNER = 'INNER';

    /** @var string */
    const LEFT = 'LEFT';

    /** @var string */
    const RIGHT = 'RIGHT';

    /** @var string */
    const CROSS = 'CROSS';

    /**
     * @var string|array|\Ilch\Database\Mysql\Select
     */
    protected $table;

    /**
     * @var array
     */
    protected $conditions;

    /**
     * @var string
     */
    protected $conditionsType = 'and';

    /**
     * @var string
     */
    protected $type;

    /**
     * @var array
     */
    protected $fields;

    /**
     * @param string|array|\Ilch\Database\Mysql\Select $table table without
     *        prefix (as array with alias as key); a Select instance is
     *        used as a derived table
     * @param string $type
     * @throws \InvalidArgumentException
     */
    public function __construct($table, $type)
    {
        $allowedTypes = [self::INNER, self::LEFT, self::RIGHT, self::CROSS];
        if (!\in_array($type, $allowedTypes)) {
            throw new \InvalidArgumentException('invalid type, allowed: ' . implode(', ', $allowedTypes));
        }

        $this->table = $table;
        $this->type = $type;
    }

    /**
     * @return array|string|\Ilch\Database\Mysql\Select
     */
    public function getTable()
    {
        return $this->table;
    }

    /**
     * @return string
     */
    public function getType()
    {
        return $this->type;
    }

    /**
     * @param array $fields
     * @return Join
     */
    public function setFields($fields)
    {
        $this->fields = $fields;
        return $this;
    }

    /**
     * @return array
     */
    public function getFields()
    {
        return $this->fields;
    }

    /**
     * @param array $conditions
     * @param string|null $type 'and' or 'or'
     * @return Join
     */
    public function setConditions(array $conditions, $type = null)
    {
        if ($this->type === self::CROSS && !empty($conditions)) {
            throw new \InvalidArgumentException('CROSS JOIN does not accept conditions');
        }

        $this->conditions = $conditions;
        if (isset($type) && \in_array($type, ['and', 'or'])) {
            $this->conditionsType = $type;
        }
        return $this;
    }

    /**
     * @return array
     */
    public function getConditions()
    {
        return $this->conditions;
    }

    /**
     * @return string
     */
    public function getConditionsType()
    {
        return $this->conditionsType;
    }
}
