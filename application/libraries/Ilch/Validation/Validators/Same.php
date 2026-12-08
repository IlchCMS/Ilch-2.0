<?php

/**
 * @copyright Ilch 2
 */

namespace Ilch\Validation\Validators;

/**
 * Same validation class.
 *
 * Compares the current field with another field, e.g. same:password. The
 * comparison is loose by default; a second parameter enables strict
 * comparison, e.g. same:password,strict.
 */
class Same extends Base
{
    /**
     * Default error key for this validator.
     *
     * @var string
     */
    protected $errorKey = 'validation.errors.same.fieldsDontMatch';

    /**
     * Defines whether logic can be negated.
     *
     * @var bool
     * @since 2.1.43
     */
    protected $hasInvertLogic = true;

    /**
     * Default error key for this validator.
     *
     * @var string
     * @since 2.1.43
     */
    protected $invertErrorKey = 'validation.errors.same.fieldsMatch';

    /**
     * Minimum parameter count needed.
     *
     * @var int
     */
    protected $minParams = 1;

    /**
     * Runs the validation.
     *
     * @return self
     */
    public function run(): Same
    {
        $otherValue = array_dot($this->getInput(), $this->getParameter(0));

        // Loose comparison by default; a second parameter enables strict
        // comparison, e.g. same:password,strict.
        if ($this->getParameter(1) !== null) {
            $result = $this->getValue() === $otherValue;
        } else {
            $result = $this->getValue() == $otherValue;
        }

        $this->setIsValid($result);
        $this->setErrorParameters([$this->getParameter(0)]);

        return $this;
    }
}
