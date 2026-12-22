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

use DI\Attribute\Inject;
use Exception;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;
use UserFrosting\Support\DotenvEditor\DotenvEditor;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

/**
 * Initialize the public site URI in production.
 */
#[AsCommand(
    name: 'setup:uri',
    description: 'Configure the public site URI',
    help: 'Sets URI_PUBLIC in the application .env file. By default, this command only runs in production and preserves existing values; use --force to override either condition.',
)]
class SetupUriCommand
{
    /**
     * @var string Path to the .env file
     */
    protected string $envPath = 'sprinkles://.env';

    /**
     * Dependency injection.
     *
     * @param Config                   $config
     * @param ResourceLocatorInterface $locator
     * @param DotenvEditor             $dotenvEditor
     * @param string                   $envMode
     */
    public function __construct(
        protected Config $config,
        protected ResourceLocatorInterface $locator,
        protected DotenvEditor $dotenvEditor,
        #[Inject('UF_MODE')]
        protected string $envMode,
    ) {
    }

    /**
     * The `setup:uri` command.
     * Configure the public site URI.
     *
     * @param SymfonyStyle   $io    SymfonyStyle helper for command input and output.
     * @param InputInterface $input Command input.
     * @param ?string        $uri   Argument: The public site URI; omit it to enter the value interactively.
     * @param bool           $force Option: Configure the URI outside production or replace an existing value.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        InputInterface $input,
        #[Argument(description: 'The public site URI; omit it to enter the value interactively')]
        ?string $uri = null,
        #[Option(shortcut: 'f', description: 'Configure the URI outside production or replace an existing value')]
        bool $force = false,
    ): int {
        $io->title('Public URI Setup');

        // Skip setup if not in production and --force is not used.
        if ($this->envMode !== 'production' && !$force) {
            $io->note('Skipping public URI setup outside production.');

            return Command::SUCCESS;
        }

        // Skip setup if the URI is already configured and --force is not used.
        $currentUri = $this->config->get('site.uri.public');
        if ($this->isConfiguredUri($currentUri) && !$force) {
            $io->success('Public URI is already configured.');

            return Command::SUCCESS;
        }

        // Get the path to the .env file.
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
        $existingUri = $this->dotenvEditor->getValue('URI_PUBLIC');
        if ($this->isConfiguredUri($existingUri) && !$force) {
            $this->config->set('site.uri.public', $existingUri);
            $io->success("Public URI is already configured in `$envPath`.");

            return Command::SUCCESS;
        }

        // Get the URI argument from the input.
        if (!is_string($uri) || trim($uri) === '') {
            if (!$input->isInteractive()) {
                $io->error('Provide URI_PUBLIC or run setup:uri interactively in production.');

                return Command::FAILURE;
            }

            $uri = $io->ask('Enter the public site URI (for example, https://example.com)');
        }

        // Validate the URI format before proceeding.
        if (!is_string($uri) || !$this->isValidUri(trim($uri))) {
            $io->error('The public site URI must be an absolute HTTP or HTTPS URL with a host.');

            return Command::FAILURE;
        }

        try {
            $uri = trim($uri);
            $this->dotenvEditor->setKey('URI_PUBLIC', $uri);
            $this->dotenvEditor->save();
        } catch (Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $this->config->set('site.uri.public', $uri);
        $io->success("Public URI configured in `$envPath`.");

        return Command::SUCCESS;
    }

    /**
     * Determine if the given URI is already configured.
     *
     * @param mixed $uri The URI to check.
     *
     * @return bool True if the URI is already configured, false otherwise.
     */
    protected function isConfiguredUri(mixed $uri): bool
    {
        return is_string($uri) && trim($uri) !== '';
    }

    /**
     * Determine if the given URI is a valid absolute HTTP or HTTPS URL with a host.
     *
     * @param string $uri The URI to validate.
     *
     * @return bool True if the URI is valid, false otherwise.
     */
    protected function isValidUri(string $uri): bool
    {
        $parsed = parse_url($uri);

        return is_array($parsed)
            && isset($parsed['scheme'], $parsed['host'])
            && in_array(strtolower($parsed['scheme']), ['http', 'https'], true);
    }

    /**
     * Get the path to the .env file.
     *
     * @throws Exception If the .env file cannot be found.
     *
     * @return string The path to the .env file.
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
