<?php

/*
 * UserFrosting Framework (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/framework
 * @copyright Copyright (c) 2013-2024 Alexander Weissman, Louis Charette, Jordan Mele
 * @license   https://github.com/userfrosting/framework/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Tests\ServicesProvider;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use ReflectionMethod;
use stdClass;
use Symfony\Component\Console\Application;
use UserFrosting\Bakery\SprinkleCommandsRepository;
use UserFrosting\ServicesProvider\FrameworkService;
use UserFrosting\Sprinkle\SprinkleManager;

class FrameworkServiceTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testLoadCommandsRejectsInvalidCommand(): void
    {
        $sprinkleManager = Mockery::mock(SprinkleManager::class);
        $container = Mockery::mock(ContainerInterface::class);
        $commandsRepository = new class($sprinkleManager, $container) extends SprinkleCommandsRepository {
            public function all(): array
            {
                return [new stdClass()];
            }
        };

        $method = new ReflectionMethod(FrameworkService::class, 'loadCommands');

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessageIsOrContains('Bakery commands must be callable or extend Symfony Console Command.');
        $method->invoke(new FrameworkService(), new Application(), $commandsRepository);
    }
}
