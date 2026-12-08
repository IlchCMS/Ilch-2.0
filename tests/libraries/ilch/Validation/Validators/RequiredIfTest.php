<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Validation\Validators;

use PHPUnit\Ilch\TestCase;
use stdClass;

/**
 * Tests for the required_if validator
 */
class RequiredIfTest extends TestCase
{
    /**
     * @dataProvider dpForTestValidator
     *
     * @param stdClass $data
     * @param bool $expectedIsValid
     * @param string $expectedErrorKey
     * @param array $expectedErrorParameters
     */
    public function testValidator(stdClass $data, bool $expectedIsValid, string $expectedErrorKey = '', array $expectedErrorParameters = [])
    {
        $validator = new RequiredIf($data);
        $validator->run();
        self::assertSame($expectedIsValid, $validator->isValid());
        if (!empty($expectedErrorKey)) {
            self::assertSame($expectedErrorKey, $validator->getErrorKey());
            self::assertSame($expectedErrorParameters, $validator->getErrorParameters());
        }
    }

    /**
     * @return array
     */
    public static function dpForTestValidator(): array
    {
        return [
            'required condition met, value filled' => [
                'data'              => RequiredIfTest::createData('a', 'status', 'on', 'on'),
                'expectedIsValid'   => true
            ],
            'required condition met, value empty' => [
                'data'              => RequiredIfTest::createData('', 'status', 'on', 'on'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.required.fieldIsRequired',
                'expectedErrorParameters' => []
            ],
            'required condition met, value null' => [
                'data'              => RequiredIfTest::createData(null, 'status', 'on', 'on'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.required.fieldIsRequired',
                'expectedErrorParameters' => []
            ],
            'required condition met, value whitespace only' => [
                'data'              => RequiredIfTest::createData('   ', 'status', 'on', 'on'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.required.fieldIsRequired',
                'expectedErrorParameters' => []
            ],
            'condition not met, value empty' => [
                'data'              => RequiredIfTest::createData('', 'status', 'on', 'off'),
                'expectedIsValid'   => true
            ],
            'condition not met (other field missing), value empty' => [
                'data'              => RequiredIfTest::createData('', 'status', 'on', null),
                'expectedIsValid'   => true
            ],
            'integer condition value, loose comparison' => [
                'data'              => RequiredIfTest::createData('', 'status', '1', 1),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.required.fieldIsRequired',
                'expectedErrorParameters' => []
            ],
            'inverted, condition met, value empty' => [
                'data'              => RequiredIfTest::createData('', 'status', 'on', 'on', true),
                'expectedIsValid'   => true
            ],
            'inverted, condition met, value filled' => [
                'data'              => RequiredIfTest::createData('a', 'status', 'on', 'on', true),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.required.fieldIsRequired',
                'expectedErrorParameters' => []
            ],
            'inverted, condition not met, value filled' => [
                'data'              => RequiredIfTest::createData('a', 'status', 'on', 'off', true),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.required.fieldIsRequired',
                'expectedErrorParameters' => []
            ],
        ];
    }

    /**
     * Helper function for creating data object
     *
     * @param mixed $value
     * @param string $otherField
     * @param string $otherParameter
     * @param mixed $otherValue
     * @param bool $invertResult
     * @return stdClass
     */
    private static function createData($value, string $otherField, string $otherParameter, $otherValue, bool $invertResult = false): stdClass
    {
        $data = new stdClass();
        $data->field = 'fieldName';
        $data->parameters = [$otherField, $otherParameter];
        $data->input = ['fieldName' => $value, $otherField => $otherValue];
        $data->invertResult = $invertResult;
        return $data;
    }
}
