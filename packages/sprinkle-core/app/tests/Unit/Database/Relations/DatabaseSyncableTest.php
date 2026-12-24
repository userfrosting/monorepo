<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Tests\Unit;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use UserFrosting\Sprinkle\Core\Database\Builder;
use UserFrosting\Sprinkle\Core\Database\Relations\HasManySyncable;

/**
 * Tests the HasManySyncable relation.
 */
class DatabaseSyncableTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    /**
     * @param mixed[] $list
     */
    #[DataProvider('syncMethodHasManyListProvider')]
    public function testSyncMethod(array $list): void
    {
        // Simulate fetching of current relationships (1,2,3)
        $unscopedBuilder = Mockery::mock(EloquentBuilder::class);
        $query = Mockery::mock(Builder::class);

        // Test deletions of items removed from relationship (1)
        $query->shouldReceive('whereIn')->once()->with('id', [1])->andReturnSelf();
        $unscopedBuilder->shouldReceive('delete')->once()->andReturn(1);

        // Test updates to existing items in relationship (2,3)
        $query->shouldReceive('where')->once()->with('id', 2)->andReturnSelf();
        $unscopedBuilder->shouldReceive('update')->once()->with(['id' => 2, 'species' => 'Tyto'])->andReturn(1);
        $query->shouldReceive('where')->once()->with('id', 3)->andReturnSelf();
        $unscopedBuilder->shouldReceive('update')->once()->with(['id' => 3, 'species' => 'Megascops'])->andReturn(1);
        $unscopedBuilder->shouldReceive('getQuery')->times(3)->andReturn($query);

        // Set up and simulate base expectations for arguments to relationship.
        $related = Mockery::mock(Model::class);
        $related->shouldReceive('getKeyName')->once()->andReturn('id'); // Simulate determination of related key from builder
        $related->shouldReceive('newQueryWithoutScopes')->times(3)->andReturn($unscopedBuilder);

        $builder = Mockery::mock(EloquentBuilder::class);
        $builder->shouldReceive('whereNotNull')->with('table.foreign_key')->once();
        $builder->shouldReceive('where')->with('table.foreign_key', '=', 1)->once();
        $builder->shouldReceive('pluck')->once()->with('id')->andReturn(new Collection([1, 2, 3]));
        $builder->shouldReceive('getModel')->once()->andReturn($related);

        $parent = Mockery::mock(Model::class);
        $parent->shouldReceive('getAttribute')->with('id')->times(2)->andReturn(1);

        $relation = new HasManySyncable($builder, $parent, 'table.foreign_key', 'id');

        // Test creation of new items ('x')
        $model = $this->expectCreatedModel($related, [
            'id' => 'x',
        ]);
        $model->shouldReceive('getAttribute')->with('id')->once()->andReturn('x');

        $this->assertEquals(['created' => ['x'], 'deleted' => [1], 'updated' => [2, 3]], $relation->sync($list));
    }

    /**
     * @param mixed[] $list
     */
    #[DataProvider('syncMethodHasManyListProvider')]
    public function testSyncMethodWithForceCreate(array $list): void
    {
        // Simulate fetching of current relationships (1,2,3)
        $unscopedBuilder = Mockery::mock(EloquentBuilder::class);
        $query = Mockery::mock(Builder::class);

        // Test deletions of items removed from relationship (1)
        $query->shouldReceive('whereIn')->once()->with('id', [1])->andReturnSelf();
        $unscopedBuilder->shouldReceive('delete')->once()->andReturn(1);

        // Test updates to existing items in relationship (2,3)
        $query->shouldReceive('where')->once()->with('id', 2)->andReturnSelf();
        $unscopedBuilder->shouldReceive('update')->once()->with(['id' => 2, 'species' => 'Tyto'])->andReturn(1);
        $query->shouldReceive('where')->once()->with('id', 3)->andReturnSelf();
        $unscopedBuilder->shouldReceive('update')->once()->with(['id' => 3, 'species' => 'Megascops'])->andReturn(1);
        $unscopedBuilder->shouldReceive('getQuery')->times(3)->andReturn($query);

        // Set up and simulate base expectations for arguments to relationship.
        $related = Mockery::mock(Model::class);
        $related->shouldReceive('getKeyName')->once()->andReturn('id'); // Simulate determination of related key from builder
        $related->shouldReceive('newQueryWithoutScopes')->times(3)->andReturn($unscopedBuilder);

        $builder = Mockery::mock(EloquentBuilder::class);
        $builder->shouldReceive('whereNotNull')->with('table.foreign_key')->once();
        $builder->shouldReceive('where')->with('table.foreign_key', '=', 1)->once();
        $builder->shouldReceive('pluck')->once()->with('id')->andReturn(new Collection([1, 2, 3]));
        $builder->shouldReceive('getModel')->once()->andReturn($related);

        $parent = Mockery::mock(Model::class);
        $parent->shouldReceive('getAttribute')->with('id')->times(2)->andReturn(1);

        $relation = new HasManySyncable($builder, $parent, 'table.foreign_key', 'id');

        // Test creation of new items ('x')
        $model = $this->expectForceCreatedModel($related, [
            'id'          => 'x',
            'foreign_key' => 1,
        ]);
        $model->shouldReceive('getAttribute')->with('id')->once()->andReturn('x');

        $this->assertEquals(['created' => ['x'], 'deleted' => [1], 'updated' => [2, 3]], $relation->sync($list, forceCreate: true));
    }

    /**
     * @return mixed[]
     **/
    public static function syncMethodHasManyListProvider(): array
    {
        return [
            // First test set
            [
                // First argument
                [
                    [
                        'id'      => 2,
                        'species' => 'Tyto',
                    ],
                    [
                        'id'      => 3,
                        'species' => 'Megascops',
                    ],
                    [
                        'id' => 'x',
                    ],
                ],
            ],
            // Additional test sets here
        ];
    }

    /**
     * @param Model&\Mockery\MockInterface $related
     * @param ?mixed[]                     $attributes
     *
     * @return Model&\Mockery\MockInterface
     */
    protected function expectNewModel(Model $related, ?array $attributes = null): Model
    {
        $related->shouldReceive('newInstance')
                ->with($attributes)
                ->once()
                ->andReturn($model = Mockery::mock(Model::class));

        $model->shouldReceive('setAttribute')->with('foreign_key', 1)->once()->andReturn($model);

        return $model;
    }

    /**
     * @param Model&\Mockery\MockInterface $relation
     * @param mixed[]                      $attributes
     *
     * @return Model&\Mockery\MockInterface
     */
    protected function expectCreatedModel(Model $relation, ?array $attributes): Model
    {
        $model = $this->expectNewModel($relation, $attributes);
        $model->shouldReceive('save')->once()->andReturn($model);

        return $model;
    }

    /**
     * @param Model&\Mockery\MockInterface $relation
     * @param mixed[]                      $attributes
     *
     * @return Model&\Mockery\MockInterface
     */
    protected function expectForceCreatedModel(Model $relation, ?array $attributes): Model
    {
        $relation->shouldReceive('forceCreate')
                ->with($attributes)
                ->once()
                ->andReturn($model = Mockery::mock(Model::class));

        return $model;
    }
}
