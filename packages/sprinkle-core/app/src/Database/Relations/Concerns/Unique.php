<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Database\Relations\Concerns;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use LogicException;
use UnexpectedValueException;

/**
 * Enforce uniqueness for BelongsToManyUnique, MorphToManyUnique, and BelongsToManyThrough.
 *
 * @template TRelatedModel of Model
 * @template TDeclaringModel of Model
 * @template TPivotModel of Pivot = Pivot
 * @template TAccessor of string = 'pivot'
 */
trait Unique
{
    /**
     * The related tertiary model instance.
     *
     * @var Model|null
     */
    protected $tertiaryRelated = null;

    /**
     * The name to use for the tertiary relation (e.g. 'roles_via', etc).
     *
     * @var string|null
     */
    protected $tertiaryRelationName = null;

    /**
     * The foreign key to the related tertiary model instance.
     *
     * @var string|null
     */
    protected $tertiaryKey;

    /**
     * A callback to apply to the tertiary query.
     *
     * @var callable|null
     */
    protected $tertiaryCallback = null;

    /**
     * The limit to apply on the number of related models retrieved.
     *
     * @var int|null
     */
    protected $limit = null;

    /**
     * The offset to apply on the related models retrieved.
     *
     * @var int|null
     */
    protected $offset = null;

    /**
     * Alias to set the "offset" value of the query.
     *
     * @param int $value
     *
     * @return $this
     */
    public function skip($value)
    {
        return $this->offset($value);
    }

    /**
     * Set the "offset" value of the query.
     *
     * @todo Implement for 'unionOffset' as well?  (By checking the value of $this->query->getQuery()->unions)
     *
     * @see \Illuminate\Database\Query\Builder
     *
     * @param int $value
     *
     * @return $this
     */
    public function offset($value)
    {
        $this->offset = max(0, $value);

        return $this;
    }

    /**
     * Alias to set the "limit" value of the query.
     *
     * @param int $value
     *
     * @return $this
     */
    public function take($value)
    {
        return $this->limit($value);
    }

    /**
     * Set the "limit" value of the query.
     *
     * @todo Implement for 'unionLimit' as well?  (By checking the value of $this->query->getQuery()->unions)
     *
     * @see \Illuminate\Database\Query\Builder
     *
     * @param int $value
     *
     * @return $this
     */
    public function limit($value)
    {
        if ($value >= 0) {
            $this->limit = $value;
        }

        return $this;
    }

    /**
     * Add a query to load the nested tertiary models for this relationship.
     *
     * @template TTertiaryModel of Model
     *
     * @param class-string<TTertiaryModel> $tertiaryRelated
     * @param string|null                  $tertiaryRelationName
     * @param string|null                  $tertiaryKey
     * @param callable|null                $tertiaryCallback
     *
     * @return $this
     */
    public function withTertiary(
        string $tertiaryRelated,
        ?string $tertiaryRelationName = null,
        ?string $tertiaryKey = null,
        ?callable $tertiaryCallback = null
    ) {
        $tertiaryModel = new $tertiaryRelated();
        $this->tertiaryRelated = $tertiaryModel;

        // Try to guess the tertiary related key from the tertiaryRelated model.
        $this->tertiaryKey = $tertiaryKey ?? $tertiaryModel->getForeignKey();

        // Also add the tertiary key as a pivot
        $this->withPivot($this->tertiaryKey);

        $this->tertiaryRelationName = $tertiaryRelationName ?? $tertiaryModel->getTable();

        $this->tertiaryCallback = $tertiaryCallback ?? function () {
            //
        };

        return $this;
    }

    /**
     * Return the count of child models for this relationship.
     *
     * @see http://stackoverflow.com/a/29728129/2970321
     *
     * @return int
     */
    public function count()
    {
        $constrainedBuilder = clone $this->query;

        $constrainedBuilder = $constrainedBuilder->distinct();

        return $constrainedBuilder->count($this->relatedPivotKey);
    }

