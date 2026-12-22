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
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Seeder\SeedRepositoryInterface;

#[AsCommand(
    name: 'seed',
    description: 'Seed the database with records',
    help: 'Run seeders to populate the app with default, random and/or test data.',
)]
class SeedCommand
{
    /**
     * Dependency injection.
     *
     * @param SeedRepositoryInterface $seeds
     * @param Config                  $config
     * @param Capsule                 $db
     */
    public function __construct(
        protected SeedRepositoryInterface $seeds,
        protected Config $config,
        protected Capsule $db,
    ) {
    }

    /**
     * The `seed` command.
     * Seed the database with records.
     *
     * @param SymfonyStyle   $io       SymfonyStyle helper for command input and output.
     * @param class-string[] $class    The class name of the seeder. Separate multiple seeder with a space.
     * @param ?string        $database The database connection to use.
     * @param bool           $force    Force the operation to run without confirmation.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'The class name of the seeder. Separate multiple seeder with a space.')]
        array $class = [],
        #[Option(shortcut: 'd', description: 'The database connection to use.')]
        ?string $database = null,
        #[Option(shortcut: 'f', description: 'Force the operation to run without confirmation.')]
        bool $force = false,
    ): int {
        return $this->seed($io, $class, $force, $database);
    }

    /**
     * Perform seed operation.
     *
     * @param class-string[] $classes
     * @param bool           $force
     * @param string|null    $database
     *
     * @return int
     */
    protected function seed(
        SymfonyStyle $io,
        array $classes = [],
        bool $force = false,
        ?string $database = '',
    ): int {
        $io->title('Seeder');

        // Set connection to the selected database
        if (is_string($database) && $database !== '') {
            $io->info("Running seed with `$database` database connection");
            $this->db->getDatabaseManager()->setDefaultConnection($database);
        }

        // If class is empty, ask to choose one.
        if (count($classes) === 0) {
            $list = $this->seeds->list();

            // Abort if no registered seeds
            if (count($list) === 0) {
                $io->warning('No available seeds founds');

                return Command::SUCCESS;
            }

            // Ask user to select seeds
            $classes = $this->selectSeeds($io, $list);
        }

        // Validate each classes
        foreach ($classes as $className) {
            if (!$this->seeds->has($className)) {
                $io->error('Class is not a valid seed : ' . $className);

                return Command::FAILURE;
            }
        }

        // Display what's about to be run
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) || $io->isVerbose()) {
            $io->section('Seed(s) to apply');
            $io->listing($classes);
        }

        // Confirm action if required (for example in production mode).
        if ($this->config->getBool('bakery.confirm_sensitive_command', true) && !$force) {
            if (!$io->confirm('Do you really wish to continue ?', false)) {
                return Command::SUCCESS;
            }
        }

        // Run seeds
        foreach ($classes as $seed) {
            try {
                $this->seeds->get($seed)->run();
            } catch (\Exception $e) {
                $io->error($e->getMessage());

                return Command::FAILURE;
            }
        }

        // Success
        $io->success('Seed successful !');

        return Command::SUCCESS;
    }

    /**
     * Ask user to select the seeds to run.
     *
     * @param class-string[] $list Available seeds
     *
     * @return class-string[] Selected seeds
     */
    protected function selectSeeds(SymfonyStyle $io, array $list): array
    {
        $question = new ChoiceQuestion('Select seed(s) to run. Multiple seeds can be selected using comma separated values', $list);
        $question->setMultiselect(true);

        return $io->askQuestion($question);
    }
}
