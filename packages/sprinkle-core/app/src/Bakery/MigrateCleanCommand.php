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

use Illuminate\Database\Capsule\Manager as Capsule;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Database\Migrator\Migrator;

/**
 * migrate:clean Bakery Command
 * Remove stale migrations from the database.
 */
#[AsCommand(
    name: 'migrate:clean',
    description: 'Remove stale migrations from the repository.',
    help: 'Removes stale migrations from the repository that are not available as a class. E.g. if you run a migration and then delete the migration class file prior to running `down()` for that migration, it becomes stale. This should be used as a last resort. If a migration is a dependency of another migration you probably want to try to restore the files instead of running this command to avoid further issues.',
)]
class MigrateCleanCommand
{
    /**
     * Dependency injection.
     *
     * @param Migrator $migrator
     * @param Capsule  $db
     * @param Config   $config
     */
    public function __construct(
        protected Migrator $migrator,
        protected Capsule $db,
        protected Config $config,
    ) {
    }

    /**
     * The `migrate:clean` command.
     * Remove stale migrations from the repository.
     *
     * @param SymfonyStyle $io       SymfonyStyle helper for command input and output.
     * @param ?string      $database Option: The database connection to use; Optional; If not provided, will use the default connection.
     * @param bool         $force    Option: Do not prompt for confirmation; Optional; default is false.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(shortcut: 'd', description: 'The database connection to use.')]
        ?string $database = null,
        #[Option(shortcut: 'f', description: 'Do not prompt for confirmation.')]
        bool $force = false,
    ): int {
        $io->title('Migration clean');

        // Set connection to the selected database
        if ($database !== null && $database !== '') {
            $io->info("Running migrate:clean with `$database` database connection");
            $this->db->getDatabaseManager()->setDefaultConnection($database);
        }

        // Get stale migrations
        $stale = $this->migrator->getStale();

        if (count($stale) === 0) {
            $io->note('No stale migrations found');

            return Command::SUCCESS;
        }

        // Show migrations about to be ran
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) || $io->isVerbose()) {
            $io->section('Stale migrations');
            $io->listing($stale);
        }

        // Confirm action if required (for example in production mode).
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) && !$force) {
            if (!$io->confirm('Continue and remove stale migrations ?', false)) {
                return Command::SUCCESS;
            }
        }

        // Remove stale migration from repo
        $repository = $this->migrator->getRepository();

        //Delete the stale migration classes from the database.
        foreach ($stale as $migration) {
            $io->writeln("> Removing `$migration`...");
            $repository->remove($migration);
        }

        $io->success('Stale migrations removed from repository');

        return Command::SUCCESS;
    }
}
