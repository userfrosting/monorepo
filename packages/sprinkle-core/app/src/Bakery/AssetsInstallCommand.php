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
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Sprinkle\Core\Bakery\Helper\ShellCommandHelper;
use UserFrosting\Sprinkle\Core\Exceptions\VersionCompareException;
use UserFrosting\Sprinkle\Core\Validators\NodeVersionValidator;
use UserFrosting\Sprinkle\Core\Validators\NpmVersionValidator;

/**
 * Alias for `npm install` command.
 */
#[AsCommand(
    name: 'assets:install',
    description: 'Alias for `npm install` command',
)]
final class AssetsInstallCommand extends Command
{
    use ShellCommandHelper;

    /**
     * Dependency injection.
     *
     * @param NodeVersionValidator $nodeVersionValidator
     * @param NpmVersionValidator  $npmVersionValidator
     */
    public function __construct(
        protected NodeVersionValidator $nodeVersionValidator,
        protected NpmVersionValidator $npmVersionValidator,
    ) {
        parent::__construct();
    }

    /**
     * {@inheritDoc}
     */
    protected function configure(): void
    {
        $help = [
            'This command will <info>install</info> npm dependencies defined in <info>package.json</info>.',
            'It will automatically download and install the frontend dependencies in the <info>node_modules</info> directory.',
            'This command doesn\'t update any dependencies. It will install the version locked in the <info>package-lock.json</info> file.',
            'Everything will be executed in the same dir the bakery command is executed.',
            'For more info, see <comment>https://learn.userfrosting.com/assets-vite</comment>',
        ];

        $this->setHelp(implode(' ', $help));
    }

    /**
     * The `assets:install` command.
     * Alias for `npm install` command.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Installing npm Dependencies');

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

        // Install NPM
        $file = $path . '/package.json';
        if (!file_exists($file)) {
            $io->warning("$file not found. Skipping.");

            return Command::SUCCESS;
        }

        // Check if package-lock.json exists
        $lockFile = $path . '/package-lock.json';
        if (!file_exists($lockFile)) {
            $io->note("Lock file `$lockFile` not found. Will install latest versions.");
        }

        // Execute command
        if ($this->executeCommand($io, 'npm install') !== 0) {
            $io->error('npm dependency installation has failed');

            return Command::FAILURE;
        }

        // If all went well and there's no fatal errors, we are successful
        $io->success('Dependencies Installed');

        return Command::SUCCESS;
    }
}
