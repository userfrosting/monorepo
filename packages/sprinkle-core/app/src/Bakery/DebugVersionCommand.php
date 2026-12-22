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

use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Sprinkle\Core\Exceptions\VersionCompareException;
use UserFrosting\Sprinkle\Core\Validators\NodeVersionValidator;
use UserFrosting\Sprinkle\Core\Validators\NpmVersionValidator;
use UserFrosting\Sprinkle\Core\Validators\PhpDeprecationValidator;
use UserFrosting\Sprinkle\Core\Validators\PhpVersionValidator;
use UserFrosting\Sprinkle\SprinkleManager;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

/**
 * debug:version CLI tool.
 */
#[AsCommand(
    name: 'debug:version',
    description: 'Test the UserFrosting version dependencies',
    help: 'This command is used to check if the various dependencies of UserFrosting are met',
)]
class DebugVersionCommand
{
    /**
     * Dependency injection.
     *
     * @param EventDispatcherInterface $eventDispatcher
     * @param SprinkleManager          $sprinkleManager
     * @param PhpVersionValidator      $phpVersionValidator
     * @param PhpDeprecationValidator  $phpDeprecationValidator
     * @param NodeVersionValidator     $nodeVersionValidator
     * @param NpmVersionValidator      $npmVersionValidator
     * @param ResourceLocatorInterface $locator
     */
    public function __construct(
        protected EventDispatcherInterface $eventDispatcher,
        protected SprinkleManager $sprinkleManager,
        protected PhpVersionValidator $phpVersionValidator,
        protected PhpDeprecationValidator $phpDeprecationValidator,
        protected NodeVersionValidator $nodeVersionValidator,
        protected NpmVersionValidator $npmVersionValidator,
        protected ResourceLocatorInterface $locator,
    ) {
    }

    /**
     * The `debug:version` command.
     * Test the UserFrosting version dependencies.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        // Display header,
        $io->title('UserFrosting Environnement Information');

        // Validate PHP, Node and npm version
        try {
            $this->phpVersionValidator->validate();
            $this->nodeVersionValidator->validate();
            $this->npmVersionValidator->validate();
        } catch (VersionCompareException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        // Validate deprecated versions
        try {
            $this->phpDeprecationValidator->validate();
        } catch (VersionCompareException $e) {
            $io->warning($e->getMessage());
        }

        // Warn if .env file exists but cannot be read (e.g. wrong file permissions)
        $envPath = $this->locator->getBasePath() . '/.env';
        if (file_exists($envPath) && !$this->isEnvFileReadable($envPath)) {
            $io->warning(sprintf(
                'The .env file at "%s" exists but cannot be read. Check file permissions to ensure the web server process can read it.',
                $envPath
            ));
        }

        // Display environment information
        $io->definitionList(
            ['Framework version'  => \Composer\InstalledVersions::getPrettyVersion('userfrosting/framework')],
            ['OS Name'            => php_uname('s')],
            ['Main Sprinkle'      => $this->sprinkleManager->getMainSprinkle()->getName()],
            ['Main Sprinkle Path' => $this->locator->getBasePath()],
            ['Environment mode'   => env('UF_MODE', 'default')],
            ['PHP Version'        => $this->phpVersionValidator->getInstalled()],
            ['Node Version'       => $this->nodeVersionValidator->getInstalled()],
            ['NPM Version'        => $this->npmVersionValidator->getInstalled()]
        );

        return Command::SUCCESS;
    }

    protected function isEnvFileReadable(string $path): bool
    {
        return is_readable($path);
    }
}
