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
use PDOException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Sprinkle\Core\Bakery\Helper\DatabaseTest;

/**
 * debug:db CLI tool.
 */
#[AsCommand(
    name: 'debug:db',
    description: 'Test the UserFrosting database connection',
    help: 'This command provide the necessary tools to test the setup of the database credentials',
)]
class DebugDbCommand
{
    use DatabaseTest;

    /**
     * Dependency injection.
     *
     * @param Capsule $capsule
     */
    public function __construct(protected Capsule $capsule)
    {
    }

    /**
     * The `debug:db` command.
     * Test the UserFrosting database connection.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Testing database connection...');

        try {
            $this->testDB($this->capsule);
            $io->success('Database connection successful');
        } catch (PDOException $e) {
            $error = $e->getMessage();
            $io->error($error);

            return Command::FAILURE;
        }

        return Command::SUCCESS;
    }
}
