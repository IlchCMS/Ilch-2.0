<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Validation\Validators;

use PHPUnit\Ilch\TestCase;
use stdClass;

/**
 * Tests for the ip validator
 */
class IpTest extends TestCase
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
        $validator = new Ip($data);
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
            'valid ipv4' => [
                'data'              => IpTest::createData('127.0.0.1'),
                'expectedIsValid'   => true
            ],
            'valid ipv4 (private range)' => [
                'data'              => IpTest::createData('192.168.1.100'),
                'expectedIsValid'   => true
            ],
            'valid ipv6' => [
                'data'              => IpTest::createData('2001:db8::1'),
                'expectedIsValid'   => true
            ],
            'invalid (out of range)' => [
                'data'              => IpTest::createData('999.999.999.999'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.ip.noValidIp',
                'expectedErrorParameters' => []
            ],
            'invalid (letters)' => [
                'data'              => IpTest::createData('not-an-ip'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.ip.noValidIp',
                'expectedErrorParameters' => []
            ],
            'invalid (leading zeros)' => [
                'data'              => IpTest::createData('01.2.3.4'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.ip.noValidIp',
                'expectedErrorParameters' => []
            ],
            'empty string' => [
                'data'              => IpTest::createData(''),
                'expectedIsValid'   => true
            ],
            'null' => [
                'data'              => IpTest::createData(null),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.ip.noValidIp',
                'expectedErrorParameters' => []
            ],
            'ipv4 only, valid ipv4' => [
                'data'              => IpTest::createData('192.168.1.1', 'ipv4'),
                'expectedIsValid'   => true
            ],
            'ipv4 only, invalid ipv6' => [
                'data'              => IpTest::createData('2001:db8::1', 'ipv4'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.ip.noValidIp',
                'expectedErrorParameters' => []
            ],
            'ipv6 only, valid ipv6' => [
                'data'              => IpTest::createData('2001:db8::1', 'ipv6'),
                'expectedIsValid'   => true
            ],
            'ipv6 only, invalid ipv4' => [
                'data'              => IpTest::createData('192.168.1.1', 'ipv6'),
                'expectedIsValid'   => false,
                'expectedErrorKey'  => 'validation.errors.ip.noValidIp',
                'expectedErrorParameters' => []
            ],
        ];
    }

    /**
     * Helper function for creating data object
     *
     * @param string|null $value
     * @param string|null $parameter
     * @return stdClass
     */
    private static function createData(?string $value, ?string $parameter = null): stdClass
    {
        $data = new stdClass();
        $data->field = 'fieldName';
        $data->parameters = $parameter === null ? null : [$parameter];
        $data->input = ['fieldName' => $value];
        return $data;
    }
}
