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
 * migrate:rollback Bakery Command
 * Rollback the last migrations ran against the database.
 */
#[AsCommand(
    name: 'migrate:rollback',
    description: 'Rollback last database migration'
)]
class MigrateRollbackCommand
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
     * The `migrate:rollback` command.
     * Rollback last database migration.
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
        #[Option(shortcut: 's', description: 'Number of batch to rollback.')]
        int $steps = 1,
    ): int {
        $io->title('Database Migration Rollback');

        // Set connection to the selected database
        if ($database !== null && $database !== '') {
            $io->info("Running migrate:rollback with `$database` database connection");
            $this->db->getDatabaseManager()->setDefaultConnection($database);
        }

        // TODO : Do single $migration...
        // validateRollbackMigration

        // Display steps in verbose mode.
        if ($io->isVerbose()) {
            $io->info("Rolling back $steps step(s)");
        }

        // Switch to pretend if requested
        if ($pretend) {
            return $this->executePretendToRollback($io, $steps);
        }

        return $this->executeRollback($io, $steps, $force);
    }

    /**
     * Run migrate.
     *
     * @param int  $steps
     * @param bool $force Force command to run without confirmation
     *
     * @return int Symfony exit code
     */
    protected function executeRollback(SymfonyStyle $io, int $steps, bool $force): int
    {
        // Get migrations for rollback
        try {
            $migrations = $this->migrator->getMigrationsForRollback($steps);
        } catch (MigrationDependencyNotMetException|MigrationNotFoundException $e) {
            $io->error("Database rollback can't be performed. " . $e->getMessage());

            return Command::FAILURE;
        }

        // Don't go further if no migration to rollback
        if (count($migrations) === 0) {
            $io->success('Nothing to rollback');

            return Command::SUCCESS;
        }

        // Show migrations about to be rollback
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) || $io->isVerbose()) {
            $io->section('Migrations to rollback');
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
            // N.B.: Should not happens, only if tow operation get executed
            // while waiting for confirmation.
            $io->warning('Nothing rollbacked !');
        } else {
            $io->section('Migrations rollbacked : ');
            $io->listing($rollbacked);
            $io->success('Rollback successful !');
        }

        return Command::SUCCESS;
    }

    // protected function executeMigrationRollback($migration): int
    // {

    // }

    /**
     * Run the migrate in pretend mode.
     *
     * @return int Symfony exit code
     */
    protected function executePretendToRollback(SymfonyStyle $io, int $steps): int
    {
        $io->note('Running migrate:rollback in pretend mode');

        // Get pretend queries
        try {
            $data = $this->migrator->pretendToRollback($steps);
        } catch (\Exception $e) {
            $io->error("Database rollback can't be performed. " . $e->getMessage());

            return Command::FAILURE;
        }

        if (count($data) === 0) {
            $io->success('Nothing to rollback');

            return Command::SUCCESS;
        }

        // Display information
        foreach ($data as $migration => $queries) {
            $io->section($migration);
            $io->listing(array_column($queries, 'query'));
        }

        return Command::SUCCESS;
    }

    // protected function executePretendToMigrationRollback($migration): int
    // {

    // }
}
