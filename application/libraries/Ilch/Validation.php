<?php

/**
 * @copyright Ilch 2
 */

namespace Ilch;

use Closure;
use Ilch\Validation\Validators\Base;
use Ilch\Validation\Validators\Boolean;
use Ilch\Validation\Validators\Captcha;
use Ilch\Validation\Validators\Domain;
use Ilch\Validation\Validators\Grecaptcha;
use Ilch\Validation\Validators\Date;
use Ilch\Validation\Validators\Email;
use Ilch\Validation\Validators\In;
use Ilch\Validation\Validators\Integer;
use Ilch\Validation\Validators\Ip;
use Ilch\Validation\Validators\Max;
use Ilch\Validation\Validators\Min;
use Ilch\Validation\Validators\Numeric;
use Ilch\Validation\Validators\Required;
use Ilch\Validation\Validators\RequiredIf;
use Ilch\Validation\Validators\Same;
use Ilch\Validation\Validators\Size;
use Ilch\Validation\Validators\Timezone;
use Ilch\Validation\Validators\Unique;
use Ilch\Validation\Validators\Url;
use Ilch\Validation\Validators\Uuid;
use Ilch\Validation\Validators\Exists;
use InvalidArgumentException;
use stdClass;
use Ilch\Validation\ErrorBag;

/**
 * Validation class.
 */
class Validation
{
    /**
     * Array with all built in validators.
     *
     * @var array
     */
    protected static $builtInValidators = [
        'captcha' => Captcha::class,
        'grecaptcha' => Grecaptcha::class,
        'date' => Date::class,
        'email' => Email::class,
        'exists' => Exists::class,
        'integer' => Integer::class,
        'max' => Max::class,
        'min' => Min::class,
        'numeric' => Numeric::class,
        'required' => Required::class,
        'same' => Same::class,
        'size' => Size::class,
        'unique' => Unique::class,
        'url' => Url::class,
        'domain' => Domain::class,
        'timezone' => Timezone::class,
        'ip' => Ip::class,
        'in' => In::class,
        'boolean' => Boolean::class,
        'uuid' => Uuid::class,
        'required_if' => RequiredIf::class,
    ];

    /**
     * Validators added on runtime.
     *
     * @var array
     */
    protected static $validators = [];

    /**
     * Custom field aliases.
     *
     * @var array
     */
    protected static $customFieldAliases = [];

    /**
     * Custom field aliases.
     *
     * @var array
     */
    protected static $customErrorKeys = [];

    /**
     * User input.
     *
     * @var array
     */
    protected $input;

    /**
     * Validation rules.
     *
     * @var array
     */
    protected $rules;

    /**
     * If a parameter set of a validator fails, the remaining parameter sets of
     * that validator are skipped, while the following validators still run.
     *
     * @var bool
     */
    protected static $breakChain = true;

    /**
     * Auto run validation on creation.
     *
     * @var bool
     */
    protected static $autoRun = true;

    /**
     * Holds error messages.
     *
     * @var ErrorBag
     */
    protected $errorBag;

    /**
     * The translator instance.
     *
     * @var Translator
     */
    protected $translator;

    /**
     * Array with parsed validation rules.
     *
     * @var array
     */
    protected $validationRules = [];

    /**
     * Creates a new validation instance.
     *
     * @param array $input An array with inputs (e.g. user inputs)
     * @param array $rules An array with validation rules
     */
    private function __construct(array $input, array $rules)
    {
        $this->input = $input;
        $this->rules = $rules;
        $this->errorBag = new ErrorBag();
        $this->translator = Registry::get('translator');

        if (self::$autoRun) {
            $this->run();
        }
    }

    /**
     * Runs the validation.
     */
    public function run()
    {
        $this->parseRules();
        $this->validateRules();
    }

