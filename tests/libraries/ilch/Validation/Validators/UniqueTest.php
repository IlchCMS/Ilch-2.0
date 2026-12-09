<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Ilch\Validation\Validators;

use InvalidArgumentException;
use PHPUnit\Ilch\DatabaseTestCase;
use PHPUnit\Ilch\PhpunitDataset;
use stdClass;

/**
 * Tests the Unique validator.
 *
 * @package ilch_phpunit
 */
class UniqueTest extends DatabaseTestCase
{
    protected static array $fixtureFiles = [__DIR__ . '/../_files/mysql_database_unique.yml'];

    protected $phpunitDataset;

    public function setUp(): void
    {
        parent::setUp();
        $this->phpunitDataset = new PhpunitDataset($this->db);
        $this->phpunitDataset->loadFromFiles(static::$fixtureFiles);
    }

    /**
     * Returns database schema sql statements to initialize database
     *
     * @return string
     */
    protected static function getSchemaSQLQueries(): string
    {
        return 'CREATE TABLE IF NOT EXISTS `[prefix]_groups` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `name` VARCHAR(255) NOT NULL,
                PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci AUTO_INCREMENT=2;';
    }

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
        $validator = new Unique($data);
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
            'unique value for name' => [
                'data'                    => UniqueTest::createData(['groups'], 'moderator'),
                'expectedIsValid'         => true
            ],
            'existing value for name ignored' => [
                'data'                    => UniqueTest::createData(['groups', 'name', 1], 'admin'),
                'expectedIsValid'         => true
            ],
            'existing value for name ignore different id' => [
                'data'                    => UniqueTest::createData(['groups', 'name', 2], 'admin'),
                'expectedIsValid'         => false,
                'expectedErrorKey'        => 'validation.errors.unique.valueExists',
                'expectedErrorParameters' => ['admin']
            ],
            'existing value for name' => [
                'data'                    => UniqueTest::createData(['groups'], 'admin'),
                'expectedIsValid'         => false,
                'expectedErrorKey'        => 'validation.errors.unique.valueExists',
                'expectedErrorParameters' => ['admin']
            ],
            'unique value for name inverted' => [
                'data'                    => UniqueTest::createData(['groups'], 'moderator', true),
                'expectedIsValid'         => false,
                'expectedErrorKey'        => 'validation.errors.unique.valueExists',
                'expectedErrorParameters' => ['moderator']
            ],
            'empty value' => [
                'data'                    => UniqueTest::createData(['groups'], ''),
                'expectedIsValid'         => true
            ],
            'empty value inverted' => [
                'data'                    => UniqueTest::createData(['groups'], '', true),
                'expectedIsValid'         => false,
                'expectedErrorKey'        => 'validation.errors.unique.valueExists',
                'expectedErrorParameters' => ['']
            ],
        ];
    }

    /**
     * Tests that an array value results in a clean validation error.
     *
     * @return void
     */
    public function testValidatorWithArrayValue()
    {
        $data = new stdClass();
        $data->field = 'name';
        $data->parameters = ['groups'];
        $data->input = ['name' => ['a']];
        $data->invertResult = false;

        $validator = new Unique($data);
        $validator->run();
        self::assertFalse($validator->isValid());
        self::assertSame('validation.errors.unique.valueExists', $validator->getErrorKey());
        self::assertSame([['a']], $validator->getErrorParameters());
    }

    /**
     * Tests that a missing table parameter fails with an InvalidArgumentException.
     *
     * @return void
     */
    public function testValidatorWithoutTableParameter()
    {
        $data = new stdClass();
        $data->field = 'name';
        $data->parameters = null;
        $data->input = ['name' => 'moderator'];
        $data->invertResult = false;

        $validator = new Unique($data);
        $this->expectException(InvalidArgumentException::class);
        $validator->run();
    }

    /**
     * Helper function for creating data object
     *
     * @param array $parameter
     * @param string|null $value
     * @param bool $invertResult
     * @return stdClass
     */
    private static function createData(array $parameter = [], ?string $value = null, bool $invertResult = false): stdClass
    {
        $data = new stdClass();
        $data->field = 'name';
        $data->parameters = $parameter;
        $data->input = ['name' => $value];
        $data->invertResult = $invertResult;
        return $data;
    }
}