    /**
     * Add the constraints for a relationship count query.
     *
     * @see    \Illuminate\Database\Eloquent\Relations\Relation
     *
     * @param Builder<TRelatedModel>   $query
     * @param Builder<TDeclaringModel> $parentQuery
     *
     * @return Builder<TRelatedModel>
     */
    public function getRelationExistenceCountQuery(Builder $query, Builder $parentQuery)
    {
        $query = $this->getRelationExistenceQuery(
            $query,
            $parentQuery,
            []
        );
        $baseQuery = $query->getQuery();
        $baseQuery->aggregate = [
            'function' => 'count',
            'columns'  => [$this->relatedPivotKey],
        ];
        $baseQuery->distinct = true;
        $baseQuery->setBindings([], 'select');

        return $query;
    }

    /**
     * Match the eagerly loaded results to their parents.
     *
     * @param array<int, TDeclaringModel>                                   $models
     * @param Collection<int, TRelatedModel&object{TAccessor: TPivotModel}> $results
     * @param string                                                        $relation
     *
     * @return array<int, TDeclaringModel>
     */
    public function match(array $models, Collection $results, $relation)
    {
        // Build dictionary of parent (e.g. user) to related (e.g. permission) models
        list($dictionary, $nestedTertiaryDictionary) = $this->buildUniqueDictionary($results, $this->foreignPivotKey);

        // Once we have an array dictionary of child objects we can easily match the
        // children back to their parent using the dictionary and the keys on the
        // the parent models. Then we will return the hydrated models back out.
        foreach ($models as $model) {
            $key = $model->getKey();

            if (!is_int($key) && !is_string($key)) {
                continue;
            }

            if (isset($dictionary[$key])) {
                // Eliminate any duplicates
                $items = $this->related->newCollection($dictionary[$key])->unique();

                // If set, match up the tertiary models to the models in the related collection
                if ($nestedTertiaryDictionary !== null && isset($nestedTertiaryDictionary[$key])) {
                    $this->matchTertiaryModels($nestedTertiaryDictionary[$key], $items);
                }

                $model->setRelation($relation, $items);
            }
        }

        return $models;
    }

    /**
     * Execute the query as a "select" statement, getting all requested models
     * and matching up any tertiary models.
     *
     * @param array<array-key, mixed> $columns
     *
     * @return Collection<int, TRelatedModel&object{TAccessor: TPivotModel}>
     */
    public function get($columns = ['*'])
    {
        // Get models and condense the result set
        $models = $this->getModels($columns, true);

        // Remove the tertiary pivot key from the condensed models
        $this->unsetTertiaryPivots($models);

        return $models;
    }

    /**
     * If we are applying either a limit or offset, we'll first determine a limited/offset list of model ids
     * to select from in the final query.
     *
     * @param Builder<TRelatedModel> $query
     * @param int|null               $limit
     * @param int|null               $offset
     *
     * @return Builder<TRelatedModel>
     */
    public function getPaginatedQuery(Builder $query, $limit = null, $offset = null)
    {
        $constrainedBuilder = clone $query;

        // Since some unique models will be represented by more than one row in the database,
        // we cannot apply limit/offset directly to the query.  If we did that, we'd miss
        // some of the records that are to be coalesced into the final set of models.
        // Instead, we perform an additional query with grouping and limit/offset to determine
        // the desired set of unique model _ids_, and then constrain our final query
        // to these models with a whereIn clause.
        $relatedPivotKeyName = $this->related->getQualifiedKeyName();

        // Apply an additional scope to override any selected columns in other global scopes
        $uniqueIdScope = function ($subQuery) use ($relatedPivotKeyName) {
            $subQuery->addSelect($relatedPivotKeyName)
                     ->groupBy($relatedPivotKeyName);
        };

        $identifier = 'unique_' . spl_object_id($uniqueIdScope);

        $constrainedBuilder->withGlobalScope($identifier, $uniqueIdScope);

        if ($limit !== null) {
            $constrainedBuilder->limit($limit);
        }

        if ($offset !== null) {
            $constrainedBuilder->offset($offset);
        }

        $primaryKeyName = $this->getParent()->getKeyName();
        $modelIds = $constrainedBuilder->get()->pluck($primaryKeyName)->toArray();

        // Modify the unconstrained query to limit to these models
        $query->whereIn($relatedPivotKeyName, $modelIds);

        return $query;
    }

