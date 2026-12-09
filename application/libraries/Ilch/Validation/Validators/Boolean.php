<?php

/**
 * @copyright Ilch 2
 * @since 2.2.23
 */

namespace Ilch\Validation\Validators;

/**
 * Boolean validation class.
 * Checks if the value represents a boolean, e.g. 0/1, true/false, yes/no or on/off.
 */
class Boolean extends Base
{
    /**
     * Default error key for this validator.
     *
     * @var string
     */
    protected $errorKey = 'validation.errors.boolean.notBoolean';

    /**
     * All values accepted as boolean (lowercase).
     *
     * @var array
     */
    protected $validValues = ['0', '1', 'true', 'false', 'yes', 'no', 'on', 'off'];

    /**
     * Runs the validation.
     *
     * @return self
     */
    public function run(): Boolean
    {
        $value = $this->getValue();

        if ($value === '' || is_bool($value)) {
            $this->setIsValid(true);

            return $this;
        }

        $normalized = is_scalar($value) ? strtolower((string) $value) : null;

        $this->setIsValid($normalized !== null && in_array($normalized, $this->validValues, true));

        return $this;
    }
}
