<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Validation\Validators;

use PHPUnit\Ilch\TestCase;
use stdClass;

/**
 * Tests for the boolean validator
 */
class BooleanTest extends TestCase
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
        $validator = new Boolean($data);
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
            'string 1' => [
                'data'              => BooleanTest::createData('1'),
                'expectedIsValid'   => true
            ],
            'string 0' => [
                'data'              => BooleanTest::createData('0'),
                'expectedIsValid'   => true
            ],
            'string true' => [
                'data'              => BooleanTest::createData('true'),
                'expectedIsValid'   => true
            ],
            'string TRUE (case insensitive)' => [
                'data'              => BooleanTest::createData('TRUE'),
                'expectedIsValid'   => true
            ],
            'string false' => [
                'data'              => BooleanTest::createData('false'),
                'expectedIsValid'   => true
            ],
            'string yes' => [
                'data'              => BooleanTest::createData('yes'),
                'expectedIsValid'   => true
            ],
            'string no' => [
                'data'              => BooleanTest::createData('no'),
                'expectedIsValid'   => true
            ],
            'string on' => [
                'data'              => BooleanTest::createData('on'),
                'expectedIsValid'   => true
            ],
            'string off' => [
                'data'              => BooleanTest::createData('off'),
                'expectedIsValid'   => true
            ],
            'bool true' => [
                'data'              => BooleanTest::createData(true),
                'expectedIsValid'   => true
            ],
            'bool false' => [
                'data'              => BooleanTest::createData(false),
                'expectedIsValid'   => true
            ],
            'int 1' => [
                'data'              => BooleanTest::createData(1),
                'expectedIsValid'   => true
            ],
            'empty string' => [
                'data'              => BooleanTest::createData(''),
                'expectedIsValid'   => true
            ],
            'null' => [
                'data'              => BooleanTest::createData(null),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.boolean.notBoolean',
                'expectedErrorParameters' => []
            ],
            'string 2' => [
                'data'              => BooleanTest::createData('2'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.boolean.notBoolean',
                'expectedErrorParameters' => []
            ],
            'string maybe' => [
                'data'              => BooleanTest::createData('maybe'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.boolean.notBoolean',
                'expectedErrorParameters' => []
            ],
            'array' => [
                'data'              => BooleanTest::createData(['1']),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.boolean.notBoolean',
                'expectedErrorParameters' => []
            ],
        ];
    }

    /**
     * Helper function for creating data object
     *
     * @param mixed $value
     * @return stdClass
     */
    private static function createData($value): stdClass
    {
        $data = new stdClass();
        $data->field = 'fieldName';
        $data->parameters = null;
        $data->input = ['fieldName' => $value];
        return $data;
    }
}