    /**
     * Parses the rule strings.
     */
    protected function parseRules()
    {
        foreach ($this->rules as $field => $rules) {
            foreach (explode('|', $rules) as $i => $validator) {
                if (strpos($validator, ':') === false) {
                    $this->validationRules[$field][$validator][$i] = null;

                    continue;
                }

                $validator = str_replace('\\\\', "\0\0\0_doub", $validator);
                $validator = str_replace('\\:', "\0\0\0_esc", $validator);
                $parts = explode(':', $validator);
                $parts[1] = str_replace(["\0\0\0_doub", "\0\0\0_esc"], ['\\', ':'], $parts[1]);

                $validator = $parts[0];
                $params = explode(',', $parts[1]);

                $this->validationRules[$field][$validator][$i] = null;

                foreach ($params as $param) {
                    if (empty($param) && $param !== '0') {
                        continue;
                    }

                    $this->validationRules[$field][$validator][$i][] = $param;
                }
            }
        }
    }

    /**
     * Calls the validators using the parsed validation rules.
     */
    public function validateRules()
    {
        foreach ($this->validationRules as $field => $validators) {
            foreach ($validators as $validator => $i_validator) {
                foreach ($i_validator as $parameters) {
                    $data = new stdClass();
                    $data->field = $field;
                    $data->parameters = $parameters;
                    $data->input = $this->input;

                    $data->invertResult = false;

                    $result = $this->checkResult($this->validate($validator, $data));

                    if (self::$breakChain && !$result) {
                        break;
                    }
                }
            }
        }
    }

    /**
     * Parses a validator result.
     *
     * @param Base $validator A validator instance
     *
     * @return bool
     */
    protected function checkResult(Base $validator): bool
    {
        if ($validator->isValid() === false) {
            $this->handleError($validator);
        }

        return $validator->isValid();
    }

    /**
     * Handles the processing of the error messages.
     *
     * @param Base $validator The validator instance
     */
    protected function handleError(Base $validator)
    {
        $field = $validator->getField();
        $rawField = $validator->getField();
        $errorKey = $validator->getErrorKey();
        $invertResult = $validator->getInvertResult();
        $invertErrorKey = $validator->getInvertErrorKey();
        $errorParameters = $validator->getErrorParameters();

        if (isset(self::$customFieldAliases[$field])) {
            $field = self::$customFieldAliases[$field];
        }

        if ($invertResult) {
            $errorKey = $invertErrorKey;
        }
        if (isset(self::$customErrorKeys[$field][$validator->getName()][$errorKey])) {
            $errorKey = self::$customErrorKeys[$field][$validator->getName()][$errorKey];
        }

        $translatorParameters = [];

        foreach ($errorParameters as $errorParameter) {
            $translatorParameters[] = $this->getTranslator()->trans($errorParameter);
        }

        array_unshift($translatorParameters, $errorKey, $this->getTranslator()->trans($field));

        $errorMessage = call_user_func_array([$this->getTranslator(), 'trans'], $translatorParameters);

        $this->getErrorBag()->addError($rawField, $errorMessage);
    }

    /**
     * Performs a validation.
     *
     * @param string $validator An alias of an existing validator, optionally
     *        prefixed with NOT to invert the result
     * @param stdClass $data A Data-Object with validation data
     *
     * @throws InvalidArgumentException If the validator is unknown or does
     *         not support the NOT prefix
     *
     * @return Base
     */
    protected function validate(string $validator, stdClass $data)
    {
        if (strtolower(substr($validator, 0, 3)) === 'not') {
            $validator = substr($validator, 3);
            $data->invertResult = true;
        }

        $validatorClass = $this->getValidator($validator);
        /** @var Base $validator */
        $validator = new $validatorClass($data);

        if ($data->invertResult && !$validator->hasInvertLogic()) {
            throw new InvalidArgumentException(sprintf('The validator "%s" does not support the NOT prefix', $validator->getName()));
        }

        $validator->run();

        return $validator;
    }

    /**
     * Returns an array with all errors.
     *
     * @return array An array with translated error messages
     */
    public function getErrors(): array
    {
        return $this->getErrorBag()->getErrors();
    }

