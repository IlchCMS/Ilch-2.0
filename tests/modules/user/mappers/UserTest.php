<?php

/**
 * @copyright Ilch 2
 * @package ilch_phpunit
 */

namespace Modules\User\Mappers;

require APPLICATION_PATH . '/modules/user/config/config.php';

use PHPUnit\Ilch\DatabaseTestCase;
use PHPUnit\Ilch\PhpunitDataset;
use Modules\Admin\Config\Config as AdminConfig;
use Modules\User\Config\Config as ModuleConfig;
use Modules\User\Mappers\User as UserMapper;
use Modules\User\Mappers\Group as GroupMapper;
use Modules\User\Models\User as UserModel;
use Ilch\Date as IlchDate;

/**
 * Tests the user mapper class.
 *
 * @package ilch_phpunit
 */
class UserTest extends DatabaseTestCase
{
    /**
     * @var UserMapper
     */
    protected User $out;

    protected static array $fixtureFiles = [__DIR__ . '/../_files/mysql_database.yml'];

    protected PhpunitDataset $phpunitDataset;

    public function setUp(): void
    {
        parent::setUp();
        $this->phpunitDataset = new PhpunitDataset($this->db);
        $this->phpunitDataset->loadFromFiles(static::$fixtureFiles);
        $this->out = new UserMapper();
    }

    /**
     * Tests that getUserById() returns the correct user model.
     */
    public function testGetUserById()
    {
        $user = $this->out->getUserById(1);

        self::assertNotNull($user);
        self::assertInstanceOf(UserModel::class, $user);
        self::assertEquals(1, $user->getId());
        self::assertEquals('Testuser1', $user->getName());
        self::assertEquals('hash', $user->getPassword());
        self::assertEquals('testuser1@host.de', $user->getEmail());
        self::assertEquals(1, $user->getConfirmed());
        self::assertEquals('123', $user->getConfirmedCode());
        self::assertEquals('static/img/noavatar.jpg', $user->getAvatar());
        self::assertEquals(
            (new IlchDate('2014-01-01 12:12:12'))->getTimestamp(),
            $user->getDateCreated()->getTimestamp()
        );
        self::assertEquals(
            (new IlchDate('2014-01-01 12:12:12'))->getTimestamp(),
            $user->getDateConfirmed()->getTimestamp()
        );
    }

    /**
     * Tests that getUserById() returns the groups of the user.
     */
    public function testGetUserByIdWithGroups()
    {
        $user = $this->out->getUserById(1);

        self::assertNotNull($user);

        $groups = $user->getGroups();
        self::assertCount(2, $groups);
        self::assertArrayHasKey(1, $groups);
        self::assertArrayHasKey(3, $groups);
        self::assertEquals('Admin', $groups[1]->getName());
        self::assertEquals('Moderator', $groups[3]->getName());
    }

    /**
     * Tests that getUserById() returns null for a non-existent id.
     */
    public function testGetUserByIdNotFound()
    {
        self::assertNull($this->out->getUserById(9999));
    }

    /**
     * Tests that getUserByName() returns the correct user model.
     */
    public function testGetUserByName()
    {
        $user = $this->out->getUserByName('Testuser2');

        self::assertNotNull($user);
        self::assertEquals(2, $user->getId());
        self::assertEquals('Testuser2', $user->getName());
    }

    /**
     * Tests that getUserByName() returns null for an unknown name.
     */
    public function testGetUserByNameNotFound()
    {
        self::assertNull($this->out->getUserByName('UnknownUser'));
    }

    /**
     * Tests that getUserByEmail() returns the correct user model.
     */
    public function testGetUserByEmail()
    {
        $user = $this->out->getUserByEmail('admin@admin.admin');

        self::assertNotNull($user);
        self::assertEquals(3, $user->getId());
        self::assertEquals('admin', $user->getName());
    }

    /**
     * Tests that getUserByEmail() returns null for an unknown email.
     */
    public function testGetUserByEmailNotFound()
    {
        self::assertNull($this->out->getUserByEmail('unknown@host.de'));
    }

    /**
     * Tests that getUserByIds() returns the users keyed by their id.
     */
    public function testGetUserByIds()
    {
        $users = $this->out->getUserByIds([1, 3]);

        self::assertCount(2, $users);
        self::assertArrayHasKey(1, $users);
        self::assertArrayHasKey(3, $users);
        self::assertEquals('Testuser1', $users[1]->getName());
        self::assertEquals('admin', $users[3]->getName());
    }

