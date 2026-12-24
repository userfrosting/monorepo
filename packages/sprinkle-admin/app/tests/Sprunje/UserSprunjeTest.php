<?php

declare(strict_types=1);

/*
 * UserFrosting Admin Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-admin
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-admin/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Admin\Tests\Sprunje;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\Sequence;
use UserFrosting\Sprinkle\Account\Database\Models\Activity;
use UserFrosting\Sprinkle\Account\Database\Models\Group;
use UserFrosting\Sprinkle\Account\Database\Models\User;
use UserFrosting\Sprinkle\Account\Log\AccountActivityTypes;
use UserFrosting\Sprinkle\Account\Log\ActivityTypeRegistryInterface;
use UserFrosting\Sprinkle\Admin\Log\AdminAccountActivityTypes;
use UserFrosting\Sprinkle\Admin\Sprunje\UserSprunje;
use UserFrosting\Sprinkle\Admin\Tests\AdminTestCase;
use UserFrosting\Sprinkle\Core\Testing\RefreshDatabase;

/**
 * Tests a UserSprunje.
 */
class UserSprunjeTest extends AdminTestCase
{
    use RefreshDatabase;

    /** @var EloquentCollection<int, User> */
    protected EloquentCollection $users;

    public function setUp(): void
    {
        parent::setUp();

        // Set database up.
        $this->refreshDatabase();
        $this->createData();
    }

    protected function createData(): void
    {
        // @phpstan-ignore-next-line
        $this->users = User::factory()
                ->count(3)
                ->sequence(fn ($sequence) => [
                    'first_name' => 'First ' . $sequence->index,
                    'last_name'  => 'Name ' . $sequence->index,
                ])
                ->state(new Sequence(
                    ['flag_enabled' => 1, 'flag_verified' => 1],
                    ['flag_enabled' => 0, 'flag_verified' => 1],
                    ['flag_enabled' => 1, 'flag_verified' => 0],
                ))
                ->has(
                    Activity::factory()
                        ->count(2)
                        ->sequence(fn ($sequence) => [
                            'description' => "Description #{$sequence->index}",
                            'occurred_at' => new \DateTime("2022-05-13 +{$sequence->index} day"),
                        ])
                )
                ->create();
    }

    public function testBaseSprunje(): void
    {
        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);
        $data = $sprunje->getArray();

