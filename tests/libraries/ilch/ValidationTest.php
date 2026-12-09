<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch;

use InvalidArgumentException;
use PHPUnit\Ilch\TestCase;

/**
 * Tests for the validation class.
 */
class ValidationTest extends TestCase
{
    /**
     * This method is called before the first test of this test class is run.
     */
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        Registry::set('translator', new Translator());
    }

    /**
     * This method is called after the last test of this test class is run.
     */
    public static function tearDownAfterClass(): void
    {
        parent::tearDownAfterClass();
        Registry::remove('translator');
    }

    /**
     * @dataProvider dpForTestValidationWithSingleValidator
     *
     * @param array $params
     * @param bool $expected
     * @param bool $inverted
     */
    public function testValidationWithSingleValidator(array $params, bool $expected, bool $inverted)
    {
        $validation = Validation::create($params, ['testField' => ($inverted ? 'NOT' : '') . 'integer']);

        self::assertSame($expected, $validation->isValid());
        if (!$expected) {
            self::assertTrue($validation->getErrorBag()->hasError('testField'));
        }
    }

    /**
     * @return array
     */
    public static function dpForTestValidationWithSingleValidator(): array
    {
        return [
            'int'                            => ['params' => ['testField' => 5], 'expected' => true, 'inverted' => false],
            'string with only digits'        => ['params' => ['testField' => '15'], 'expected' => true, 'inverted' => false],
            'int string with prefix'         => ['params' => ['testField' => 'pre15'], 'expected' => false, 'inverted' => false],
            'string'                         => ['params' => ['testField' => 'test'], 'expected' => false, 'inverted' => false],
            'int string with postfix'        => ['params' => ['testField' => '15post'], 'expected' => false, 'inverted' => false],
            'invert int string with prefix'  => ['params' => ['testField' => 'pre15'], 'expected' => true, 'inverted' => true],
            'invert int'                     => ['params' => ['testField' => 15], 'expected' => false, 'inverted' => true],
        ];
    }

    /**
     * @dataProvider dpForTestValidationWithValidatorChainBreakingChain
     *
     * @param string $validatorRules
     * @param array $params
     * @param bool $expected
     * @param array $expectedErrors
     */
    public function testValidationWithValidatorChainWithBreakingChain(
        string $validatorRules,
        array $params,
        bool $expected,
        array $expectedErrors = []
    ) {
        $validation = Validation::create($params, ['testField' => $validatorRules]);

        self::assertSame($expected, $validation->isValid());
        if (!$expected) {
            self::assertSame($expectedErrors, $validation->getErrorBag()->getErrors());
        }
    }

    /**
     * @return array
     */
    public static function dpForTestValidationWithValidatorChainBreakingChain(): array
    {
        return [
            '2 validators chained - correct'       => [
                'validatorRules' => 'integer|max:5',
                'params'         => ['testField' => 5],
                'expected'       => true
            ],
            '3 validators chained - correct'       => [
                'validatorRules' => 'integer|min:1|max:5',
                'params'         => ['testField' => 5],
                'expected'       => true
            ],
            '3 validators chained - 2nd not valid' => [
                'validatorRules' => 'integer|min:3|max:5',
                'params'         => ['testField' => 2],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.min.numeric']
                ]
            ],
            '3 validators chained - 3rd not valid' => [
                'validatorRules' => 'integer|max:5|same:4',
                'params'         => ['testField' => 3],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.same.fieldsDontMatch']
                ]
            ],
            '3 validators chained - 2nd & 3rd not valid' => [
                'validatorRules' => 'integer|max:5|same:4',
                'params'         => ['testField' => 7],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.max.numeric', 'validation.errors.same.fieldsDontMatch']
                ]
            ],
            'duplicate validator chained - 2nd not run' => [
                'validatorRules' => 'min:5|min:3',
                'params'         => ['testField' => 2],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.min.numeric']
                ]
            ],
        ];
    }

    /**
     * @dataProvider dpForTestValidationWithValidatorChainWithoutBreakingChain
     *
     * @param string $validatorRules
     * @param array $params
     * @param bool $expected
     * @param array $expectedErrors
     */
    public function testValidationWithValidatorChainWithoutBreakingChain(
        string $validatorRules,
        array $params,
        bool $expected,
        array $expectedErrors = []
    ) {
        $this->addTearDownCallback(
            function () {
                Validation::setBreakChain(true);
            }
        );
        Validation::setBreakChain(false);

        $validation = Validation::create($params, ['testField' => $validatorRules]);

        self::assertSame($expected, $validation->isValid());
        if (!$expected) {
            self::assertSame($expectedErrors, $validation->getErrorBag()->getErrors());
        }
    }

    /**
     * @return array
     */
    public static function dpForTestValidationWithValidatorChainWithoutBreakingChain(): array
    {
        return [
            '2 validators chained - correct'       => [
                'validatorRules' => 'integer|max:5',
                'params'         => ['testField' => 5],
                'expected'       => true
            ],
            '3 validators chained - correct'       => [
                'validatorRules' => 'integer|min:1|max:5',
                'params'         => ['testField' => 5],
                'expected'       => true
            ],
            '3 validators chained - 2nd not valid' => [
                'validatorRules' => 'integer|min:3|max:5',
                'params'         => ['testField' => 2],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.min.numeric']
                ]
            ],
            '3 validators chained - 3rd not valid' => [
                'validatorRules' => 'integer|max:7|same:4',
                'params'         => ['testField' => 7],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.same.fieldsDontMatch']
                ]
            ],
        ];
    }

    /**
     * @dataProvider dpForTestValidationWithVariousValidators
     *
     * @param string $validatorRules
     * @param array $params
     * @param bool $expected
     * @param array $expectedErrors
     */
    public function testValidationWithVariousValidators(
        string $validatorRules,
        array $params,
        bool $expected,
        array $expectedErrors = []
    ) {
        $_SESSION['captcha'] = 'test';
        // Needed for Url validator
        $_SERVER['HTTP_HOST'] = '127.0.0.1';

        $this->addTearDownCallback(
            function () {
                Validation::setBreakChain(true);
            }
        );
        Validation::setBreakChain(false);

        $validation = Validation::create($params, ['testField' => $validatorRules]);

        self::assertSame($expected, $validation->isValid());
        if (!$expected) {
            self::assertSame($expectedErrors, $validation->getErrorBag()->getErrors());
        }
    }

    /**
     * @return array
     */
    public static function dpForTestValidationWithVariousValidators(): array
    {
        // Excluding the validators Grecaptcha, Integer (not inverted; already covered above), Exists and Unique.
        return [
            // Captcha validator
            'captcha validator - valid' => [
                'validatorRules' => 'captcha',
                'params'         => ['testField' => 'test'],
                'expected'       => true
            ],
            'captcha validator - not valid' => [
                'validatorRules' => 'captcha',
                'params'         => ['testField' => 'a'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.captcha.wrongCaptcha']
                ]
            ],
            // Date validator
            'date validator - valid' => [
                'validatorRules' => 'date',
                'params'         => ['testField' => '2023-04-29'],
                'expected'       => true
            ],
            'date validator changed format - valid' => [
                'validatorRules' => 'date:d.m.Y',
                'params'         => ['testField' => '29.04.2023'],
                'expected'       => true
            ],
            'date validator - not valid' => [
                'validatorRules' => 'date',
                'params'         => ['testField' => '60.04.2023'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.date.mustBeDate']
                ]
            ],
            'date validator with min and max - within range' => [
                'validatorRules' => 'date:Y-m-d,min=2020-01-01,max=2020-12-31',
                'params'         => ['testField' => '2020-08-01'],
                'expected'       => true
            ],
            'date validator with min - earlier than min' => [
                'validatorRules' => 'date:Y-m-d,min=2020-01-01',
                'params'         => ['testField' => '2019-12-31'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.date.tooEarly']
                ]
            ],
            'date validator with max - later than max' => [
                'validatorRules' => 'date:Y-m-d,max=2020-12-31',
                'params'         => ['testField' => '2021-01-01'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.date.tooLate']
                ]
            ],
            // Domain validator
            'domain validator - valid' => [
                'validatorRules' => 'domain',
                'params'         => ['testField' => 'www.ilch.de'],
                'expected'       => true
            ],
            'domain validator - not valid' => [
                'validatorRules' => 'domain',
                'params'         => ['testField' => 'ab..cc.dd'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.domain.noValidDomain']
                ]
            ],
            'domain validator - hostname option' => [
                'validatorRules' => 'domain:hostname',
                'params'         => ['testField' => 'www.ilch.de'],
                'expected'       => true
            ],
            'domain validator - hostname option rejects underscore' => [
                'validatorRules' => 'domain:hostname',
                'params'         => ['testField' => 'a_b.com'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.domain.noValidDomain']
                ]
            ],
            // Email validator
            'Email validator - empty valid' => [
                'validatorRules' => 'email',
                'params'         => ['testField' => ''],
                'expected'       => true
            ],
            'Email validator - zero string not valid' => [
                'validatorRules' => 'email',
                'params'         => ['testField' => '0'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.email.noValidEmail']
                ]
            ],
            'Required and Email validator - not valid' => [
                'validatorRules' => 'required|email',
                'params'         => ['testField' => ''],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.required.fieldIsRequired']
                ]
            ],
            'Email validator - valid' => [
                'validatorRules' => 'email',
                'params'         => ['testField' => 'test@test.test'],
                'expected'       => true
            ],
            'Email validator - not valid' => [
                'validatorRules' => 'email',
                'params'         => ['testField' => '@test.test'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.email.noValidEmail']
                ]
            ],
            // Integer validator inverted
            'integer validator - valid inverted' => [
                'validatorRules' => 'NOTinteger',
                'params'         => ['testField' => 1.5],
                'expected'       => true
            ],
            'integer validator - invalid inverted' => [
                'validatorRules' => 'NOTinteger',
                'params'         => ['testField' => 1],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.integer.dontBeInteger']
                ]
            ],
            // Max validator
            'Max validator - valid' => [
                'validatorRules' => 'max:5',
                'params'         => ['testField' => 5],
                'expected'       => true
            ],
            'Max validator - valid value as string' => [
                'validatorRules' => 'max:5',
                'params'         => ['testField' => '5'],
                'expected'       => true
            ],
            'Max validator - not valid' => [
                'validatorRules' => 'max:5',
                'params'         => ['testField' => 6],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.max.numeric']
                ]
            ],
            'Max validator - valid array' => [
                'validatorRules' => 'max:2',
                'params'         => ['testField' => [1, 3]],
                'expected'       => true
            ],
            'Max validator - valid array values as string' => [
                'validatorRules' => 'max:2',
                'params'         => ['testField' => ['1', '3']],
                'expected'       => true
            ],
            'Max validator - not valid array' => [
                'validatorRules' => 'max:2',
                'params'         => ['testField' => [0, 1, 2]],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.max.array']
                ]
            ],
            'Max validator - valid string' => [
                'validatorRules' => 'max:5,string',
                'params'         => ['testField' => 12345],
                'expected'       => true
            ],
            'Max validator - valid string value as string' => [
                'validatorRules' => 'max:5,string',
                'params'         => ['testField' => '12345'],
                'expected'       => true
            ],
            'Max validator - not valid string' => [
                'validatorRules' => 'max:5,string',
                'params'         => ['testField' => 123456],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.max.string']
                ]
            ],
            // Min validator
            'Min validator - valid' => [
                'validatorRules' => 'min:5',
                'params'         => ['testField' => 5],
                'expected'       => true
            ],
            'Min validator - valid value as string' => [
                'validatorRules' => 'min:5',
                'params'         => ['testField' => '5'],
                'expected'       => true
            ],
            'Min validator - not valid' => [
                'validatorRules' => 'min:5',
                'params'         => ['testField' => 4],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.min.numeric']
                ]
            ],
            'Min validator - valid array' => [
                'validatorRules' => 'min:2',
                'params'         => ['testField' => [1, 3]],
                'expected'       => true
            ],
            'Min validator - valid array values as string' => [
                'validatorRules' => 'min:2',
                'params'         => ['testField' => ['1', '3']],
                'expected'       => true
            ],
            'Min validator - not valid array' => [
                'validatorRules' => 'min:2',
                'params'         => ['testField' => [3]],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.min.array']
                ]
            ],
            'Min validator - valid string' => [
                'validatorRules' => 'min:5,string',
                'params'         => ['testField' => 12345],
                'expected'       => true
            ],
            'Min validator - valid string value as string' => [
                'validatorRules' => 'min:5,string',
                'params'         => ['testField' => '12345'],
                'expected'       => true
            ],
            'Min validator - not valid string' => [
                'validatorRules' => 'min:5,string',
                'params'         => ['testField' => 5678],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.min.string']
                ]
            ],
            'Min validator - extra colon parameter ignored' => [
                'validatorRules' => 'min:3:extra',
                'params'         => ['testField' => 4],
                'expected'       => true
            ],
            'Min validator - empty parameter shifted left' => [
                'validatorRules' => 'min:5,,string',
                'params'         => ['testField' => 99],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.min.string']
                ]
            ],
            // Numeric validator
            'Numeric validator - empty valid' => [
                'validatorRules' => 'numeric',
                'params'         => ['testField' => ''],
                'expected'       => true
            ],
            'Required and Numeric validator - not valid' => [
                'validatorRules' => 'required|numeric',
                'params'         => ['testField' => ''],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.required.fieldIsRequired']
                ]
            ],
            'Numeric validator - valid' => [
                'validatorRules' => 'numeric',
                'params'         => ['testField' => 1],
                'expected'       => true
            ],
            'Numeric validator - valid float' => [
                'validatorRules' => 'numeric',
                'params'         => ['testField' => 1.5],
                'expected'       => true
            ],
            'Numeric validator - valid string' => [
                'validatorRules' => 'numeric',
                'params'         => ['testField' => '1'],
                'expected'       => true
            ],
            'Numeric validator - valid float string' => [
                'validatorRules' => 'numeric',
                'params'         => ['testField' => '1.5'],
                'expected'       => true
            ],
            'Numeric validator - not valid' => [
                'validatorRules' => 'numeric',
                'params'         => ['testField' => 'a'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.numeric.mustBeNumeric']
                ]
            ],
            'Numeric validator - not valid inverted' => [
                'validatorRules' => 'NOTnumeric',
                'params'         => ['testField' => 1],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.numeric.dontBeNumeric']
                ]
            ],
            'Numeric validator - valid inverted' => [
                'validatorRules' => 'NOTnumeric',
                'params'         => ['testField' => 'a'],
                'expected'       => true
            ],
            // Required validator
            'Required validator - valid' => [
                'validatorRules' => 'required',
                'params'         => ['testField' => 'a'],
                'expected'       => true
            ],
            'Required validator - not valid' => [
                'validatorRules' => 'required',
                'params'         => ['testField' => ''],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.required.fieldIsRequired']
                ]
            ],
            'Required validator - valid numeric' => [
                'validatorRules' => 'required',
                'params'         => ['testField' => 1],
                'expected'       => true
            ],
            'Required validator - not valid inverted' => [
                'validatorRules' => 'NOTrequired',
                'params'         => ['testField' => 'a'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.required.fieldIsNotRequired']
                ]
            ],
            'Required validator - valid inverted' => [
                'validatorRules' => 'NOTrequired',
                'params'         => ['testField' => ''],
                'expected'       => true
            ],
            // Same validator
            'Same validator - valid' => [
                'validatorRules' => 'same:password',
                'params'         => ['password' => 'a', 'testField' => 'a'],
                'expected'       => true
            ],
            'Same validator - valid numeric' => [
                'validatorRules' => 'same:password',
                'params'         => ['password' => 1, 'testField' => 1],
                'expected'       => true
            ],
            'Same validator - valid mixed' => [
                'validatorRules' => 'same:password',
                'params'         => ['password' => 1, 'testField' => '1'],
                'expected'       => true
            ],
            'Same validator - strict mixed not valid' => [
                'validatorRules' => 'same:password,strict',
                'params'         => ['password' => 1, 'testField' => '1'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.same.fieldsDontMatch']
                ]
            ],
            'Same validator - not valid' => [
                'validatorRules' => 'same:password',
                'params'         => ['password' => 'a', 'testField' => 'b'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.same.fieldsDontMatch']
                ]
            ],
            'Same validator - valid inverted' => [
                'validatorRules' => 'NOTsame:password',
                'params'         => ['password' => 'a', 'testField' => 'b'],
                'expected'       => true
            ],
            'Same validator - not valid inverted' => [
                'validatorRules' => 'NOTsame:password',
                'params'         => ['password' => 'a', 'testField' => 'a'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.same.fieldsMatch']
                ]
            ],
            // Size validator
            'Size validator - valid' => [
                'validatorRules' => 'size:5',
                'params'         => ['testField' => 5],
                'expected'       => true
            ],
            'Size validator - valid value as string' => [
                'validatorRules' => 'size:5',
                'params'         => ['testField' => '5'],
                'expected'       => true
            ],
            'Size validator - not valid' => [
                'validatorRules' => 'size:5',
                'params'         => ['testField' => 4],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.size.numeric']
                ]
            ],
            'Size validator - valid array' => [
                'validatorRules' => 'size:2',
                'params'         => ['testField' => [1, 3]],
                'expected'       => true
            ],
            'Size validator - valid array values as string' => [
                'validatorRules' => 'size:2',
                'params'         => ['testField' => ['1', '3']],
                'expected'       => true
            ],
            'Size validator - not valid array too small' => [
                'validatorRules' => 'size:2',
                'params'         => ['testField' => [3]],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.size.array']
                ]
            ],
            'Size validator - not valid array too big' => [
                'validatorRules' => 'size:2',
                'params'         => ['testField' => [1, 2, 3]],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.size.array']
                ]
            ],
            'Size validator - valid string' => [
                'validatorRules' => 'size:5,string',
                'params'         => ['testField' => 12345],
                'expected'       => true
            ],
            'Size validator - valid string value as string' => [
                'validatorRules' => 'size:5,string',
                'params'         => ['testField' => '12345'],
                'expected'       => true
            ],
            'Size validator - not valid string too short' => [
                'validatorRules' => 'size:5,string',
                'params'         => ['testField' => 5678],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.size.string']
                ]
            ],
            'Size validator - not valid string too big' => [
                'validatorRules' => 'size:5,string',
                'params'         => ['testField' => 456789],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.size.string']
                ]
            ],
            // Timezone validator
            'timezone validator - valid' => [
                'validatorRules' => 'timezone',
                'params'         => ['testField' => 'Europe/Berlin'],
                'expected'       => true
            ],
            'timezone validator - not valid' => [
                'validatorRules' => 'timezone',
                'params'         => ['testField' => 'test'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.timezone.notAValidTimezone']
                ]
            ],
            'timezone validator - backwardsCompatible option' => [
                'validatorRules' => 'timezone:backwardsCompatible',
                'params'         => ['testField' => 'America/Shiprock'],
                'expected'       => true
            ],
            // Url validator
            'Url validator - empty valid' => [
                'validatorRules' => 'url',
                'params'         => ['testField' => ''],
                'expected'       => true
            ],
            'Url validator - zero string not valid' => [
                'validatorRules' => 'url',
                'params'         => ['testField' => '0'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.url.noValidUrl']
                ]
            ],
            'Required and Url validator - not valid' => [
                'validatorRules' => 'required|url',
                'params'         => ['testField' => ''],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.required.fieldIsRequired']
                ]
            ],
            'Url validator - not valid missing protocol' => [
                'validatorRules' => 'url',
                'params'         => ['testField' => 'ilch.de'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.url.noValidUrl']
                ]
            ],
            'Url validator - not valid subdomain but missing protocol' => [
                'validatorRules' => 'url',
                'params'         => ['testField' => 'www.ilch.de'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.url.noValidUrl']
                ]
            ],
            'Url validator - valid protocol' => [
                'validatorRules' => 'url',
                'params'         => ['testField' => 'https://ilch.de'],
                'expected'       => true
            ],
            'Url validator - valid protocol ftp' => [
                'validatorRules' => 'url',
                'params'         => ['testField' => 'ftp://ilch.de'],
                'expected'       => true
            ],
            'Url validator - valid subdomain protocol' => [
                'validatorRules' => 'url',
                'params'         => ['testField' => 'https://www.ilch.de'],
                'expected'       => true
            ],
            'Url validator - not valid invalid protocol' => [
                'validatorRules' => 'url',
                'params'         => ['testField' => 'invalid://www.ilch.de'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.url.noValidUrl']
                ]
            ],
            'Url validator - not valid' => [
                'validatorRules' => 'url',
                'params'         => ['testField' => '@test.test'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.url.noValidUrl']
                ]
            ],
            // Ip validator
            'Ip validator - valid ipv4' => [
                'validatorRules' => 'ip',
                'params'         => ['testField' => '127.0.0.1'],
                'expected'       => true
            ],
            'Ip validator - valid ipv6' => [
                'validatorRules' => 'ip',
                'params'         => ['testField' => '2001:db8::1'],
                'expected'       => true
            ],
            'Ip validator - empty string valid' => [
                'validatorRules' => 'ip',
                'params'         => ['testField' => ''],
                'expected'       => true
            ],
            'Ip validator - not valid' => [
                'validatorRules' => 'ip',
                'params'         => ['testField' => '999.999.999.999'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.ip.noValidIp']
                ]
            ],
            'Ip validator ipv4 only - ipv6 not valid' => [
                'validatorRules' => 'ip:ipv4',
                'params'         => ['testField' => '2001:db8::1'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.ip.noValidIp']
                ]
            ],
            // In validator
            'In validator - value in list' => [
                'validatorRules' => 'in:foo,bar',
                'params'         => ['testField' => 'foo'],
                'expected'       => true
            ],
            'In validator - empty string valid' => [
                'validatorRules' => 'in:foo,bar',
                'params'         => ['testField' => ''],
                'expected'       => true
            ],
            'In validator - integer in numeric list' => [
                'validatorRules' => 'in:1,2',
                'params'         => ['testField' => 1],
                'expected'       => true
            ],
            'In validator - value not in list' => [
                'validatorRules' => 'in:foo,bar',
                'params'         => ['testField' => 'baz'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.in.notInList']
                ]
            ],
            // Boolean validator
            'Boolean validator - valid' => [
                'validatorRules' => 'boolean',
                'params'         => ['testField' => '1'],
                'expected'       => true
            ],
            'Boolean validator - empty string valid' => [
                'validatorRules' => 'boolean',
                'params'         => ['testField' => ''],
                'expected'       => true
            ],
            'Boolean validator - not valid' => [
                'validatorRules' => 'boolean',
                'params'         => ['testField' => 'maybe'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.boolean.notBoolean']
                ]
            ],
            // Uuid validator
            'Uuid validator - valid' => [
                'validatorRules' => 'uuid',
                'params'         => ['testField' => '123e4567-e89b-42d3-a456-426614174000'],
                'expected'       => true
            ],
            'Uuid validator - empty string valid' => [
                'validatorRules' => 'uuid',
                'params'         => ['testField' => ''],
                'expected'       => true
            ],
            'Uuid validator - not valid' => [
                'validatorRules' => 'uuid',
                'params'         => ['testField' => 'not-a-uuid'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.uuid.noValidUuid']
                ]
            ],
            // RequiredIf validator
            'RequiredIf validator - condition met, value filled' => [
                'validatorRules' => 'required_if:status,on',
                'params'         => ['testField' => 'a', 'status' => 'on'],
                'expected'       => true
            ],
            'RequiredIf validator - condition not met, value empty' => [
                'validatorRules' => 'required_if:status,on',
                'params'         => ['testField' => '', 'status' => 'off'],
                'expected'       => true
            ],
            'RequiredIf validator - condition met, value empty' => [
                'validatorRules' => 'required_if:status,on',
                'params'         => ['testField' => '', 'status' => 'on'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.required.fieldIsRequired']
                ]
            ],
            'NOT RequiredIf validator - condition met, value filled' => [
                'validatorRules' => 'NOTrequired_if:status,on',
                'params'         => ['testField' => 'a', 'status' => 'on'],
                'expected'       => false,
                'expectedErrors' => [
                    'testField' => ['validation.errors.required.fieldIsNotRequired']
                ]
            ],
        ];
    }

    /**
     * @dataProvider dpForTestValidationWithNotOnNonInvertibleValidator
     *
     * @param string $validatorRules
     * @param array $params
     */
    public function testValidationWithNotOnNonInvertibleValidator(string $validatorRules, array $params)
    {
        $this->expectException(InvalidArgumentException::class);

        $validation = Validation::create($params, ['testField' => $validatorRules]);
        $validation->isValid();
    }

    /**
     * @return array
     */
    public static function dpForTestValidationWithNotOnNonInvertibleValidator(): array
    {
        return [
            'NOT domain' => [
                'validatorRules' => 'NOTdomain',
                'params'         => ['testField' => 'ab..cc.dd']
            ],
            'NOT min' => [
                'validatorRules' => 'NOTmin:3',
                'params'         => ['testField' => 2]
            ],
        ];
    }

    /**
     * Test translation
     *
     * @return void
     */
    public function testTranslation()
    {
        $this->addTearDownCallback(
            function () {
                Registry::remove('translator');
                Registry::set('translator', new Translator());
            }
        );
        $translator = new Translator();
        $translator->setTranslations(
            [
                'testField'                     => 'Das Feld',
                'validation.errors.min.numeric' => '%s muss mindestens %s betragen.'
            ]
        );
        Registry::remove('translator');
        Registry::set('translator', $translator);

        $validation = Validation::create(['testField' => '2'], ['testField' => 'integer|min:3']);

        $errorMessages = $validation->getErrorBag()->getErrorMessages();

        self::assertSame(['Das Feld muss mindestens 3 betragen.'], $errorMessages);
    }

    /**
     * Test overwriting field name translations.
     *
     * @return void
     */
    public function testCustomFieldAliases()
    {
        $this->addTearDownCallback(
            function () {
                Registry::remove('translator');
                Registry::set('translator', new Translator());
            }
        );
        $translator = new Translator();
        $translator->setTranslations(
            [
                'alias'                     => 'Alias',
                'testField'                 => 'TestField',
                'validation.errors.min.numeric' => '%s muss mindestens %s betragen.'
            ]
        );
        Registry::remove('translator');
        Registry::set('translator', $translator);

        Validation::setCustomFieldAliases([
            'testField' => 'alias',
        ]);

        $validation = Validation::create(['testField' => '2'], ['testField' => 'integer|min:3']);

        $errorMessages = $validation->getErrorBag()->getErrorMessages();

        self::assertSame(['Alias muss mindestens 3 betragen.'], $errorMessages);
    }

    /**
     * Test hasError()
     *
     * @return void
     */
    public function testHasError()
    {
        $validation = Validation::create(['testField' => '2'], ['testField' => 'integer|min:3']);
        $errorBag = $validation->getErrorBag();
        self::assertFalse($errorBag->hasError('name'));
        self::assertTrue($errorBag->hasError('testField'));
    }

//    /**
//     * Test overwriting error messages.
//     *
//     * @return void
//     */
//    public function testCustomErrorKeys()
//    {
//        Validation::setCustomErrorKeys([
//            'testField' => [
//                'min' => [
//                    'validation.errors.min.numeric' => 'validation.errors.captcha.wrongCaptcha',
//                ],
//            ],
//        ]);
//
//        $validation = Validation::create(['testField' => 2], ['testField' => 'min:3']);
//
//        $errorMessages = $validation->getErrorBag()->getErrorMessages();
//
//        self::assertSame(['validation.errors.captcha.wrongCaptcha'], $errorMessages);
//    }
}