    /**
     * Tests that getUserByIds() filters duplicates, invalid and unknown ids.
     */
    public function testGetUserByIdsFiltersInvalidIds()
    {
        $users = $this->out->getUserByIds([1, 1, 0, -5, 9999]);

        self::assertCount(1, $users);
        self::assertArrayHasKey(1, $users);
    }

    /**
     * Tests that getUserByIds() returns an empty array when no valid id is given.
     */
    public function testGetUserByIdsEmpty()
    {
        self::assertSame([], $this->out->getUserByIds([]));
        self::assertSame([], $this->out->getUserByIds([0]));
    }

    /**
     * Tests that getUserBySelector() returns the correct user model.
     */
    public function testGetUserBySelector()
    {
        $user = $this->out->getUserBySelector('selector1');

        self::assertNotNull($user);
        self::assertEquals(1, $user->getId());
        self::assertEquals('selector1', $user->getSelector());
    }

    /**
     * Tests that getUserBySelector() returns null for an unknown selector.
     */
    public function testGetUserBySelectorNotFound()
    {
        self::assertNull($this->out->getUserBySelector('does-not-exist'));
    }

    /**
     * Tests that getUserListByGroupId() returns the users of the group.
     */
    public function testGetUserListByGroupId()
    {
        /** @var UserModel[] $users */
        $users = $this->out->getUserListByGroupId(1, 1);

        self::assertNotEmpty($users);
        self::assertEquals(1, $users[0]->getId());
        self::assertEquals('Testuser1', $users[0]->getName());
        self::assertEquals(1, $users[0]->getConfirmed());
    }

    /**
     * Tests that getUserBySelector() returns the correct user including the expires date.
     */
    public function testGetUserBySelectorWithExpires()
    {
        $user = $this->out->getUserBySelector('selector1');

        self::assertNotNull($user);
        self::assertEquals(
            (new IlchDate('2014-01-01 12:12:12'))->getTimestamp(),
            $user->getExpires()->getTimestamp()
        );
    }

    /**
     * Tests that save() persists the expires date of a new user, which is returned unchanged when the user is reloaded.
     */
    public function testSaveWithExpiresRoundTrip()
    {
        $user = new UserModel();
        $user->setName('ExpiresUser')
            ->setPassword('hash')
            ->setEmail('expires@host.de')
            ->setDateCreated(new IlchDate('2020-01-01 10:00:00'))
            ->setExpires(new IlchDate('2020-01-02 10:00:00'));

        $userId = $this->out->save($user);

        $reloaded = $this->out->getUserById($userId);
        self::assertNotNull($reloaded);
        self::assertEquals(
            (new IlchDate('2020-01-02 10:00:00'))->getTimestamp(),
            $reloaded->getExpires()->getTimestamp()
        );
    }

    /**
     * Tests that getUserListByGroupIds() returns the users of at least one of the groups.
     */
    public function testGetUserListByGroupIds()
    {
        /** @var UserModel[] $users */
        $users = $this->out->getUserListByGroupIds([1, 3], 1);

        self::assertNotEmpty($users);
        self::assertCount(2, $users);

        self::assertEquals(1, $users[0]->getId());
        self::assertEquals('Testuser1', $users[0]->getName());
        self::assertEquals(1, $users[0]->getConfirmed());

        self::assertEquals(2, $users[1]->getId());
        self::assertEquals('Testuser2', $users[1]->getName());
        self::assertEquals(1, $users[1]->getConfirmed());
    }

    /**
     * Tests that getUserListByGroupIds() returns no users for unconfirmed users.
     */
    public function testGetUserListByGroupIdsUnconfirmed()
    {
        $users = $this->out->getUserListByGroupIds([1, 2, 3]);

        self::assertIsArray($users);
        self::assertCount(0, $users);
    }

    /**
     * Tests that getUserIdsByGroupIds() returns the ids of the users in at least one of the groups.
     */
    public function testGetUserIdsByGroupIds()
    {
        $ids = $this->out->getUserIdsByGroupIds([1, 3], 1);

        self::assertIsArray($ids);
        self::assertCount(2, $ids);

        sort($ids);
        self::assertSame([1, 2], $ids);

        // User 1 belongs to both requested groups but must only appear once (GROUP BY).
        self::assertIsInt($ids[0]);
    }

    /**
     * Tests that getUserIdsByGroupIds() returns no ids for unconfirmed users.
     */
    public function testGetUserIdsByGroupIdsUnconfirmed()
    {
        self::assertSame([], $this->out->getUserIdsByGroupIds([1, 2, 3]));
    }

    /**
     * Tests that getUserIdsByGroupIds() returns an empty array when no group id is given.
     */
    public function testGetUserIdsByGroupIdsEmpty()
    {
        self::assertSame([], $this->out->getUserIdsByGroupIds([]));
    }

