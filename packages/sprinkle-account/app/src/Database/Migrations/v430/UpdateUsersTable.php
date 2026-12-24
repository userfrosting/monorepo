<?php

declare(strict_types=1);

/*
 * UserFrosting Account Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-account
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-account/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Account\Database\Migrations\v430;

use Illuminate\Database\Schema\Blueprint;
use RuntimeException;
use UserFrosting\Sprinkle\Account\Database\Migrations\v400\GroupsTable;
use UserFrosting\Sprinkle\Account\Database\Migrations\v400\UsersTable;
use UserFrosting\Sprinkle\Account\Database\Migrations\v420\AddingForeignKeys;
use UserFrosting\Sprinkle\Core\Database\Migration;

/**
 * Groups table migration
 * Changes `group_id` column properties to allow user to be created without a group.
 * Version 4.3.0.
 */
class UpdateUsersTable extends Migration
{
    /**
     * {@inheritdoc}
     */
    public static $dependencies = [
        GroupsTable::class,
        UsersTable::class,
        AddingForeignKeys::class,
    ];

    /**
     * {@inheritdoc}
     */
    public function up(): void
    {
        if ($this->schema->hasTable('users')) {
            $this->schema->table('users', function (Blueprint $table) {
                $table->unsignedInteger('group_id')->default(null)->comment('The id of the user group.')->nullable()->change();
            });
        }
    }

    /**
     * {@inheritdoc}
     */
    public function down(): void
    {
        $connection = $this->schema->getConnection();

        // Get the ID of the first available group.
        $groupId = $connection->table('groups')->orderBy('id')->value('id');

        // Get all users without a group.
        $usersWithoutGroup = $connection->table('users')->whereNull('group_id');

        // If there are users without a group, assign them to the first available group.
        if ($usersWithoutGroup->exists()) {
            if ($groupId === null) {
                throw new RuntimeException('Cannot restore non-null user group IDs without at least one group.');
            }

            $usersWithoutGroup->update(['group_id' => $groupId]);
        }

        // If no group ID was found, default to 1 for new users.
        $groupId ??= 1;

        $this->schema->table('users', function (Blueprint $table) use ($groupId) {
            $table->unsignedInteger('group_id')->default($groupId)->comment('The id of the user group.')->nullable(false)->change();
        });
    }
}
