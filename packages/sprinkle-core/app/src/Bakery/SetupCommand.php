<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Bakery;

use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use UserFrosting\Sprinkle\Core\Bakery\Event\SetupCommandEvent;

/**
 * Setup wizard CLI Tools.
 * Umbrella command used to run multiple setup sub-commands at once.
 */
#[AsCommand(
    name: 'setup',
    description: 'UserFrosting Configuration Wizard',
)]
final class SetupCommand extends Command
{
    /**
     * Dependency injection.
     *
     * @param EventDispatcherInterface $eventDispatcher
     */
    public function __construct(
        protected EventDispatcherInterface $eventDispatcher
    ) {
        parent::__construct();
    }

    /**
     * {@inheritDoc}
     */
    protected function configure(): void
    {
        $list = implode(', ', $this->aggregateCommands());

        $this->setHelp('This command combine the following commands : ' . $list);
    }

    /**
     * @var string[] Commands to run
     */
    protected array $commands = [
        'setup:db',
        'setup:mail',
        'setup:env',
        'setup:uri',
    ];

    /**
     * The `setup` command.
     * UserFrosting Configuration Wizard.
     *
     * @param InputInterface  $input  Command input.
     * @param OutputInterface $output Command output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(InputInterface $input, OutputInterface $output): int
    {
        /** @var \Symfony\Component\Console\Application */
        $application = $this->getApplication();

        foreach ($this->aggregateCommands() as $commandName) {
            $command = $application->find($commandName);
            $command->run($input, $output);
        }

        return Command::SUCCESS;
    }

    /**
     * Aggregate commands to run using SetupCommandEvent.
     *
     * @return string[]
     */
    protected function aggregateCommands(): array
    {
        $event = new SetupCommandEvent($this->commands);
        $this->eventDispatcher->dispatch($event);

        return $event->getCommands();
    }
}
