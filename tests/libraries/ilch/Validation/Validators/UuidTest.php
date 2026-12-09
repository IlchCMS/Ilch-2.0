<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Validation\Validators;

use PHPUnit\Ilch\TestCase;
use stdClass;

/**
 * Tests for the uuid validator
 */
class UuidTest extends TestCase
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
        $validator = new Uuid($data);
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
            'valid uuid v4' => [
                'data'              => UuidTest::createData('123e4567-e89b-42d3-a456-426614174000'),
                'expectedIsValid'   => true
            ],
            'valid uuid v1' => [
                'data'              => UuidTest::createData('123e4567-e89b-12d3-8456-426614174000'),
                'expectedIsValid'   => true
            ],
            'valid uuid (uppercase)' => [
                'data'              => UuidTest::createData('123E4567-E89B-42D3-A456-426614174000'),
                'expectedIsValid'   => true
            ],
            'valid uuid (with braces)' => [
                'data'              => UuidTest::createData('{123e4567-e89b-42d3-a456-426614174000}'),
                'expectedIsValid'   => true
            ],
            'invalid (no dashes)' => [
                'data'              => UuidTest::createData('123e4567e89b42d3a456426614174000'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.uuid.noValidUuid',
                'expectedErrorParameters' => []
            ],
            'invalid (version 6)' => [
                'data'              => UuidTest::createData('123e4567-e89b-62d3-a456-426614174000'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.uuid.noValidUuid',
                'expectedErrorParameters' => []
            ],
            'invalid (variant c)' => [
                'data'              => UuidTest::createData('123e4567-e89b-42d3-c456-426614174000'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.uuid.noValidUuid',
                'expectedErrorParameters' => []
            ],
            'invalid (non hex char)' => [
                'data'              => UuidTest::createData('123e4567-e89b-42d3-a456-42661417400g'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.uuid.noValidUuid',
                'expectedErrorParameters' => []
            ],
            'invalid (too short)' => [
                'data'              => UuidTest::createData('123e4567-e89b-42d3'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.uuid.noValidUuid',
                'expectedErrorParameters' => []
            ],
            'empty string' => [
                'data'              => UuidTest::createData(''),
                'expectedIsValid'   => true
            ],
            'null' => [
                'data'              => UuidTest::createData(null),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.uuid.noValidUuid',
                'expectedErrorParameters' => []
            ],
        ];
    }

    /**
     * Helper function for creating data object
     *
     * @param string|null $value
     * @return stdClass
     */
    private static function createData(?string $value): stdClass
    {
        $data = new stdClass();
        $data->field = 'fieldName';
        $data->parameters = null;
        $data->input = ['fieldName' => $value];
        return $data;
    }
}