    /**
     * Get the full join results for this query, overriding the default getEager() method.
     * The default getEager() method would normally just call get() on this relationship.
     * This is not what we want here though, because our get() method removes records before
     * `match` has a chance to build out the substructures.
     *
     * @return Collection<int, TRelatedModel&object{TAccessor: TPivotModel}>
     */
    public function getEager()
    {
        return $this->getModels(['*'], false);
    }

    /**
     * Get the hydrated models and eager load their relations, optionally
     * condensing the set of models before performing the eager loads.
     *
     * @param array<array-key, mixed> $columns
     * @param bool                    $condenseModels
     *
     * @return Collection<int, TRelatedModel&object{TAccessor: TPivotModel}>
     */
    public function getModels($columns = ['*'], $condenseModels = true)
    {
        // First we'll add the proper select columns onto the query so it is run with
        // the proper columns. Then, we will get the results and hydrate out pivot
        // models with the result of those columns as a separate model relation.
        $queryColumns = $this->query->getQuery()->columns;
        $columns = $queryColumns !== null && $queryColumns !== [] ? [] : $columns;

        // Add any necessary pagination on the related models
        if (!is_null($this->limit) || !is_null($this->offset)) {
            $this->getPaginatedQuery($this->query, $this->limit, $this->offset);
        }

        // Apply scopes to the Eloquent\Builder instance.
        $builder = $this->query->applyScopes();

        $builder = $builder->addSelect(
            $this->shouldSelect($columns)
        );

        $models = $builder->getModels();

        // Hydrate the pivot models so we can load the via models
        $this->hydratePivotRelation($models);

        if ($condenseModels) {
            $models = $this->condenseModels($models);
        }

        // If we actually found models we will also eager load any relationships that
        // have been specified as needing to be eager loaded. This will solve the
        // n + 1 query problem for the developer and also increase performance.
        if (count($models) > 0) {
            $models = $builder->eagerLoadRelations($models);
        }

        return $this->related->newCollection($models);
    }

    /**
     * Condense the raw join query results into a set of unique models.
     *
     * Before doing this, we may optionally find any tertiary models that should be
     * set as sub-relations on these models.
     *
     * @param array<int, TRelatedModel&object{TAccessor: TPivotModel}> $models
     *
     * @return array<int, TRelatedModel&object{TAccessor: TPivotModel}>
     */
    protected function condenseModels(array $models)
    {
        // Build dictionary of tertiary models, if `withTertiary` was called
        $dictionary = null;
        if ($this->tertiaryRelated !== null) {
            $dictionary = $this->buildTertiaryDictionary($models);
        }

        // Remove duplicate models from collection
        $models = $this->related->newCollection($models)->unique();

        // If using withTertiary, use the dictionary to set the tertiary relation on each model.
        if ($dictionary !== null) {
            $this->matchTertiaryModels($dictionary, $models);
        }

        return $models->all();
    }

