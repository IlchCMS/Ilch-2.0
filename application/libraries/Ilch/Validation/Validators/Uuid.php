<?php

/**
 * @copyright Ilch 2
 * @since 2.2.23
 */

namespace Ilch\Validation\Validators;

/**
 * Uuid validation class.
 * Checks if the value is a RFC 4122 compliant UUID (version 1-5).
 */
class Uuid extends Base
{
    /**
     * Default error key for this validator.
     *
     * @var string
     */
    protected $errorKey = 'validation.errors.uuid.noValidUuid';

    /**
     * Runs the validation.
     *
     * @return self
     */
    public function run(): Uuid
    {
        $value = $this->getValue();

        if ($value === '') {
            $this->setIsValid(true);

            return $this;
        }

        if (!is_string($value)) {
            $this->setIsValid(false);

            return $this;
        }

        // Optional surrounding braces, case-insensitive hex.
        $matches = [];

        $this->setIsValid((bool) preg_match(
            '/^\{?[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[1-5][0-9a-fA-F]{3}-[89abAB][0-9a-fA-F]{3}-[0-9a-fA-F]{12}\}?$/',
            $value,
            $matches
        ));

        return $this;
    }
}
