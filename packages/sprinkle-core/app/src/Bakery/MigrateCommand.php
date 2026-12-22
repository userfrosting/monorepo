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
 * migrate Bakery Command
 * Perform database migration.
 */
#[AsCommand(
    name: 'migrate',
    description: 'Perform database migration',
    help: 'This command runs all the pending database migrations.',
)]
class MigrateCommand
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
     * The `migrate` command.
     * Perform database migration.
     *
     * @param SymfonyStyle $io       SymfonyStyle helper for command input and output.
     * @param bool         $pretend  Option: Run actions in "dry run" mode; Optional; default is false.
     * @param bool         $force    Option: Force the operation to run without confirmation; Optional; default is false.
     * @param ?string      $database Option: The database connection to use; Optional; If not provided, will use the default connection.
     * @param bool         $step     Option: Migrations will be run so they can be rolled back individually; Optional; default is false.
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
        #[Option(shortcut: 's', description: 'Migrations will be run so they can be rolled back individually.')]
        bool $step = false,
    ): int {
        $io->title('Database Migrator');

        // Set connection to the selected database
        if ($database !== null && $database !== '') {
            $io->info("Running migrate with `$database` database connection");
            $this->db->getDatabaseManager()->setDefaultConnection($database);
        }

        // Switch to pretend if requested
        if ($pretend) {
            return $this->executePretendToMigrate($io);
        }

        return $this->executeMigrate($io, $step, $force);
    }

    /**
     * Run migrate.
     *
     * @param bool $step
     * @param bool $force Force command to run without confirmation
     *
     * @return int Symfony exit code
     */
    protected function executeMigrate(SymfonyStyle $io, bool $step, bool $force): int
    {
        // Get pending migrations
        try {
            $pending = $this->migrator->getPending();
        } catch (MigrationDependencyNotMetException|MigrationNotFoundException $e) {
            $io->error("Database migration can't be performed. " . $e->getMessage());

            return Command::FAILURE;
        }

        // Don't go further if no migration is pending
        if (count($pending) === 0) {
            $io->success('Nothing to migrate');

            return Command::SUCCESS;
        }

        // Display steps in verbose mode.
        if ($io->isVerbose()) {
            $io->info('Using individual steps : ' . (($step) ? 'Yes' : 'No'));
        }

        // Show migrations about to be ran
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) || $io->isVerbose()) {
            $io->section('Pending migrations');
            $io->listing($pending);
        }

        // Confirm action if required (for example in production mode).
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) && !$force) {
            if (!$io->confirm('Do you really wish to continue ?', false)) {
                return Command::SUCCESS;
            }
        }

        // Perform migrations.
        try {
            $migrated = $this->migrator->migrate($step);
        } catch (\Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        if (count($migrated) === 0) {
            // N.B.: Should not happens, only if pending get empty while
            // waiting for confirmation
            $io->warning('Nothing migrated !');
        } else {
            $io->section('Migrations applied : ');
            $io->listing($migrated);
            $io->success('Migration successful !');
        }

        return Command::SUCCESS;
    }

    /**
     * Run the migrate in pretend mode.
     *
     * @return int Symfony exit code
     */
    protected function executePretendToMigrate(SymfonyStyle $io): int
    {
        $io->note('Running migrate in pretend mode');

        // Get pretend queries
        try {
            $data = $this->migrator->pretendToMigrate();
        } catch (\Exception $e) {
            $io->error("Database migration can't be performed. " . $e->getMessage());

            return Command::FAILURE;
        }

        if (count($data) === 0) {
            $io->success('Nothing to migrate');

            return Command::SUCCESS;
        }

        // Display information
        foreach ($data as $migration => $queries) {
            $io->section($migration);
            $io->listing(array_column($queries, 'query'));
        }

        return Command::SUCCESS;
    }
}