    /**
     * Build dictionary of related models keyed by the top-level "parent" id.
     * If there is a tertiary query set as well, then also build a two-level dictionary
     * that maps parent ids to arrays of related ids, which in turn map to arrays
     * of tertiary models corresponding to each relationship.
     *
     * @param Collection<int, TRelatedModel&object{TAccessor: TPivotModel}> $results
     * @param string                                                        $parentKey
     *
     * @return array{array<array-key, array<int, TRelatedModel&object{TAccessor: TPivotModel}>>, array<array-key, array<array-key, array<int, Model>>>|null}
     */
    protected function buildUniqueDictionary(Collection $results, string $parentKey)
    {
        // First we will build a dictionary of child models keyed by the "parent key" (foreign key
        // of the intermediate relation) so that we will easily and quickly match them to their
        // parents without having a possibly slow inner loops for every models.
        $dictionary = [];

        //Example nested dictionary:
        //[
        //    // User 1
        //    '1' => [
        //        // Permission 3
        //        '3' => [
        //            Role1,
        //            Role2
        //        ],
        //        ...
        //    ],
        //    ...
        //]
        $nestedTertiaryDictionary = null;
        $tertiaryModels = null;

        if ($this->tertiaryRelated !== null) {
            // Get all tertiary models from the result set matching any of the parent models.
            $tertiaryModels = $this->getTertiaryModels($results->all());
        }

        foreach ($results as $result) {
            $parentKeyValue = $this->getPivotModel($result)->getAttribute($parentKey);

            if (!is_int($parentKeyValue) && !is_string($parentKeyValue)) {
                throw new UnexpectedValueException('The pivot parent key must be an integer or string.');
            }

            // Set the related model in the main dictionary.
            // Note that this can end up adding duplicate models.  It's cheaper to simply
            // go back and remove the duplicates when we actually use the dictionary,
            // rather than check for duplicates on each insert.
            $dictionary[$parentKeyValue][] = $result;

            // If we're loading tertiary models, then set the keys in the nested dictionary as well.
            if ($tertiaryModels !== null) {
                $tertiaryKey = $this->tertiaryKey;
                if ($tertiaryKey === null) {
                    throw new LogicException('A tertiary key is required to match tertiary models.');
                }

                $tertiaryKeyValue = $this->getPivotModel($result)->getAttribute($tertiaryKey);

                if (!is_null($tertiaryKeyValue)) {
                    if (!is_int($tertiaryKeyValue) && !is_string($tertiaryKeyValue)) {
                        throw new UnexpectedValueException('The pivot tertiary key must be an integer or string.');
                    }

                    $tertiaryModel = $tertiaryModels->get($tertiaryKeyValue);
                    if (!$tertiaryModel instanceof Model) {
                        throw new UnexpectedValueException('The pivot references a missing tertiary model.');
                    }

                    $relatedKey = $result->getKey();
                    if (!is_int($relatedKey) && !is_string($relatedKey)) {
                        throw new UnexpectedValueException('The related model key must be an integer or string.');
                    }

                    $tertiaryModel = clone $tertiaryModel;

                    // We also transfer the pivot relation at this point, since we have already coalesced
                    // any tertiary models into the nested dictionary.
                    $this->transferPivotsToTertiary($result, $tertiaryModel);

                    $nestedTertiaryDictionary[$parentKeyValue][$relatedKey][] = $tertiaryModel;
                }
            }
        }

        return [$dictionary, $nestedTertiaryDictionary];
    }

    /**
     * Build dictionary of tertiary models keyed by the corresponding related model keys.
     *
     * @param array<int, TRelatedModel&object{TAccessor: TPivotModel}> $models
     *
     * @return array<array-key, array<int, Model>>
     */
    protected function buildTertiaryDictionary(array $models)
    {
        $dictionary = [];

        // Find the related tertiary entities (e.g. tasks) for all related models (e.g. locations)
        $tertiaryModels = $this->getTertiaryModels($models);

        // Now for each related model (e.g. location), we will build out a dictionary of their tertiary models (e.g. tasks)
        $tertiaryKey = $this->tertiaryKey;
        if ($tertiaryKey === null) {
            throw new LogicException('A tertiary key is required to build the tertiary dictionary.');
        }

        foreach ($models as $model) {
            $tertiaryKeyValue = $this->getPivotModel($model)->getAttribute($tertiaryKey);

            if (!is_null($tertiaryKeyValue)) {
                if (!is_int($tertiaryKeyValue) && !is_string($tertiaryKeyValue)) {
                    throw new UnexpectedValueException('The pivot tertiary key must be an integer or string.');
                }

                $tertiaryModel = $tertiaryModels->get($tertiaryKeyValue);
                if (!$tertiaryModel instanceof Model) {
                    throw new UnexpectedValueException('The pivot references a missing tertiary model.');
                }

                $modelKey = $model->getKey();
                if (!is_int($modelKey) && !is_string($modelKey)) {
                    throw new UnexpectedValueException('The related model key must be an integer or string.');
                }

                $tertiaryModel = clone $tertiaryModel;
                $this->transferPivotsToTertiary($model, $tertiaryModel);

                $dictionary[$modelKey][] = $tertiaryModel;
            }
        }

        return $dictionary;
    }

