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

use Exception;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Support\DotenvEditor\DotenvEditor;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

/**
 * Helper command to setup the 'UF_MODE' var of the .env file.
 */
#[AsCommand(
    name: 'setup:env',
    description: 'UserFrosting Environment Configuration Wizard',
)]
class SetupEnvCommand extends Command
{
    /**
     * @var string Path to the .env file
     */
    protected string $envPath = 'sprinkles://.env';

    /**
     * @var string Key for the env mode setting
     */
    protected string $modeKey = 'UF_MODE';

    /**
     * @var string[] Possible values for the env mode choice.
     *
     * N.B.: "Other..." will be added later, so users can add their own mode.
     */
    protected array $modes = [
        'default',
        'production',
        'debug',
    ];

    /**
     * @var string Default value for the env mode choice.
     */
    protected string $defaultMode = 'default';

    /**
     * Dependency injection.
     *
     * @param ResourceLocatorInterface $locator
     * @param DotenvEditor             $dotenvEditor
     */
    public function __construct(
        protected ResourceLocatorInterface $locator,
        protected DotenvEditor $dotenvEditor,
    ) {
        parent::__construct();
    }

    /**
     * {@inheritDoc}
     */
    protected function configure(): void
    {
        // Wrap method in a try catch to suppress any errors.
        // Exception will be properly formatted when the command is run.
        try {
            $path = $this->getEnvPath();
        } catch (Exception $e) {
            $path = 'app/.env';
        }

        $this->setHelp("Helper command to setup environment mode. This can also be done manually by editing the <comment>$path</comment> file or using global server environment variables.");
    }

    /**
     * The `setup:env` command.
     * UserFrosting Environment Configuration Wizard.
     *
     * @param SymfonyStyle $io   SymfonyStyle helper for command input and output.
     * @param string|bool  $mode Option: The environment to use; pass false to prompt interactively.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'The environment to use')]
        string|bool $mode = false,
    ): int {
        // Display header,
        $io->title("UserFrosting's Environment Setup Wizard");

        // Get env file path
        try {
            $envPath = $this->getEnvPath();
        } catch (Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        // Display debug data in verbose mode.
        if ($io->isVerbose()) {
            $io->note("Environment mode will be saved in `$envPath`");
        }

        // Get an instance of the DotenvEditor and load the env file
        $this->dotenvEditor->load($envPath);

        // Ask for mode
        $newEnvMode = $this->askForEnv($io, $mode);

        // Save new value
        $this->dotenvEditor->setKey($this->modeKey, $newEnvMode);
        $this->dotenvEditor->save();

        // Success
        $io->success("Environment mode successfully changed to `$newEnvMode` in `$envPath`");

        return Command::SUCCESS;
    }

    /**
     * Ask for env mode.
     *
     * @param string|bool $mode The optional environment mode
     *
     * @return string The new env mode
     */
    protected function askForEnv(SymfonyStyle $io, string|bool $mode): string
    {
        // Ask for mode if not defined in command arguments
        if (is_string($mode) && $mode !== '') {
            return $mode;
        } else {
            // Add "other" option so user can add their own mode
            $modes = array_merge($this->modes, ['Other...']);
            $io->note('Production should only be used when deploying a live app.');
            $io->write('Select desired environment mode.');
            $newEnvMode = $io->choice('Environment Mode', $modes, $this->defaultMode);
        }

        // Ask for manual input if 'other' was chosen
        if ($newEnvMode === 'Other...') {
            $newEnvMode = $io->ask('Enter desired environment mode');
        }

        return strval($newEnvMode);
    }

    /**
     * Returns the path to the .env file.
     *
     * @return string
     */
    protected function getEnvPath(): string
    {
        $path = $this->locator->findResource($this->envPath, all: true);

        if ($path === null) {
            throw new Exception('Could not find .env file');
        }

        return $path;
    }
}