    /**
     * Tests that getUserIdsByGroupIds() returns an empty array when no user matches the groups.
     */
    public function testGetUserIdsByGroupIdsUnknownGroups()
    {
        self::assertSame([], $this->out->getUserIdsByGroupIds([9999], 1));
        self::assertSame([], $this->out->getUserIdsByGroupIds([2, 9999], 1)); // guest group has no users
    }

    /**
     * Tests that getUserIdsByGroupIds() excludes unconfirmed users when filtering for confirmed ones,
     * and includes them when filtering for unconfirmed ones.
     */
    public function testGetUserIdsByGroupIdsExcludesUnconfirmed()
    {
        $groupMapper = new GroupMapper();

        $user = new UserModel();
        $user->setName('UnconfirmedUser')
            ->setPassword('hash')
            ->setEmail('unconfirmed@host.de')
            ->setDateCreated(new IlchDate('2020-01-01 10:00:00'))
            ->setDateConfirmed(new IlchDate('2020-01-01 10:00:00'))
            ->setConfirmed(0)
            ->addGroup($groupMapper->getGroupById(1));

        $userId = $this->out->save($user);
        self::assertIsInt($userId);
        self::assertGreaterThan(0, $userId);

        self::assertSame([1], $this->out->getUserIdsByGroupIds([1], 1));
        self::assertSame([$userId], $this->out->getUserIdsByGroupIds([1], 0));
    }

    /**
     * Tests that getUserIdsByGroupId() returns the ids of the users of the group.
     */
    public function testGetUserIdsByGroupId()
    {
        $ids = $this->out->getUserIdsByGroupId(1, 1);

        self::assertCount(1, $ids);
        self::assertSame([1], $ids);
    }

    /**
     * Tests that getUserIdsByGroupId() returns all users of the group.
     */
    public function testGetUserIdsByGroupIdMultiple()
    {
        $ids = $this->out->getUserIdsByGroupId(3, 1);

        sort($ids);
        self::assertSame([1, 2], $ids);
    }

    /**
     * Tests that getUserIdsByGroupId() returns no ids for unconfirmed users (default confirmed = 0).
     */
    public function testGetUserIdsByGroupIdUnconfirmed()
    {
        self::assertSame([], $this->out->getUserIdsByGroupId(1));
    }

    /**
     * Tests that getUserIdsByGroupId() returns an empty array when the group has no users.
     */
    public function testGetUserIdsByGroupIdEmpty()
    {
        self::assertSame([], $this->out->getUserIdsByGroupId(2, 1));
    }

    /**
     * Tests that getUserIdsByGroupId() returns an empty array for an unknown group.
     */
    public function testGetUserIdsByGroupIdUnknown()
    {
        self::assertSame([], $this->out->getUserIdsByGroupId(9999, 1));
    }

    /**
     * Tests that getUserList() returns all users.
     */
    public function testGetUserList()
    {
        /** @var UserModel[] $users */
        $users = $this->out->getUserList();

        self::assertCount(4, $users);
        self::assertInstanceOf(UserModel::class, $users[0]);
        self::assertEquals(1, $users[0]->getId());
        self::assertEquals('Testuser1', $users[0]->getName());
        self::assertEquals(4, $users[3]->getId());
        self::assertEquals('user', $users[3]->getName());
    }

    /**
     * Tests that getUserList() filters by the where clause.
     */
    public function testGetUserListWithWhere()
    {
        /** @var UserModel[] $users */
        $users = $this->out->getUserList(['name' => 'admin']);

        self::assertCount(1, $users);
        self::assertEquals(3, $users[0]->getId());
        self::assertEquals('admin', $users[0]->getName());
    }

    /**
     * Tests that getUserList() returns an empty array when nothing matches.
     */
    public function testGetUserListEmpty()
    {
        $users = $this->out->getUserList(['name' => 'UnknownUser']);

        self::assertIsArray($users);
        self::assertCount(0, $users);
    }

