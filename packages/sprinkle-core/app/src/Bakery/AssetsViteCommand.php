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
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Bakery\Helper\ShellCommandHelper;
use UserFrosting\Sprinkle\Core\Exceptions\VersionCompareException;
use UserFrosting\Sprinkle\Core\Validators\NodeVersionValidator;
use UserFrosting\Sprinkle\Core\Validators\NpmVersionValidator;

/**
 * Alias for `npm run vite:dev` and `npm run vite:build` commands.
 */
#[AsCommand(
    name: 'assets:vite',
    description: 'Alias for `npm run vite:dev` or `npm run vite:build` commands.',
)]
final class AssetsViteCommand extends Command
{
    use ShellCommandHelper;

    /**
     * Dependency injection.
     *
     * @param NodeVersionValidator $nodeVersionValidator
     * @param NpmVersionValidator  $npmVersionValidator
     * @param Config               $config
     */
    public function __construct(
        protected NodeVersionValidator $nodeVersionValidator,
        protected NpmVersionValidator $npmVersionValidator,
        protected Config $config,
    ) {
        parent::__construct();
    }

    /**
     * {@inheritdoc}
     */
    protected function configure(): void
    {
        $help = [
            'This command run <info>Vite</info>, using the config defined in <info>vite.config.js</info>.',
            'It will automatically compile the frontend dependencies in the <info>public/assets/</info> directory, or use the Vite development server',
            'Everything will be executed in the same dir the bakery command is executed.',
            'For more info, see <comment>https://learn.userfrosting.com/assets-vite</comment>',
        ];

        $this->setHelp(implode(' ', $help));
    }

    /**
     * The `assets:vite` command.
     * Alias for `npm run vite:dev` or `npm run vite:build` commands.
     *
     * @param SymfonyStyle $io         SymfonyStyle helper for command input and output.
     * @param bool         $production Force the creation of a production build using `vite:build`; Default to false.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(shortcut: 'p', description: 'Force the creation of a production build using `vite:build`')]
        bool $production = false,
    ): int {
        $io->title('Running Vite');

        // Get options
        $devEnabled = $this->config->getBool('assets.vite.dev', true);

        // Validate dependencies
        try {
            $this->nodeVersionValidator->validate();
            $this->npmVersionValidator->validate();
        } catch (VersionCompareException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        // Get path
        $path = getcwd();
        if ($path === false) {
            $io->error('Error getting working directory');

            return Command::FAILURE;
        }

        // Execute Vite
        if (!file_exists($path . '/vite.config.js') && !file_exists($path . '/vite.config.ts')) {
            $io->warning('Vite config not found. Skipping.');

            return Command::SUCCESS;
        }

        // Select command based on command arguments
        $command = match (true) {
            $production, !$devEnabled => 'npm run vite:build',
            default                   => 'npm run vite:dev',
        };

        $io->info("Running command: $command");
        if ($this->executeCommand($io, $command) !== 0) {
            $io->error('Vite command has failed');

            return Command::FAILURE;
        }

        // If all went well and there's no fatal errors, we are successful
        $io->success('Vite command completed');

        return Command::SUCCESS;
    }
}
