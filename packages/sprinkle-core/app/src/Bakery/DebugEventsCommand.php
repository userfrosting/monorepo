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

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Event\SprinkleListenerProvider;

/**
 * debug:events CLI tool.
 *
 * Command that list all registered event listener for each events.
 */
#[AsCommand(
    name: 'debug:events',
    description: 'List all currently registered events listener for each events.'
)]
final class DebugEventsCommand
{
    /**
     * Dependency injection.
     *
     * @param SprinkleListenerProvider $provider
     */
    public function __construct(protected SprinkleListenerProvider $provider)
    {
    }

    /**
     * The `debug:events` command.
     * List all currently registered events listener for each events.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Registered Event Listeners');

        $allListeners = $this->provider->getRegisteredListeners();
        foreach ($allListeners as $event => $listeners) {
            $io->writeln("<info>> $event</info>");
            $io->listing($listeners);
        }

        return Command::SUCCESS;
    }
}
