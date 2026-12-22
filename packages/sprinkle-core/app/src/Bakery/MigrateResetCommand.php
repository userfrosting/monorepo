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
 * migrate:reset Bakery Command
 * Reset the database to a clean state.
 */
#[AsCommand(
    name: 'migrate:reset',
    description: 'Reset the whole database to an empty state, rolling back all migrations.'
)]
class MigrateResetCommand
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
     * The `migrate:reset` command.
     * Reset the whole database to an empty state, rolling back all migrations.
     *
     * @param SymfonyStyle $io       SymfonyStyle helper for command input and output.
     * @param bool         $pretend  Option: Run actions in "dry run" mode; Optional; default is false.
     * @param bool         $force    Option: Force the operation to run without confirmation; Optional; default is false.
     * @param ?string      $database Option: The database connection to use; Optional; If not provided, will use the default connection.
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
    ): int {
        $io->title('Database Migration Reset');

        // Set connection to the selected database
        if ($database !== null && $database !== '') {
            $io->info("Running migrate:reset with `$database` database connection");
            $this->db->getDatabaseManager()->setDefaultConnection($database);
        }

        // Check if the hard option is used
        if ($pretend) {
            return $this->pretendReset($io);
        } else {
            return $this->performReset($io, $force);
        }
    }

    /**
     * Reset the whole database to an empty state by rolling back all migrations.
     *
     * @param bool $force Force command to run without confirmation.
     *
     * @return int Symfony exit code
     */
    protected function performReset(SymfonyStyle $io, bool $force): int
    {
        // Get migrations for reset
        try {
            $migrations = $this->migrator->getMigrationsForReset();
        } catch (MigrationDependencyNotMetException|MigrationNotFoundException $e) {
            $io->error("Database reset can't be performed. " . $e->getMessage());

            return Command::FAILURE;
        }

        // Don't go further if no migration to reset
        if (count($migrations) === 0) {
            $io->success('Nothing to reset');

            return Command::SUCCESS;
        }

        // Show migrations about to be reset
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) || $io->isVerbose()) {
            $io->section('Migrations to reset');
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
            $rollbacked = $this->migrator->reset();
        } catch (\Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        if (count($rollbacked) === 0) {
            // N.B.: Should not happens, only if tow operation get executed
            // while waiting for confirmation.
            $io->warning('Nothing was reset !');

            return Command::SUCCESS;
        }

        // Delete the repository
        if ($this->migrator->repositoryExists()) {
            if ($io->isVerbose()) {
                $io->writeln('<info>> Deleting migration repository</info>');
            }
            $this->migrator->getRepository()->delete();
        }

        // Show success
        $io->section('Migrations reset : ');
        $io->listing($rollbacked);
        $io->success('Reset successful !');

        return Command::SUCCESS;
    }

    /**
     * Run the migrate in pretend mode.
     *
     * @return int Symfony exit code
     */
    protected function pretendReset(SymfonyStyle $io): int
    {
        $io->note('Running migrate:reset in pretend mode');

        // Get pretend queries
        try {
            $data = $this->migrator->pretendToReset();
        } catch (\Exception $e) {
            $io->error("Database reset can't be performed. " . $e->getMessage());

            return Command::FAILURE;
        }

        if (count($data) === 0) {
            $io->success('Nothing to reset');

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