    /**
     * Transfer the pivot to the tertiary model.
     *
     * @param TRelatedModel&object{TAccessor: TPivotModel} $model
     * @param Model                                        $tertiaryModel
     */
    protected function transferPivotsToTertiary($model, $tertiaryModel): void
    {
        $pivot = $this->getPivotModel($model);
        $pivotAttributes = [];
        foreach ($this->pivotColumns as $column) {
            if ($column instanceof Expression) {
                continue;
            }

            $pivotAttributes[$column] = $pivot->getAttribute($column);
            $pivot->offsetUnset($column);
        }
        // Copy the related key pivot as well, but don't unset on the related model
        $pivotAttributes[$this->relatedPivotKey] = $pivot->getAttribute($this->relatedPivotKey);

        // Set the tertiary key pivot as well
        $tertiaryKey = $this->tertiaryKey;
        if ($tertiaryKey === null) {
            throw new LogicException('A tertiary key is required to transfer pivot attributes.');
        }
        $pivotAttributes[$tertiaryKey] = $tertiaryModel->getKey();

        $pivot = $this->newExistingPivot($pivotAttributes);
        $tertiaryModel->setRelation('pivot', $pivot);
    }

    /**
     * Get the tertiary models for the relationship.
     *
     * @param array<int, TRelatedModel&object{TAccessor: TPivotModel}> $models
     *
     * @return Collection<array-key, Model>
     */
    protected function getTertiaryModels(array $models)
    {
        $tertiaryClass = $this->tertiaryRelated;
        $tertiaryKey = $this->tertiaryKey;

        if ($tertiaryClass === null || $tertiaryKey === null) {
            throw new LogicException('A tertiary model and key are required to load tertiary models.');
        }

        $keys = [];
        foreach ($models as $model) {
            $key = $this->getPivotModel($model)->getAttribute($tertiaryKey);

            if ($key === null) {
                continue;
            }

            if (!is_int($key) && !is_string($key)) {
                throw new UnexpectedValueException('The pivot tertiary key must be an integer or string.');
            }

            $keys[] = $key;
        }
        $keys = array_unique($keys);

        $query = $tertiaryClass->newQuery();
        $query->getQuery()->whereIn($tertiaryClass->getQualifiedKeyName(), $keys);

        // Add any additional constraints/eager loads to the tertiary query
        $callback = $this->tertiaryCallback;
        if ($callback !== null) {
            $callback($query);
        }

        $tertiaryModels = $query
            ->get()
            ->keyBy($tertiaryClass->getKeyName());

        return $tertiaryModels;
    }

    /**
     * Match a collection of child models into a collection of parent models using a dictionary.
     *
     * @param array<array-key, array<int, Model>>                           $dictionary
     * @param Collection<int, TRelatedModel&object{TAccessor: TPivotModel}> $results
     */
    protected function matchTertiaryModels(array $dictionary, Collection $results): void
    {
        $tertiaryRelated = $this->tertiaryRelated;
        $tertiaryRelationName = $this->tertiaryRelationName;
        if ($tertiaryRelated === null || $tertiaryRelationName === null) {
            throw new LogicException('A tertiary model and relation name are required to match tertiary models.');
        }

        // Now go through and set the tertiary relation on each child model
        foreach ($results as $model) {
            $key = $model->getKey();
            if ((!is_int($key) && !is_string($key)) || !isset($dictionary[$key])) {
                continue;
            }

            $tertiaryModels = $dictionary[$key];

            $model->setRelation(
                $tertiaryRelationName,
                $tertiaryRelated->newCollection($tertiaryModels)
            );
        }
    }

    /**
     * Unset tertiary pivots on a collection or array of models.
     *
     * @param Collection<int, TRelatedModel&object{TAccessor: TPivotModel}> $models
     */
    protected function unsetTertiaryPivots(Collection $models): void
    {
        foreach ($models as $model) {
            foreach ($this->pivotColumns as $column) {
                if (!$column instanceof Expression) {
                    $this->getPivotModel($model)->offsetUnset($column);
                }
            }
        }
    }

    /**
     * @param TRelatedModel $model
     */
    protected function getPivotModel(Model $model): Pivot
    {
        $pivot = $model->getRelation($this->getPivotAccessor());

        if (!$pivot instanceof Pivot) {
            throw new LogicException('The related model does not have a pivot relation.');
        }

        return $pivot;
    }
}
