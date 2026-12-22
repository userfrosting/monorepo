<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Tests\Unit\Bakery;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\EventDispatcher\ListenerProviderInterface;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use UserFrosting\Event\EventDispatcher;
use UserFrosting\Sprinkle\Core\Bakery\BakeCommand;
use UserFrosting\Sprinkle\Core\Bakery\Event\BakeCommandEvent;
use UserFrosting\Testing\ContainerStub;

class BakeCommandTest extends TestCase
{
    use MockeryPHPUnitIntegration;

    public function testBaseCommand(): void
    {
        // Setup services mock. Command will be set by BakeCommandEvent
        /** @var Mockery\MockInterface&ListenerProviderInterface */
        $listener = Mockery::mock(ListenerProviderInterface::class)
            ->shouldReceive('getListenersForEvent')->andReturn([new BakeCommandListenerStub()])
            ->getMock();
        $eventDispatcher = new EventDispatcher($listener);
        $ci = ContainerStub::create();
        $ci->set(EventDispatcherInterface::class, $eventDispatcher);
        $app = new Application();
        $ci->set(Application::class, $app);

        /** @var BakeCommand */
        $command = $ci->get(BakeCommand::class);

        // Run command
        $registeredCommand = $app->addCommand($command);
        $this->assertNotNull($registeredCommand);
        $app->addCommand(new StubCommand());
        $commandTester = new CommandTester($registeredCommand);
        $commandTester->execute([]);

        // Assert some output
        $this->assertSame(0, $commandTester->getStatusCode());
    }

    public function testHelpIncludesAggregatedCommands(): void
    {
        /** @var Mockery\MockInterface&ListenerProviderInterface */
        $listener = Mockery::mock(ListenerProviderInterface::class)
            ->shouldReceive('getListenersForEvent')->andReturn([new BakeCommandListenerStub()])
            ->getMock();
        $ci = ContainerStub::create();
        $ci->set(EventDispatcherInterface::class, new EventDispatcher($listener));
        $ci->set(Application::class, new Application());

        /** @var BakeCommand */
        $command = $ci->get(BakeCommand::class);

        $this->assertSame('This command combine the following commands : stub', $command->getHelp());
    }

    public function testOneCommandFails(): void
    {
        // Setup services mock. Command will be set by BakeCommandEvent
        /** @var Mockery\MockInterface&ListenerProviderInterface */
        $listener = Mockery::mock(ListenerProviderInterface::class)
            ->shouldReceive('getListenersForEvent')->andReturn([new BakeCommandListenerStubFail()])
            ->getMock();
        $eventDispatcher = new EventDispatcher($listener);
        $ci = ContainerStub::create();
        $ci->set(EventDispatcherInterface::class, $eventDispatcher);
        $app = new Application();
        $ci->set(Application::class, $app);

        /** @var BakeCommand */
        $command = $ci->get(BakeCommand::class);

        // Run command
        $registeredCommand = $app->addCommand($command);
        $this->assertNotNull($registeredCommand);
        $app->addCommand(new StubFailCommand());
        $commandTester = new CommandTester($registeredCommand);
        $commandTester->execute([]);

        // Assert some output
        $this->assertSame(1, $commandTester->getStatusCode());
    }

    public function testCoreSetupCommandsAreAggregatedBeforeDiagnostics(): void
    {
        $listener = new BakeCommandListenerCaptureStub();
        /** @var Mockery\MockInterface&ListenerProviderInterface */
        $provider = Mockery::mock(ListenerProviderInterface::class)
            ->shouldReceive('getListenersForEvent')->andReturn([$listener])
            ->getMock();
        $eventDispatcher = new EventDispatcher($provider);
        $ci = ContainerStub::create();
        $ci->set(EventDispatcherInterface::class, $eventDispatcher);
        $app = new Application();
        $ci->set(Application::class, $app);

        /** @var BakeCommand */
        $command = $ci->get(BakeCommand::class);

        $registeredCommand = $app->addCommand($command);
        $this->assertNotNull($registeredCommand);
        $app->addCommand(new StubCommand());
        $commandTester = new CommandTester($registeredCommand);
        $commandTester->execute([]);

        $this->assertSame(0, $commandTester->getStatusCode());
        $this->assertSame(['setup:db', 'setup:mail', 'setup:csrf-secret', 'setup:uri'], array_slice($listener->commands, 0, 4));
        $this->assertSame('debug', $listener->commands[4]);
        $this->assertContains('clean', $listener->commands);
    }
}

class BakeCommandListenerStub
{
    public function __invoke(BakeCommandEvent $event): void
    {
        $event->setCommands(['stub']);
    }
}

class BakeCommandListenerStubFail
{
    public function __invoke(BakeCommandEvent $event): void
    {
        $event->setCommands(['fail']);
    }
}

class BakeCommandListenerCaptureStub
{
    /** @var string[] */
    public array $commands = [];

    public function __invoke(BakeCommandEvent $event): void
    {
        $this->commands = $event->getCommands();
        $event->setCommands(['stub']);
    }
}

class StubCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('stub');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return self::SUCCESS;
    }
}

class StubFailCommand extends Command
{
    protected function configure(): void
    {
        $this->setName('fail');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        return self::FAILURE;
    }
}
