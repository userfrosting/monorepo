<?php

declare(strict_types=1);

/*
 * UserFrosting Account Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-account
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-account/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Account\Database\Models\Interfaces;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use UserFrosting\Sprinkle\Core\Database\Models\Interfaces\MorphableModelInterface;
use UserFrosting\Sprinkle\Core\Database\Models\Model;

/**
 * Role Model Interface.
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<\Illuminate\Database\Eloquent\Model&static>
 * @mixin \Illuminate\Database\Eloquent\Model
 * @mixin \UserFrosting\Sprinkle\Core\Database\Models\Model
 *
 * @phpstan-require-extends \Illuminate\Database\Eloquent\Model
 *
 * @method static               \Illuminate\Database\Eloquent\Builder<*> withTrashed()
 * @method array<string, mixed> getPreDeleteAttributes()
 *
 * @property int                                        $id
 * @property string                                     $slug
 * @property string                                     $name
 * @property string                                     $description
 * @property \DateTimeImmutable|null                    $deleted_at
 * @property Collection<int, UserInterface&Model>       $users
 * @property Collection<int, PermissionInterface&Model> $permissions
 *
 * @method        Builder<Model&static> forUser(int|UserInterface $user)
 * @method static Builder<Model&static> forUser(int|UserInterface $user)
 */
interface RoleInterface extends MorphableModelInterface
{
    /**
     * Get a list of permissions assigned to this role.
     *
     * @return BelongsToMany<*, *, *, *>
     */
    public function permissions(): BelongsToMany;

    /**
     * Get a list of users who have this role.
     *
     * @return BelongsToMany<*, *, *, *>
     */
    public function users(): BelongsToMany;
}