    /**
     * Tests that loadFromArray() maps an array to a user model.
     */
    public function testLoadFromArray()
    {
        $user = $this->out->loadFromArray([
            'id' => 7,
            'name' => 'ArrayUser',
            'password' => 'hash',
            'email' => 'array@host.de',
            'first_name' => 'First',
            'last_name' => 'Last',
            'gender' => 1,
            'city' => 'Berlin',
            'birthday' => '1990-01-01',
            'avatar' => '',
            'signature' => 'Signature',
            'locale' => 'en_EN',
            'opt_mail' => 1,
            'opt_comments' => 1,
            'admin_comments' => 1,
            'opt_gallery' => 1,
            'confirmed' => 0,
            'confirmed_code' => 'code',
            'selector' => 'selector7',
            'locked' => 0,
        ]);

        self::assertEquals(7, $user->getId());
        self::assertEquals('ArrayUser', $user->getName());
        self::assertEquals('hash', $user->getPassword());
        self::assertEquals('array@host.de', $user->getEmail());
        self::assertEquals('First', $user->getFirstName());
        self::assertEquals('Last', $user->getLastName());
        self::assertEquals(1, $user->getGender());
        self::assertEquals('Berlin', $user->getCity());
        self::assertEquals('1990-01-01', $user->getBirthday());
        self::assertEquals('static/img/noavatar.jpg', $user->getAvatar());
        self::assertEquals('Signature', $user->getSignature());
        self::assertEquals('en_EN', $user->getLocale());
        self::assertEquals(0, $user->getConfirmed());
        self::assertEquals('code', $user->getConfirmedCode());
        self::assertEquals('selector7', $user->getSelector());
    }

    /**
     * Tests that loadFromArray() only sets the fields that are present in the array.
     */
    public function testLoadFromArrayWithMissingFields()
    {
        $user = $this->out->loadFromArray(['id' => 5, 'name' => 'MinimalUser']);

        self::assertEquals(5, $user->getId());
        self::assertEquals('MinimalUser', $user->getName());
    }

    /**
     * Tests that save() inserts a new user and returns its id.
     */
    public function testSaveInsert()
    {
        $user = new UserModel();
        $user->setName('NewUser')
            ->setPassword('hash')
            ->setEmail('newuser@host.de')
            ->setFirstName('New')
            ->setLastName('User')
            ->setGender(0)
            ->setCity('Hamburg')
            ->setBirthday('1990-01-01')
            ->setSignature('New signature')
            ->setLocale('de_DE')
            ->setOptMail(1)
            ->setOptComments(1)
            ->setAdminComments(1)
            ->setOptGallery(1)
            ->setDateCreated(new IlchDate('2020-01-01 10:00:00'))
            ->setDateConfirmed(new IlchDate('2020-01-01 10:00:00'))
            ->setDateLastActivity(new IlchDate('2020-01-01 10:00:00'))
            ->setConfirmed(1);

        $userId = $this->out->save($user);

        self::assertIsInt($userId);
        self::assertGreaterThan(0, $userId);
        self::assertEquals(5, $this->out->getUserCount());

        $newUser = $this->out->getUserById($userId);
        self::assertNotNull($newUser);
        self::assertEquals('NewUser', $newUser->getName());
        self::assertEquals('hash', $newUser->getPassword());
        self::assertEquals('newuser@host.de', $newUser->getEmail());
        self::assertEquals('New', $newUser->getFirstName());
        self::assertEquals('User', $newUser->getLastName());
        self::assertEquals(0, $newUser->getGender());
        self::assertEquals('Hamburg', $newUser->getCity());
        self::assertEquals('New signature', $newUser->getSignature());
        self::assertEquals('de_DE', $newUser->getLocale());
        self::assertEquals(1, $newUser->getConfirmed());
        self::assertCount(0, $newUser->getGroups());
    }

    /**
     * Tests that save() inserts a user together with its groups.
     */
    public function testSaveInsertWithGroups()
    {
        $groupMapper = new GroupMapper();

        $user = new UserModel();
        $user->setName('GroupUser')
            ->setPassword('hash')
            ->setEmail('groupuser@host.de')
            ->setDateCreated(new IlchDate('2020-01-01 10:00:00'))
            ->setDateConfirmed(new IlchDate('2020-01-01 10:00:00'))
            ->addGroup($groupMapper->getGroupById(2))
            ->addGroup($groupMapper->getGroupById(3));

        $userId = $this->out->save($user);

        self::assertGreaterThan(0, $userId);

        $newUser = $this->out->getUserById($userId);
        self::assertNotNull($newUser);

        $groups = $newUser->getGroups();
        self::assertCount(2, $groups);
        self::assertArrayHasKey(2, $groups);
        self::assertArrayHasKey(3, $groups);
    }

