<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Database\Relations;

use Illuminate\Database\Eloquent\Relations\MorphToMany;
use UserFrosting\Sprinkle\Core\Database\Relations\Concerns\Unique;

/**
 * A MorphToMany relationship that reduces the related members to a unique (by primary key) set.
 *
 * @see https://github.com/laravel/framework/blob/10.x/src/Illuminate/Database/Eloquent/Relations/MorphToMany.php
 *
 * @template TRelatedModel of \Illuminate\Database\Eloquent\Model
 * @template TDeclaringModel of \Illuminate\Database\Eloquent\Model
 * @template TPivotModel of \Illuminate\Database\Eloquent\Relations\Pivot = \Illuminate\Database\Eloquent\Relations\MorphPivot
 * @template TAccessor of string = 'pivot'
 *
 * @extends MorphToMany<TRelatedModel, TDeclaringModel, TPivotModel, TAccessor>
 */
class MorphToManyUnique extends MorphToMany
{
    /** @use Unique<TRelatedModel, TDeclaringModel, TPivotModel, TAccessor> */
    use Unique;
}
