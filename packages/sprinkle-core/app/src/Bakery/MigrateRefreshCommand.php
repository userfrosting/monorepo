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
use UserFrosting\Sprinkle\Core\Exceptions\MigrationDependencyNotMetException;
use UserFrosting\Sprinkle\Core\Exceptions\MigrationNotFoundException;

/**
 * migrate:refresh Bakery Command.
 * Refresh the database by rolling back the last migrations and running them up again.
 */
#[AsCommand(name: 'migrate:refresh', description: 'Rollback the last migration operation and run it up again')]
class MigrateRefreshCommand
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
     * The `migrate:refresh` command.
     * Rollback the last migration operation and run it up again.
     *
     * @param SymfonyStyle $io       SymfonyStyle helper for command input and output.
     * @param bool         $pretend  Option: Run actions in "dry run" mode; Optional; default is false.
     * @param bool         $force    Option: Force the operation to run without confirmation; Optional; default is false.
     * @param ?string      $database Option: The database connection to use; Optional; If not provided, will use the default connection.
     * @param int          $steps    Option: Number of batch to rollback; Optional; default is 1.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(shortcut: 'p', description: 'Run actions in "dry run" mode.')]
        bool $pretend = false,
        #[Option(shortcut: 'f', description: 'Force the operation to run without confirmation.')]
        bool $force = false,
        #[Option(shortcut: 'd', description: 'The database connection to use.')]
        ?string $database = null,
        #[Option(shortcut: 's', description: 'Number of batch to rollback')]
        int $steps = 1,
    ): int {
        $io->title('Migration refresh');

        // Set connection to the selected database
        if ($database !== null && $database !== '') {
            $io->info("Running migrate:refresh with `$database` database connection");
            $this->db->getDatabaseManager()->setDefaultConnection($database);
        }

        // Display steps in verbose mode.
        if ($io->isVerbose()) {
            $io->info("Refreshing $steps step(s)");
        }

        // Switch to pretend if requested
        if ($pretend) {
            $io->warning("This command can't be pretended.");

            return Command::FAILURE;
        }

        return $this->executeRefresh($io, $steps, $force);
    }

    /**
     * Run refresh.
     *
     * @param int  $steps
     * @param bool $force Force command to run without confirmation
     *
     * @return int Symfony exit code
     */
    protected function executeRefresh(SymfonyStyle $io, int $steps, bool $force): int
    {
        // Get migrations for rollback
        try {
            $migrations = $this->migrator->getMigrationsForRollback($steps);
        } catch (MigrationDependencyNotMetException|MigrationNotFoundException $e) {
            $io->error("Database refresh can't be performed. " . $e->getMessage());

            return Command::FAILURE;
        }

        // Don't go further if no migration to rollback
        if (count($migrations) === 0) {
            $io->warning('Nothing to refresh');

            return Command::SUCCESS;
        }

        // Show migrations about to be rollback
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) || $io->isVerbose()) {
            $io->section('Migrations to refresh');
            $io->listing($migrations);
        }

        // Confirm action if required (for example in production mode).
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) && !$force) {
            if (!$io->confirm('Do you really wish to continue ?', false)) {
                return Command::SUCCESS;
            }
        }

        // Perform rollback.
        try {
            $rollbacked = $this->migrator->rollback($steps);
        } catch (\Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        if (count($rollbacked) === 0) {
            // N.B.: Should not happens, only if two operations get executed
            // while waiting for confirmation.
            $io->warning('Nothing rollbacked !');

            return Command::FAILURE;
        }

        // Display info
        $io->section('Migrations rollbacked : ');
        $io->listing($rollbacked);

        // Get pending migrations. Might not be displayed, but need to test
        // dependencies in case of issue.
        try {
            $pending = $this->migrator->getPending();
        } catch (MigrationDependencyNotMetException|MigrationNotFoundException $e) {
            $io->error("Database migration can't be performed. " . $e->getMessage());

            return Command::FAILURE;
        }

        // Show migrations about to be rollback
        if ($io->isVerbose()) {
            $io->section('Pending migrations');
            $io->listing($pending);
        }

        // Perform migrate.
        try {
            $migrated = $this->migrator->migrate();
        } catch (\Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        // Display info
        if (count($migrated) === 0) {
            // N.B.: Should not happens, only if pending get empty while
            // waiting for confirmation
            $io->warning('Nothing migrated !');

            return Command::FAILURE;
        }

        // Display info
        $io->section('Migrations applied : ');
        $io->listing($migrated);

        $io->success('Refresh successful !');

        return Command::SUCCESS;
    }
}
