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
use UserFrosting\Sprinkle\Core\Database\Migrator\Migrator;

/**
 * migrate:status Bakery Command
 * Show the list of installed and pending migration.
 */
#[AsCommand(
    name: 'migrate:status',
    description: 'Show the list of installed and pending migrations.',
    help: 'Show installed and pending migrations, including whether installed migrations are available in the filesystem.',
)]
class MigrateStatusCommand
{
    /**
     * Dependency injection.
     *
     * @param Migrator $migrator
     * @param Capsule  $db
     */
    public function __construct(
        protected Migrator $migrator,
        protected Capsule $db,
    ) {
    }

    /**
     * The `migrate:status` command.
     * Show the list of installed and pending migrations.
     *
     * @param SymfonyStyle $io       SymfonyStyle helper for command input and output.
     * @param string       $database Option: The database connection to use; Optional; If not provided, will use the default connection.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(shortcut: 'd', description: 'The database connection to use')]
        string $database = '',
    ): int {
        $io->title('Migration status');

        // Set connection to the selected database
        if ($database !== '') {
            $io->note("Running migrate:status with `$database` database connection");
            $this->db->getDatabaseManager()->setDefaultConnection($database);
        }

        // Get installed, available and pending migrations.
        $installed = $this->migrator->getRepository()->all();
        $available = $this->migrator->getAvailable();
        $pending = $this->migrator->getPending();

        // Display ran migrations
        $io->section('Installed migrations');
        if (count($installed) > 0) {
            $headers = ['Migration', 'Available?', 'Batch'];
            $rows = $this->getRows($installed, $available);
            $io->table($headers, $rows);
        } else {
            $io->note('No installed migrations');
        }

        // Display pending migrations
        $io->section('Pending migrations');
        if (count($pending) > 0) {
            $io->listing($pending);
        } else {
            $io->note('No pending migrations');
        }

        return Command::SUCCESS;
    }

    /**
     * Return an array of [migration, available] association.
     * A migration is available if it's in the available stack (class is in the Filesystem).
     *
     * @param array<array{migration: string, batch: int}> $installed   The ran migrations
     * @param string[]                                    $isAvailable The available migrations
     *
     * @return array<array{string, string, int}> An array of [migration, available] association
     */
    protected function getRows(array $installed, array $isAvailable): array
    {
        $row = array_map(function (array $migration) use ($isAvailable): array {
            if (in_array($migration['migration'], $isAvailable, true)) {
                $isAvailable = '<info>Yes</info>';
            } else {
                $isAvailable = '<fg=red>No</fg=red>';
            }

            return [$migration['migration'], $isAvailable, $migration['batch']];
        }, $installed);

        return $row;
    }
}