    /**
     * Creates a new validation instance.
     *
     * Rules are given per field as pipe separated rule strings, e.g.
     * ['email' => 'required|email', 'age' => 'min:18']. Rule parameters are
     * comma separated and some validators also accept named options, e.g.
     * 'date:Y-m-d,min=2020-01-01'. A rule can be negated with the NOT prefix
     * if the validator supports inversion, e.g. 'NOTunique:Email,table,email'.
     *
     * @param array $input An array with inputs (e.g. user inputs)
     * @param array $rules An array with validation rules
     *
     * @throws InvalidArgumentException If a rule references an unknown validator
     *         or applies the NOT prefix to a validator without invertible
     *         logic. Thrown during create() with auto run enabled (default),
     *         otherwise during run().
     *
     * @return Validation A new Validation Object
     */
    public static function create(array $input, array $rules): Validation
    {
        return new self($input, $rules);
    }

    /**
     * Returns the validation result.
     *
     * @return bool
     */
    public function isValid(): bool
    {
        return !$this->getErrorBag()->hasErrors();
    }

    /**
     * Checks if the specified field has a validation error.
     *
     * @param string $field Field name
     *
     * @return bool
     */
    public function hasError(string $field): bool
    {
        return $this->getErrorBag()->hasError($field);
    }

    /**
     * Returns an array with all field names which have validation errors.
     *
     * @return array
     */
    public function getFieldsWithError(): array
    {
        return $this->getErrorBag()->getErrorFields();
    }

    /**
     * Adds the specified validator.
     *
     * @param string $alias An alias for this validator
     * @param object|string $validator This must be a string pointing to a valid class or a Closure
     */
    public static function addValidator(string $alias, $validator)
    {
        if (isset(self::$builtInValidators[$alias]) || isset(self::$validators[$alias])) {
            throw new InvalidArgumentException('Validator alias "' . $alias . '" is already in use.');
        }

        if (!(($validator instanceof Closure)) && (is_string($validator) && !class_exists($validator))) {
            throw new InvalidArgumentException('Validator "' . $alias . '" is not a valid class or closure');
        }

        self::$validators[$alias] = $validator;
    }

    /**
     * Gets all validators (added and builtIn combined).
     *
     * @return array All Validators known at this time during runtime
     */
    public static function getValidators(): array
    {
        return self::$validators + self::$builtInValidators;
    }

    /**
     * Sets custom field aliases (instead of field name).
     *
     * @param string[] $aliases
     */
    public static function setCustomFieldAliases(array $aliases)
    {
        self::$customFieldAliases = $aliases;
    }

    /**
     * Sets custom error keys.
     *
     * @param array[] $errorKeys
     */
    public static function setCustomErrorKeys(array $errorKeys)
    {
        self::$customErrorKeys = $errorKeys;
    }

    /**
     * Returns the ErrorBag instance.
     *
     * @return ErrorBag
     */
    public function getErrorBag(): ErrorBag
    {
        return $this->errorBag;
    }

    /**
     * Returns the Translator instance.
     *
     * @return Translator
     */
    public function getTranslator(): Translator
    {
        return $this->translator;
    }

    /**
     * Set whether the remaining parameter sets of a failing validator are skipped.
     *
     * @param bool $breakChain
     */
    public static function setBreakChain(bool $breakChain)
    {
        self::$breakChain = $breakChain;
    }

    /**
     * Set the value of Auto run validation on creation.
     *
     * @param bool $autoRun
     */
    public static function setAutoRun(bool $autoRun)
    {
        self::$autoRun = $autoRun;
    }

    /**
     * @param string $name
     * @return string
     */
    private function getValidator(string $name): string
    {
        $validators = self::getValidators();
        if (!isset($validators[$name])) {
            throw new InvalidArgumentException(sprintf('No validator with name "%s" is registered', $name));
        }

        return $validators[$name];
    }
}
