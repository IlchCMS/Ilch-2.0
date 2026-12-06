<?php

/**
 * @copyright Ilch 2
 * @package ilch
 */

namespace Ilch\Database\Mysql\Expression;

class Comparison implements CompositePart
{
    /**
     * @var string
     */
    protected $left;

    /**
     * @var string
     */
    protected $operator;

    /**
     * @var $right
     */
    protected $right;

    /**
     * @param string $left
     * @param string $operator
     * @param string $right
     */
    public function __construct($left, $operator, $right)
    {
        $this->left = $left;
        $this->operator = $operator;
        $this->right = $right;
    }

    /**
     * @return string
     */
    public function __toString()
    {
        // an empty left side (f.e. EXISTS subqueries) must not render a
        // leading space inside composite expressions
        if ($this->left === '') {
            return $this->operator . ' ' . $this->right;
        }

        return $this->left . ' ' . $this->operator . ' ' . $this->right;
    }
}
