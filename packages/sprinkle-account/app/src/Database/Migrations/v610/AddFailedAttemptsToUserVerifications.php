<?php

declare(strict_types=1);

/*
 * UserFrosting Account Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-account
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-account/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Account\Database\Migrations\v610;

use Illuminate\Database\Schema\Blueprint;
use UserFrosting\Sprinkle\Account\Database\Migrations\v600\UserVerificationTable;
use UserFrosting\Sprinkle\Core\Database\Migration;

/**
 * Add a failed attempt counter to user verification codes.
 */
class AddFailedAttemptsToUserVerifications extends Migration
{
    /**
     * {@inheritdoc}
     */
    public static $dependencies = [
        UserVerificationTable::class,
    ];

    /**
     * {@inheritdoc}
     */
    public function up(): void
    {
        if ($this->schema->hasTable('user_verifications') &&
            !$this->schema->hasColumn('user_verifications', 'failed_attempts')) {
            $this->schema->table('user_verifications', function (Blueprint $table) {
                $table->unsignedTinyInteger('failed_attempts')->default(0);
            });
        }
    }

    /**
     * {@inheritdoc}
     */
    public function down(): void
    {
        if ($this->schema->hasTable('user_verifications') &&
            $this->schema->hasColumn('user_verifications', 'failed_attempts')) {
            $this->schema->table('user_verifications', function (Blueprint $table) {
                $table->dropColumn('failed_attempts');
            });
        }
    }
}
