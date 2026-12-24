<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Database\Models;

use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Model as LaravelModel;
use Psr\Container\ContainerInterface;
use RuntimeException;
use UserFrosting\Sprinkle\Core\Database\Builder;
use UserFrosting\Sprinkle\Core\Database\Models\Concerns\HasRelationships;
use UserFrosting\Sprinkle\Core\Database\Models\Interfaces\MorphableModelInterface;

/**
 * Model Class.
 *
 * UserFrosting's base data model, from which all UserFrosting data classes extend.
 *
 * @mixin \Illuminate\Database\Eloquent\Builder<static>
 * @mixin \UserFrosting\Sprinkle\Core\Database\Builder
 */
abstract class Model extends LaravelModel implements MorphableModelInterface
{
    use HasRelationships;

    /**
     * @var ContainerInterface The DI container for your application.
     */
    public static ?ContainerInterface $ci = null;

    /**
     * Determine if an attribute exists on the model - even if it is null.
     *
     * @param string $key
     *
     * @return bool
     */
    public function attributeExists(string $key): bool
    {
        return array_key_exists($key, $this->attributes);
    }

    /**
     * Determines whether a model exists by checking a unique column, including checking soft-deleted records.
     *
     * @param string          $value
     * @param literal-string  $identifier
     * @param bool            $checkDeleted set to true to include soft-deleted records
     * @param int|string|null $excludeId    primary key to exclude from the lookup
     *
     * @return static|null
     */
    public static function findUnique(string $value, string $identifier, bool $checkDeleted = true, int|string|null $excludeId = null): ?static
    {
        $query = parent::query();
        $query->getQuery()->whereRaw("LOWER($identifier) = ?", [mb_strtolower($value)]);

        if ($excludeId !== null) {
            $query->whereKeyNot($excludeId);
        }

        // @phpstan-ignore-next-line hasMacro is available when $query is \Illuminate\Database\Eloquent\Builder
        if ($checkDeleted === true && (method_exists($query, 'withTrashed') || $query->hasMacro('withTrashed'))) {
            // @phpstan-ignore-next-line It's called through "hasMacro"
            $query = $query->withTrashed();
        }

        return $query->first();
    }

    /**
     * Determine if an relation exists on the model - even if it is null.
     *
     * @param string $key
     *
     * @return bool
     */
    public function relationExists(string $key): bool
    {
        return array_key_exists($key, $this->getRelations());
    }

    /**
     * Store the object in the DB, creating a new row if one doesn't already exist.
     *
     * Calls save(), then returns the id of the new record in the database.
     *
     * @return mixed the id of this object.
     */
    public function store(): mixed
    {
        $this->save();

        // Store function should always return the id of the object
        return $this->getKey();
    }

    /**
     * Overrides Laravel's base Model to return our custom _Query Builder_ object.
     *
     * @return Builder
     */
    protected function newBaseQueryBuilder()
    {
        /** @var Connection */
        $connection = static::$ci?->get(Connection::class);

        return new Builder($connection);
    }

    /**
     * Resolve a model contract to its configured Eloquent model class.
     *
     * @template TContract of object
     *
     * @param class-string<TContract> $contract
     *
     * @return class-string<LaravelModel&TContract>
     */
    protected static function resolveModelClass(string $contract): string
    {
        if (static::$ci === null) {
            throw new RuntimeException('The application container must be initialized before resolving model relationships.');
        }

        $model = static::$ci->get($contract);

        if ($model instanceof LaravelModel) {
            if (!$model instanceof $contract) {
                throw new RuntimeException("The configured model for '{$contract}' must implement that contract.");
            }

            return $model::class;
        }

        if (is_string($model) && is_subclass_of($model, LaravelModel::class) && is_a($model, $contract, true)) {
            return $model;
        }

        throw new RuntimeException("The configured model for '{$contract}' must be an Eloquent model implementing that contract.");
    }
}