    /**
     * Tests that save() updates an existing user when the id is set.
     */
    public function testSaveUpdate()
    {
        $user = new UserModel();
        $user->setId(1)
            ->setName('UpdatedTestuser1')
            ->setPassword('hash')
            ->setEmail('updated@host.de')
            ->setCity('Munich')
            ->setDateCreated(new IlchDate('2020-01-01 10:00:00'))
            ->setDateConfirmed(new IlchDate('2020-01-01 10:00:00'));

        $userId = $this->out->save($user);

        self::assertEquals(1, $userId);

        $updated = $this->out->getUserById(1);
        self::assertNotNull($updated);
        self::assertEquals('UpdatedTestuser1', $updated->getName());
        self::assertEquals('updated@host.de', $updated->getEmail());
        self::assertEquals('Munich', $updated->getCity());

        // The other user should be unaffected.
        $other = $this->out->getUserById(2);
        self::assertNotNull($other);
        self::assertEquals('Testuser2', $other->getName());
        self::assertEquals('testuser1@host.de', $other->getEmail());
    }

    /**
     * Tests that save() without groups does not change the existing groups of the user.
     */
    public function testSaveUpdateKeepsGroupsWhenNotSet()
    {
        $user = new UserModel();
        $user->setId(1)
            ->setName('UpdatedTestuser1')
            ->setPassword('hash')
            ->setEmail('updated@host.de')
            ->setDateCreated(new IlchDate('2020-01-01 10:00:00'))
            ->setDateConfirmed(new IlchDate('2020-01-01 10:00:00'));

        $this->out->save($user);

        $updated = $this->out->getUserById(1);
        self::assertNotNull($updated);

        $groups = $updated->getGroups();
        self::assertCount(2, $groups);
        self::assertArrayHasKey(1, $groups);
        self::assertArrayHasKey(3, $groups);
    }

    /**
     * Tests that save() replaces the existing groups of the user when new groups are set.
     */
    public function testSaveUpdateWithGroups()
    {
        $groupMapper = new GroupMapper();

        $user = new UserModel();
        $user->setId(1)
            ->setName('UpdatedTestuser1')
            ->setPassword('hash')
            ->setEmail('updated@host.de')
            ->setDateCreated(new IlchDate('2020-01-01 10:00:00'))
            ->setDateConfirmed(new IlchDate('2020-01-01 10:00:00'))
            ->addGroup($groupMapper->getGroupById(2));

        $this->out->save($user);

        $updated = $this->out->getUserById(1);
        self::assertNotNull($updated);

        $groups = $updated->getGroups();
        self::assertCount(1, $groups);
        self::assertArrayHasKey(2, $groups);
    }

    /**
     * Tests that saving a user without explicitly setting "confirmed" - like
     * the first user during installation - stores the database default value
     * 1 in the users table, so that the user is confirmed and can log in.
     *
     * This catches a mismatch between the model default and the database
     * default for the "confirmed" column (and other flag columns like
     * "locked") that the installation relies on.
     */
    public function testSaveWithoutExplicitConfirmed()
    {
        $user = new UserModel();
        $user->setName('InstallUser')
            ->setPassword('hash')
            ->setEmail('installuser@host.de')
            ->setLocale('de_DE')
            ->setDateCreated(new IlchDate('2020-01-01 10:00:00'))
            ->setDateConfirmed(new IlchDate('2020-01-01 10:00:00'));

        $userId = $this->out->save($user);

        self::assertIsInt($userId);
        self::assertGreaterThan(0, $userId);

        $confirmed = $this->db->select('confirmed')
            ->from('users')
            ->where(['id' => $userId])
            ->execute()
            ->fetchCell();

        self::assertEquals(
            1,
            $confirmed,
            'The "confirmed" value stored in the database is not 1. A user created without explicitly setting "confirmed" (e.g. the first user during installation) would not be confirmed and could not log in.'
        );

        $locked = $this->db->select('locked')
            ->from('users')
            ->where(['id' => $userId])
            ->execute()
            ->fetchCell();

        self::assertEquals(0, $locked, 'The "locked" value stored in the database is not 0.');

        $newUser = $this->out->getUserById($userId);
        self::assertNotNull($newUser);
        self::assertEquals(1, $newUser->getConfirmed(), 'The reloaded user is not confirmed.');
    }

    /**
     * Tests that getHomepage() prepends http:// to plain domains.
     */
    public function testGetHomepageAddsProtocol()
    {
        self::assertEquals('http://example.com', $this->out->getHomepage('example.com'));
    }

    /**
     * Tests that getHomepage() keeps an existing protocol.
     */
    public function testGetHomepageKeepsProtocol()
    {
        self::assertEquals('http://example.com', $this->out->getHomepage('http://example.com'));
        self::assertEquals('https://example.com', $this->out->getHomepage('https://example.com'));
    }

    /**
     * Tests that getHomepage() trims whitespace before adding the protocol.
     */
    public function testGetHomepageTrimsWhitespace()
    {
        self::assertEquals('http://example.com', $this->out->getHomepage("  \t example.com \n "));
    }

