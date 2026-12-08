<?php

/**
 * @copyright Ilch 2
 * @since 2.2.23
 */

namespace Ilch\Validation\Validators;

/**
 * In validation class.
 * Checks if the value is one of the given parameters, e.g. in:foo,bar,baz.
 */
class In extends Base
{
    /**
     * Default error key for this validator.
     *
     * @var string
     */
    protected $errorKey = 'validation.errors.in.notInList';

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
    public function run(): In
    {
        $allowed = $this->getParameters() ?? [];

        $this->setErrorParameters([implode(', ', $allowed)]);

        $value = $this->getValue();

        if ($value === '') {
            $this->setIsValid(true);

            return $this;
        }

        // An array or null value cannot be one of the given values.
        if (is_array($value) || $value === null) {
            $this->setIsValid(false);

            return $this;
        }

        $this->setIsValid(in_array((string) $value, $allowed, true));

        return $this;
    }
}