        $this->assertEquals(3, $data['count']);
        $this->assertEquals(3, $data['count_filtered']);
        $this->assertCount(3, $data['rows']); // @phpstan-ignore-line
        $this->assertNotNull($data['rows'][0]['last_activity']); // @phpstan-ignore-line
        $this->assertEquals([
            'status' => [
                ['value' => 'active', 'text' => 'Active'],
                ['value' => 'unactivated', 'text' => 'Unactivated'],
                ['value' => 'disabled', 'text' => 'Disabled'],
            ]
        ], $data['listable']);
    }

    public function testGetArrayRejectsNonMorphContextRelations(): void
    {
        $sprunje = new TestableUserSprunje(
            new User(),
            new Activity(),
            $this->getService(ActivityTypeRegistryInterface::class),
            $this->getService(\UserFrosting\I18n\Translator::class),
        );

        $this->expectException(\LogicException::class);
        $sprunje->withTrashedRelation(new \stdClass(), 'context');
    }

    public function testLastActivityHasComposedDescription(): void
    {
        /** @var User */
        $user = $this->users[0]; // @phpstan-ignore-line
        Activity::factory()->create([
            'user_id'      => $user->id,
            'subject_type' => $user->getMorphClass(),
            'subject_id'   => $user->id,
            'type'         => AccountActivityTypes::CREATE->value,
            'occurred_at'  => new \DateTime('2023-05-15'),
            'description'  => 'Legacy description',
        ]);

        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);
        $data = $sprunje->getArray();

        $activityDescription = null;
        foreach ($data['rows'] as $row) {
            if (!is_array($row) || ($row['id'] ?? null) !== $user->id) {
                continue;
            }

            $lastActivity = $row['last_activity'] ?? null;
            if (is_array($lastActivity)) {
                $activityDescription = $lastActivity['description'] ?? null;
            }
        }

        $this->assertSame('User <strong>First 0 Name 0</strong> created', $activityDescription);
    }

    public function testLastActivityDescriptionIncludesTrashedContextAndSubject(): void
    {
        /** @var User */
        $user = $this->users[0]; // @phpstan-ignore-line
        $subject = User::factory()->create();
        $group = Group::factory()->create();
        $this->assertInstanceOf(User::class, $subject);
        $this->assertInstanceOf(Group::class, $group);

        Activity::factory()->create([
            'user_id'      => $user->id,
            'subject_type' => $subject->getMorphClass(),
            'subject_id'   => $subject->id,
            'context_type' => $group->getMorphClass(),
            'context_id'   => $group->id,
            'type'         => AdminAccountActivityTypes::ADD_TO_GROUP->value,
            'occurred_at'  => new \DateTime('2023-05-15'),
        ]);
        $subject->delete();
        $group->delete();

        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);
        $data = $sprunje->getArray();

        $activityDescription = null;
        foreach ($data['rows'] as $row) {
            if (!is_array($row) || ($row['id'] ?? null) !== $user->id) {
                continue;
            }

            $lastActivity = $row['last_activity'] ?? null;
            if (is_array($lastActivity)) {
                $activityDescription = $lastActivity['description'] ?? null;
            }
        }

        $this->assertSame(
            'User <strong>Deleted User</strong> added to group <strong>Deleted Group</strong>',
            $activityDescription
        );
    }

    public function testLastActivityCompositionSkipsUsersWithoutActivities(): void
    {
        $user = User::factory()->create([
            'user_name' => 'no_activity',
        ]);
        $this->assertInstanceOf(User::class, $user);

        $userModel = new class() extends User {
            public function getLastActivityAttribute(): ?Activity
            {
                if ($this->user_name === 'invalid_activity_id') {
                    $activity = new Activity();
                    $activity->setAttribute('id', null);

                    return $activity;
                }

                return parent::getLastActivityAttribute();
            }
        };
        $invalidActivityUser = User::factory()->create([
            'user_name'  => 'invalid_activity_id',
            'first_name' => 'Invalid',
            'last_name'  => 'Activity',
            'email'      => 'invalid-activity@example.com',
        ]);
        $this->assertInstanceOf(User::class, $invalidActivityUser);

        $sprunje = new UserSprunje(
            $userModel,
            new Activity(),
            $this->getService(ActivityTypeRegistryInterface::class),
            $this->getService(\UserFrosting\I18n\Translator::class),
        );
        $rows = $sprunje->getArray()['rows'];

        $inactiveRow = null;
        $invalidActivityRow = null;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            if (($row['id'] ?? null) === $user->getKey()) {
                $inactiveRow = $row;
            }
            if (($row['id'] ?? null) === $invalidActivityUser->getKey()) {
                $invalidActivityRow = $row;
            }
        }

        $this->assertIsArray($inactiveRow);
        $this->assertNull($inactiveRow['last_activity']);
        $this->assertIsArray($invalidActivityRow);
        $this->assertNull($invalidActivityRow['last_activity']['id']);
    }

    public function testLastActivityCompositionReturnsEarlyWhenNoActivitiesExist(): void
    {
        Activity::query()->delete();

        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);
        $data = $sprunje->getArray();

        $this->assertCount(3, $data['rows']);
        foreach ($data['rows'] as $row) {
            $this->assertIsArray($row);
            $this->assertNull($row['last_activity'] ?? null);
        }
    }

    public function testWithPagination(): void
    {
        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);
        $sprunje->setOptions([
            'size' => 1,
            'page' => 1, // First page is 0, so second row will be displayed.
        ]);
        $data = $sprunje->getArray();

        $this->assertEquals(3, $data['count']);
        $this->assertEquals(3, $data['count_filtered']);
        $this->assertCount(1, $data['rows']); // @phpstan-ignore-line
    }

    public function testForFilterName(): void
    {
        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);
        $sprunje->setOptions([
            'filters' => ['name' => $this->users[0]->email], // @phpstan-ignore-line
        ]);
        $data = $sprunje->getArray();

        $this->assertEquals(3, $data['count']);
        $this->assertEquals(1, $data['count_filtered']);
        $this->assertCount(1, $data['rows']); // @phpstan-ignore-line

        // Filter by name
        $sprunje->setOptions([
            'filters' => ['name' => $this->users[0]->first_name], // @phpstan-ignore-line
        ]);
        $this->assertEquals(1, $sprunje->getArray()['count_filtered']);

        // Filter by last name
        $sprunje->setOptions([
            'filters' => ['name' => 'Name '], // @phpstan-ignore-line
        ]);
        $this->assertEquals(3, $sprunje->getArray()['count_filtered']);
    }

    public function testForFilterLastActivity(): void
    {
        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);
        $sprunje->setOptions([
            'filters' => ['last_activity' => 'Description #1'], // @phpstan-ignore-line
        ]);
        $data = $sprunje->getArray();

        $this->assertEquals(3, $data['count']);
        $this->assertEquals(1, $data['count_filtered']);
        $this->assertCount(1, $data['rows']); // @phpstan-ignore-line
        $this->assertEquals($this->users[0]->id, $data['rows'][0]['id']); // @phpstan-ignore-line
    }

    public function testForFilterStatus(): void
    {
        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);

        // Filter by disabled
        $sprunje->setOptions([
            'filters' => ['status' => 'disabled'],
        ]);
        $data = $sprunje->getArray();
        $this->assertEquals(3, $data['count']);
        $this->assertEquals(1, $data['count_filtered']);
        $this->assertCount(1, $data['rows']); // @phpstan-ignore-line
        $this->assertEquals(2, $data['rows'][0]['id']); // @phpstan-ignore-line

        // Filter by unactivated
        $sprunje->setOptions([
            'filters' => ['status' => 'unactivated'],
        ]);
        $data = $sprunje->getArray();
        $this->assertEquals(1, $data['count_filtered']);
        $this->assertEquals(3, $data['rows'][0]['id']); // @phpstan-ignore-line

        // Filter by active
        $sprunje->setOptions([
            'filters' => ['status' => 'active'],
        ]);
        $data = $sprunje->getArray();
        $this->assertEquals(1, $data['count_filtered']);
        $this->assertEquals(1, $data['rows'][0]['id']); // @phpstan-ignore-line
    }

    public function testForSortName(): void
    {
        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);

        $sprunje->setOptions([
            'sorts' => ['name' => 'desc'],
        ]);
        $data = $sprunje->getArray();
        $this->assertEquals(3, $data['count']);
        $this->assertEquals(3, $data['count_filtered']);
        $this->assertCount(3, $data['rows']); // @phpstan-ignore-line
        $this->assertEquals($this->users[2]->id, $data['rows'][0]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[1]->id, $data['rows'][1]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[0]->id, $data['rows'][2]['id']); // @phpstan-ignore-line

        $sprunje->setOptions([
            'sorts' => ['name' => 'asc'],
        ]);
        $data = $sprunje->getArray();
        $this->assertEquals($this->users[0]->id, $data['rows'][0]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[1]->id, $data['rows'][1]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[2]->id, $data['rows'][2]['id']); // @phpstan-ignore-line
    }

    public function testForSortStatus(): void
    {
        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);

        $sprunje->setOptions([
            'sorts' => ['status' => 'desc'],
        ]);
        $data = $sprunje->getArray();
        $this->assertEquals(3, $data['count']);
        $this->assertEquals(3, $data['count_filtered']);
        $this->assertCount(3, $data['rows']); // @phpstan-ignore-line
        $this->assertEquals($this->users[0]->id, $data['rows'][0]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[2]->id, $data['rows'][1]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[1]->id, $data['rows'][2]['id']); // @phpstan-ignore-line

        $sprunje->setOptions([
            'sorts' => ['status' => 'asc'],
        ]);
        $data = $sprunje->getArray();
        $this->assertEquals($this->users[1]->id, $data['rows'][0]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[2]->id, $data['rows'][1]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[0]->id, $data['rows'][2]['id']); // @phpstan-ignore-line
    }

    /**
     * By design, the tests users are in the same order for both 'id' and 'last_activity'.
     */
    public function testForSortLastActivity(): void
    {
        /** @var UserSprunje */
        $sprunje = $this->getService(UserSprunje::class);

        $sprunje->setOptions([
            'sorts' => ['last_activity' => 'desc'],
        ]);
        $data = $sprunje->getArray();
        $this->assertCount(3, $data['rows']); // @phpstan-ignore-line
        $this->assertEquals($this->users[2]->id, $data['rows'][0]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[1]->id, $data['rows'][1]['id']); // @phpstan-ignore-line
        $this->assertEquals($this->users[0]->id, $data['rows'][2]['id']); // @phpstan-ignore-line
    }
}

class TestableUserSprunje extends UserSprunje
{
    /** @return \Illuminate\Database\Eloquent\Relations\MorphTo<*, *> */
    public function withTrashedRelation(mixed $relation, string $name): \Illuminate\Database\Eloquent\Relations\MorphTo
    {
        return $this->withTrashedMorphTo($relation, $name);
    }
}