    /**
     * Tests that getAdministratorCount() returns the number of users in the administrator group.
     */
    public function testGetAdministratorCount()
    {
        self::assertEquals(1, $this->out->getAdministratorCount());
    }

    /**
     * Tests that getUserCount() returns the number of users, optionally filtered.
     */
    public function testGetUserCount()
    {
        self::assertEquals(4, $this->out->getUserCount());
        self::assertEquals(1, $this->out->getUserCount(['id' => 1]));
        self::assertEquals(0, $this->out->getUserCount(['id' => 9999]));
    }

    /**
     * Tests that searchUsers() matches names as a case-insensitive substring.
     */
    public function testSearchUsersByName()
    {
        $users = $this->out->searchUsers('testuser');

        self::assertCount(2, $users);
        self::assertEqualsCanonicalizing(
            [1, 2],
            array_map(fn (UserModel $user) => $user->getId(), $users)
        );

        $users = $this->out->searchUsers('TESTUSER');
        self::assertCount(2, $users);
    }

    /**
     * Tests that searchUsers() matches email addresses.
     */
    public function testSearchUsersByEmail()
    {
        // Testuser1 and Testuser2 share the same email address.
        $users = $this->out->searchUsers('testuser1@host.de');

        self::assertCount(2, $users);
        self::assertEqualsCanonicalizing(
            [1, 2],
            array_map(fn (UserModel $user) => $user->getId(), $users)
        );

        $users = $this->out->searchUsers('admin@admin');
        self::assertCount(1, $users);
        self::assertEquals(3, $users[0]->getId());
    }

    /**
     * Tests that searchUsers() matches first and last names.
     */
    public function testSearchUsersByFirstNameAndLastName()
    {
        $user = new UserModel();
        $user->setName('FnameSearch')
            ->setPassword('hash')
            ->setEmail('fname@host.de')
            ->setDateCreated(new IlchDate('2020-01-01 10:00:00'))
            ->setFirstName('Searchy')
            ->setLastName('Testerson');

        $userId = $this->out->save($user);

        $users = $this->out->searchUsers('searchy');
        self::assertCount(1, $users);
        self::assertEquals($userId, $users[0]->getId());

        $users = $this->out->searchUsers('testerson');
        self::assertCount(1, $users);
        self::assertEquals($userId, $users[0]->getId());

        $users = $this->out->searchUsers('fname');
        self::assertCount(1, $users);
        self::assertEquals($userId, $users[0]->getId());
    }

    /**
     * Tests that searchUsers() returns an empty array when nothing matches.
     */
    public function testSearchUsersNoMatch()
    {
        self::assertSame([], $this->out->searchUsers('nomatchxyz'));
    }

    /**
     * Tests that searchUsers() combines the search term with additional where conditions.
     */
    public function testSearchUsersWithWhereCondition()
    {
        // Testuser1 and Testuser2 are confirmed, so the term only matches
        // with that condition - and never with its negation.
        self::assertCount(2, $this->out->searchUsers('testuser', ['confirmed' => 1]));
        self::assertSame([], $this->out->searchUsers('testuser', ['confirmed' => 0]));

        // A where condition that excludes the matching users returns no results.
        self::assertSame([], $this->out->searchUsers('testuser', ['locked' => 1]));
    }

    /**
     * Tests that searchUsers() paginates the matches and sets the found rows.
     */
    public function testSearchUsersPagination()
    {
        $pagination = new \Ilch\Pagination();
        $pagination->setRowsPerPage(1);
        $pagination->setPage(1);

        $users = $this->out->searchUsers('testuser', [], $pagination);

        self::assertCount(1, $users);
        self::assertEquals(2, $pagination->getRows());

        $pagination->setPage(2);
        $users = $this->out->searchUsers('testuser', [], $pagination);

        self::assertCount(1, $users);
        self::assertEquals(2, $pagination->getRows());
    }

    /**
     * Tests that userWithIdExists() returns whether a user exists.
     */
    public function testUserWithIdExists()
    {
        self::assertTrue($this->out->userWithIdExists(1));
        self::assertFalse($this->out->userWithIdExists(9999));
    }

    /**
     * Tests that addUserToGroup() adds the user to the given group.
     */
    public function testAddUserToGroup()
    {
        $this->out->addUserToGroup(2, 1);

        $user = $this->out->getUserById(2);
        self::assertNotNull($user);

        $groups = $user->getGroups();
        self::assertCount(2, $groups);
        self::assertArrayHasKey(1, $groups);
        self::assertArrayHasKey(3, $groups);
    }

