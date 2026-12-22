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

/**
 * migrate:reset:hard Bakery Command
 * Reset the database to a clean state by dropping all table instead of
 * rollback migrations.
 */
#[AsCommand(
    name: 'migrate:reset:hard',
    description: 'Force reset the whole database to an empty state, by dropping all tables.'
)]
class MigrateResetHardCommand
{
    /**
     * Dependency injection.
     *
     * @param Capsule $db
     */
    public function __construct(protected Capsule $db)
    {
    }

    /**
     * The `migrate:reset:hard` command.
     * Force reset the whole database to an empty state, by dropping all tables.
     *
     * @param SymfonyStyle $io       SymfonyStyle helper for command input and output.
     * @param bool         $pretend  Option: Run in "dry run" mode; Optional; default is false.
     * @param bool         $force    Option: Force the operation to run without confirmation; Optional; default is false.
     * @param ?string      $database Option: The database connection to use; Optional; If not provided, will use the default connection.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(shortcut: 'p', description: 'Run in "dry run" mode.')]
        bool $pretend = false,
        #[Option(shortcut: 'f', description: 'Force the operation to run without confirmation.')]
        bool $force = false,
        #[Option(shortcut: 'd', description: 'The database connection to use.')]
        ?string $database = null,
    ): int {
        $io->title('Database Migration Hard Reset');

        // Set connection to the selected database
        if ($database !== null && $database !== '') {
            $io->info("Running migrate:reset:hard with `$database` database connection");
            $this->db->getDatabaseManager()->setDefaultConnection($database);
        }

        // Check if the hard option is used
        if ($pretend) {
            return $this->pretendHardReset($io);
        } else {
            return $this->performHardReset($io, $force);
        }
    }

    /**
     * Hard reset the whole database to an empty state by dropping all tables.
     *
     * @param bool $force
     *
     * @return int Exit code
     */
    protected function performHardReset(SymfonyStyle $io, bool $force): int
    {
        // Get schema Builder
        $connection = $this->db->getConnection();
        $builder = $connection->getSchemaBuilder();

        // Get a list of all tables
        $tables = $builder->getTableListing();

        // Stop if nothing to drop
        if (count($tables) === 0) {
            $io->success('No tables found');

            return Command::SUCCESS;
        }

        $io->section('Tables to drop');
        $io->listing($tables);

        // Confirm action
        if (!$force) {
            $io->warning("This will drop all existing tables from the `{$connection->getName()}` database, including some tables that might not be managed by this application. All database data will be lost! You have been warned!");
            if (!$io->confirm('Do you really wish to continue ?', false)) {
                return Command::SUCCESS;
            }
        }

        // Disable foreign key constraints
        $builder->disableForeignKeyConstraints();

        // Drop all tables
        foreach ($tables as $table) {
            $io->writeln("Dropping table `$table`...");

            // Perform drop
            $builder->drop($table);
        }

        // Re-enable foreign key constraints
        $builder->enableForeignKeyConstraints();

        $io->success('Hard reset successful !');

        return Command::SUCCESS;
    }

    /**
     * Hard reset the whole database to an empty state by dropping all tables.
     *
     * @return int Exit code
     */
    protected function pretendHardReset(SymfonyStyle $io): int
    {
        $io->note('Running migrate:reset:hard in pretend mode');

        // Get schema Builder
        $connection = $this->db->getConnection();
        $builder = $connection->getSchemaBuilder();

        // Get a list of all tables
        $tables = $builder->getTableListing();

        // Stop if nothing to drop
        if (count($tables) === 0) {
            $io->success('No tables found');

            return Command::SUCCESS;
        }

        // List tables
        $io->section('Tables to drop');
        $io->listing($tables);

        // Pretend drop on normal schema. Doctrine schema doesn't like pretend
        foreach ($tables as $table) {
            $io->section("Dropping table `$table`...");

            // Perform drop
            $queries = $connection->pretend(function () use ($builder, $table) {
                $builder->drop($table);
            });

            // Display information
            $io->listing(array_column($queries, 'query'));
        }

        return Command::SUCCESS;
    }
}
