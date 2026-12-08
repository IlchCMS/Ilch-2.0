<?php

/**
 * @copyright Ilch 2
 * @since 2.2.23
 */

namespace Ilch\Validation\Validators;

/**
 * RequiredIf validation class.
 * Checks if the current field is not empty when the value of another field
 * matches the given parameter, e.g. required_if:status,published.
 */
class RequiredIf extends Base
{
    /**
     * Default error key for this validator.
     *
     * @var string
     */
    protected $errorKey = 'validation.errors.required.fieldIsRequired';

    /**
     * Defines whether logic can be negated.
     *
     * @var bool
     * @since 2.2.23
     */
    protected $hasInvertLogic = true;

    /**
     * Default error key for this validator.
     *
     * @var string
     * @since 2.2.23
     */
    protected $invertErrorKey = 'validation.errors.required.fieldIsNotRequired';

    /**
     * Minimum parameter count needed.
     *
     * @var int
     */
    protected $minParams = 2;

    /**
     * Runs the validation.
     *
     * @return self
     */
    public function run(): RequiredIf
    {
        $otherField = $this->getParameter(0);
        $otherValue = $this->getParameter(1);

        $isRequired = array_dot($this->getInput(), $otherField) == $otherValue;

        if (!$isRequired) {
            $this->setIsValid(true);

            return $this;
        }

        $value = $this->getValue();
        $value = is_string($value) ? trim($value, " \f\n\r\t\v\x00") : $value;

        $this->setIsValid(!($value === null || $value == [] || $value === ''));

        return $this;
    }
}
