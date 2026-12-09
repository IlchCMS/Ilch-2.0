<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Validation\Validators;

use PHPUnit\Ilch\TestCase;
use stdClass;

/**
 * Tests for the in validator
 */
class InTest extends TestCase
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
        $validator = new In($data);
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
            'value in list' => [
                'data'              => InTest::createData('foo', ['foo', 'bar']),
                'expectedIsValid'   => true
            ],
            'value not in list' => [
                'data'              => InTest::createData('baz', ['foo', 'bar']),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.in.notInList',
                'expectedErrorParameters' => ['foo, bar']
            ],
            'single value list' => [
                'data'              => InTest::createData('only', ['only']),
                'expectedIsValid'   => true
            ],
            'integer value in list of numeric strings' => [
                'data'              => InTest::createData(1, ['1', '2']),
                'expectedIsValid'   => true
            ],
            'integer value not in list of numeric strings' => [
                'data'              => InTest::createData(3, ['1', '2']),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.in.notInList',
                'expectedErrorParameters' => ['1, 2']
            ],
            'empty string' => [
                'data'              => InTest::createData(''),
                'expectedIsValid'   => true
            ],
            'null' => [
                'data'              => InTest::createData(null),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.in.notInList',
                'expectedErrorParameters' => ['foo, bar']
            ],
            'array value' => [
                'data'              => InTest::createData(['foo']),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.in.notInList',
                'expectedErrorParameters' => ['foo, bar']
            ],
            'no parameters given' => [
                'data'              => InTest::createData('foo', null),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.in.notInList',
                'expectedErrorParameters' => ['']
            ],
        ];
    }

    /**
     * Helper function for creating data object
     *
     * @param mixed $value
     * @param array|null $parameters
     * @return stdClass
     */
    private static function createData($value, ?array $parameters = ['foo', 'bar']): stdClass
    {
        $data = new stdClass();
        $data->field = 'fieldName';
        $data->parameters = $parameters;
        $data->input = ['fieldName' => $value];
        return $data;
    }
}