    /**
     * Tests that addUserToGroup() is idempotent and does not fail for unknown users or groups.
     */
    public function testAddUserToGroupIdempotentAndInvalid()
    {
        $this->out->addUserToGroup(1, 2);
        $this->out->addUserToGroup(1, 2); // must not create a duplicate
        $this->out->addUserToGroup(9999, 1); // unknown user
        $this->out->addUserToGroup(1, 9999); // unknown group

        $user = $this->out->getUserById(1);
        self::assertNotNull($user);

        $groups = $user->getGroups();
        self::assertCount(3, $groups);
        self::assertArrayHasKey(1, $groups);
        self::assertArrayHasKey(2, $groups);
        self::assertArrayHasKey(3, $groups);
    }

    /**
     * Tests that deleteUserToGroup() removes the user from the given group.
     */
    public function testDeleteUserToGroup()
    {
        $this->out->deleteUserToGroup(1, 3);

        $user = $this->out->getUserById(1);
        self::assertNotNull($user);

        $groups = $user->getGroups();
        self::assertCount(1, $groups);
        self::assertArrayHasKey(1, $groups);
    }

    /**
     * Tests that deleteUserToGroup() does not fail when the user is not in the group.
     */
    public function testDeleteUserToGroupNotInGroup()
    {
        $this->out->deleteUserToGroup(2, 1);

        $user = $this->out->getUserById(2);
        self::assertNotNull($user);

        $groups = $user->getGroups();
        self::assertCount(1, $groups);
        self::assertArrayHasKey(3, $groups);
    }

    /**
     * Tests that selectsdelete() marks a user by id for deletion.
     */
    public function testSelectsdelete()
    {
        $affected = $this->out->selectsdelete(1, '2020-05-05 00:00:00');

        self::assertEquals(1, $affected);

        $reloaded = $this->out->getUserById(1);
        self::assertNotNull($reloaded);
        self::assertEquals(
            (new IlchDate('2020-05-05 00:00:00'))->getTimestamp(),
            $reloaded->getSelectsDelete()->getTimestamp()
        );
    }

    /**
     * Tests that selectsdelete() accepts a user model.
     */
    public function testSelectsdeleteWithModel()
    {
        $user = $this->out->getUserById(2);
        self::assertNotNull($user);

        $affected = $this->out->selectsdelete($user, '2021-01-01 00:00:00');

        self::assertEquals(1, $affected);

        $selectsDelete = $this->db->select('selectsdelete')
            ->from('users')
            ->where(['id' => 2])
            ->execute()
            ->fetchCell();

        self::assertEquals('2021-01-01 00:00:00', $selectsDelete);
    }

    /**
     * Tests that selectsdelete() returns 0 for a non-existent id.
     */
    public function testSelectsdeleteNotFound()
    {
        self::assertEquals(0, $this->out->selectsdelete(9999));
    }

    /**
     * Tests that deleteselectsdelete() does not delete any user when nothing is due.
     * The branch that actually deletes a due user calls the statistic mapper and
     * requires the statistic module's tables, so it is not covered here.
     */
    public function testDeleteselectsdeleteDoesNothingWhenNothingIsDue()
    {
        self::assertTrue($this->out->deleteselectsdelete());

        self::assertEquals(4, $this->out->getUserCount());
    }

    /**
     * Tests that deleteselectsdelete() keeps users whose date is in the future.
     */
    public function testDeleteselectsdeleteKeepsUserWithFutureDate()
    {
        $this->out->selectsdelete(4, '2030-01-01 00:00:00');

        self::assertTrue($this->out->deleteselectsdelete());
        self::assertTrue($this->out->userWithIdExists(4));
    }

    /**
     * Tests that delete() removes a user by id.
     */
    public function testDelete()
    {
        $this->out->delete(1);

        self::assertNull($this->out->getUserById(1));
        self::assertFalse($this->out->userWithIdExists(1));
        self::assertEquals(3, $this->out->getUserCount());
        self::assertEquals('Testuser2', $this->out->getUserById(2)->getName());
    }

    /**
     * Tests that delete() accepts a user model.
     */
    public function testDeleteWithModel()
    {
        $user = $this->out->getUserById(3);
        self::assertNotNull($user);

        $this->out->delete($user);

        self::assertNull($this->out->getUserById(3));
        self::assertEquals(3, $this->out->getUserCount());
    }

    /**
     * Tests that delete() does not fail for a non-existent id.
     */
    public function testDeleteNotFound()
    {
        $this->out->delete(9999);

        self::assertEquals(4, $this->out->getUserCount());
    }

