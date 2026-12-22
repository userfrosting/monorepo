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
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use UserFrosting\Sprinkle\Core\Bakery\Event\AssetsBuildCommandEvent;

/**
 * Aggregate command for common used assets building commands, for integration
 * into `bake` command.
 *
 * N.B.: This command extends the Symfony Console Command class to dynamically
 * set the help message based on the aggregated commands.
 */
#[AsCommand(
    name: 'assets:build',
    description: 'Build the assets using npm and Vite',
)]
final class AssetsBuildCommand extends Command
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

        $this->setHelp("This command combine the following commands : <comment>{$list}</comment>. For more info, see <comment>https://learn.userfrosting.com/assets-vite/build-workflow</comment>.");
    }

    /**
     * The `assets:build` command.
     * Aggregate command for building assets, using the AssetsBuildCommandEvent.
     *
     * @param InputInterface  $input      Command input.
     * @param OutputInterface $output     Command output.
     * @param bool            $production Option: Create a production build (shortcut: -p)
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        InputInterface $input,
        OutputInterface $output,
        #[Option(shortcut: 'p', description: 'Create a production build')]
        bool $production = false,
    ): int {
        foreach ($this->aggregateCommands() as $commandName) {
            /** @var \Symfony\Component\Console\Application */
            $application = $this->getApplication();
            $command = $application->find($commandName);
            $result = $command->run($input, $output);

            // If the previous command fails, stop the process
            if ($result === Command::FAILURE) {
                return $result;
            }
        }

        return Command::SUCCESS;
    }

    /**
     * Aggregate commands to run using AssetsBuildCommandEvent.
     *
     * @return string[]
     */
    protected function aggregateCommands(): array
    {
        $event = new AssetsBuildCommandEvent();
        $this->eventDispatcher->dispatch($event);

        return $event->getCommands();
    }
}
