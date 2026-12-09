<?php

/**
 * @copyright Ilch 2
 */

namespace Ilch\Validation\Validators;

use DateTime;

/**
 * Date validation class.
 *
 * Accepts an optional format as first parameter and optional named range
 * limits, e.g. date:Y-m-d,min=2020-01-01,max=2030-01-01.
 */
class Date extends Base
{
    /**
     * Default error key for this validator.
     *
     * @var string
     */
    protected $errorKey = 'validation.errors.date.mustBeDate';

    /**
     * Runs the validation.
     *
     * @return self
     */
    public function run(): Date
    {
        $format = $this->getParameter(0) ?? 'Y-m-d';

        $min = null;
        $max = null;

        foreach ($this->getParameters() ?? [] as $parameter) {
            if (!is_string($parameter)) {
                continue;
            }

            if (str_starts_with($parameter, 'min=')) {
                $min = substr($parameter, 4);
            } elseif (str_starts_with($parameter, 'max=')) {
                $max = substr($parameter, 4);
            }
        }

        $value = $this->getValue();

        if (!is_string($value) || !validateDate($value, $format)) {
            $this->setErrorParameters([$format]);
            $this->setIsValid(false);

            return $this;
        }

        $date = DateTime::createFromFormat($format, $value);

        if ($min !== null && $min !== '') {
            $minDate = DateTime::createFromFormat($format, $min);
            if ($minDate !== false && $date < $minDate) {
                $this->setErrorKey('validation.errors.date.tooEarly');
                $this->setErrorParameters([$min]);
                $this->setIsValid(false);

                return $this;
            }
        }

        if ($max !== null && $max !== '') {
            $maxDate = DateTime::createFromFormat($format, $max);
            if ($maxDate !== false && $date > $maxDate) {
                $this->setErrorKey('validation.errors.date.tooLate');
                $this->setErrorParameters([$max]);
                $this->setIsValid(false);

                return $this;
            }
        }

        $this->setErrorParameters([$format]);
        $this->setIsValid(true);

        return $this;
    }
}