    /**
     * Tests that getDummyUser() returns a model with the guest group.
     */
    public function testGetDummyUser()
    {
        $dummy = $this->out->getDummyUser();

        self::assertInstanceOf(UserModel::class, $dummy);
        self::assertEquals('No longer exist', $dummy->getName());
        self::assertEquals('static/img/noavatar.jpg', $dummy->getAvatar());

        $groups = $dummy->getGroups();
        self::assertCount(1, $groups);
        self::assertEquals('Moderator', reset($groups)->getName());
    }

    /**
     * Tests that getGroupUserList() returns the members of a group ordered by name.
     */
    public function testGetGroupUserList()
    {
        $users = $this->out->getGroupUserList(3);

        self::assertCount(2, $users);
        self::assertEquals(1, $users[0]->getId());
        self::assertEquals('Testuser1', $users[0]->getName());
        self::assertEquals(2, $users[1]->getId());
        self::assertEquals('Testuser2', $users[1]->getName());
    }

    /**
     * Tests that getGroupUserList() returns an empty array for a group without members.
     */
    public function testGetGroupUserListEmptyGroup()
    {
        self::assertSame([], $this->out->getGroupUserList(2));
    }

    /**
     * Tests that getGroupUserList() filters the members by name.
     */
    public function testGetGroupUserListWithFilter()
    {
        $users = $this->out->getGroupUserList(3, '%Testuser2%');

        self::assertCount(1, $users);
        self::assertEquals(2, $users[0]->getId());
    }

    /**
     * Tests that getGroupUserList() paginates the members and reports the found rows.
     */
    public function testGetGroupUserListPaginated()
    {
        $pagination = new \Ilch\Pagination();
        $pagination->setRowsPerPage(1);

        $users = $this->out->getGroupUserList(3, '', $pagination);

        self::assertCount(1, $users);
        self::assertEquals(1, $users[0]->getId());
        self::assertEquals(2, $pagination->getRows());
        self::assertEquals(2, $pagination->getLastPage());

        $pagination->setPage(2);
        $users = $this->out->getGroupUserList(3, '', $pagination);

        self::assertCount(1, $users);
        self::assertEquals(2, $users[0]->getId());
    }

    /**
     * Tests that getGroupUserCount() returns the number of members of a group.
     */
    public function testGetGroupUserCount()
    {
        self::assertSame(2, $this->out->getGroupUserCount(3));
        self::assertSame(1, $this->out->getGroupUserCount(1));
        self::assertSame(0, $this->out->getGroupUserCount(2));
        self::assertSame(0, $this->out->getGroupUserCount(9999));
    }

    /**
     * Tests that userInGroup() reports the membership of a user.
     */
    public function testUserInGroup()
    {
        self::assertTrue($this->out->userInGroup(1, 1));
        self::assertTrue($this->out->userInGroup(1, 3));
        self::assertFalse($this->out->userInGroup(4, 1));
        self::assertFalse($this->out->userInGroup(1, 2));
    }

    /**
     * Tests that deleteUserToGroup() returns whether a membership was removed.
     */
    public function testDeleteUserToGroupReturnsBool()
    {
        self::assertTrue($this->out->deleteUserToGroup(2, 3));
        self::assertFalse($this->out->userInGroup(2, 3));

        // Removing a membership that does not exist returns false.
        self::assertFalse($this->out->deleteUserToGroup(2, 3));
        self::assertFalse($this->out->deleteUserToGroup(4, 1));
        self::assertFalse($this->out->deleteUserToGroup(9999, 3));
    }

    /**
     * Tests that searchNonGroupUsers() returns the matching users who are not
     * members of the given group.
     */
    public function testSearchNonGroupUsers()
    {
        $users = $this->out->searchNonGroupUsers('%', 3);

        self::assertCount(2, $users);
        self::assertEquals(3, $users[0]->getId());
        self::assertEquals('admin', $users[0]->getName());
        self::assertEquals(4, $users[1]->getId());
        self::assertEquals('user', $users[1]->getName());
    }

    /**
     * Tests that searchNonGroupUsers() filters the results by name.
     */
    public function testSearchNonGroupUsersWithFilter()
    {
        $users = $this->out->searchNonGroupUsers('%adm%', 3);

        self::assertCount(1, $users);
        self::assertEquals(3, $users[0]->getId());
    }

    /**
     * Returns database schema sql statements to initialize database.
     *
     * @return string
     */
    protected static function getSchemaSQLQueries(): string
    {
        $config = new ModuleConfig();
        $configAdmin = new AdminConfig();

        return $configAdmin->getInstallSql() . $config->getInstallSql();
    }
}
