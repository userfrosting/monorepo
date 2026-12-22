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
use UserFrosting\Sprinkle\Core\Seeder\SeedRepositoryInterface;

/**
 * seed Bakery Command
 * Perform a database seed.
 */
#[AsCommand(
    name: 'seed:list',
    description: 'List all seeds available',
    help: 'This command returns a list of seeds that can be called using the `seed` command.',
)]
class SeedListCommand
{
    /**
     * Dependency injection.
     *
     * @param SeedRepositoryInterface $seeds
     */
    public function __construct(protected SeedRepositoryInterface $seeds)
    {
    }

    /**
     * The `seed:list` command.
     * List all seeds available.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Seeds List');
        $seeds = $this->seeds->list();
        if (count($seeds) === 0) {
            $io->note('No seeds founds');
        } else {
            $io->listing($seeds);
        }

        return Command::SUCCESS;
    }
}
