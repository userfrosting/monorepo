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
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use UserFrosting\Bakery\WithSymfonyStyle;
use UserFrosting\Config\Config;
use UserFrosting\Support\DotenvEditor\DotenvEditor;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

/**
 * Initialize the public site URI in production.
 */
class SetupUriCommand extends Command
{
    use WithSymfonyStyle;

    /**
     * @var string Path to the .env file
     */
    protected string $envPath = 'sprinkles://.env';

    #[Inject('UF_MODE')]
    protected string $envMode;

    public function __construct(
        protected Config $config,
        protected ResourceLocatorInterface $locator,
        protected DotenvEditor $dotenvEditor,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setName('setup:uri')
             ->setDescription('Configure the public site URI')
             ->setHelp('Sets URI_PUBLIC in the application .env file. By default, this command only runs in production and preserves existing values; use --force to override either condition.')
             ->addArgument('uri', InputArgument::OPTIONAL, 'The public site URI; omit it to enter the value interactively')
             ->addOption('force', 'f', InputOption::VALUE_NONE, 'Configure the URI outside production or replace an existing value');
    }

    /**
     * {@inheritdoc}
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io->title('Public URI Setup');
        $force = (bool) $input->getOption('force');

        // Skip setup if not in production and --force is not used.
        if ($this->envMode !== 'production' && !$force) {
            $this->io->note('Skipping public URI setup outside production.');

            return self::SUCCESS;
        }

        // Skip setup if the URI is already configured and --force is not used.
        $currentUri = $this->config->get('site.uri.public');
        if ($this->isConfiguredUri($currentUri) && !$force) {
            $this->io->success('Public URI is already configured.');

            return self::SUCCESS;
        }

        // Get the path to the .env file.
        try {
            $envPath = $this->getEnvPath();
        } catch (Exception $e) {
            $this->io->error($e->getMessage());

            return self::FAILURE;
        }

        // Display debug data in verbose mode.
        if ($this->io->isVerbose()) {
            $this->io->note("Environment mode will be saved in `$envPath`");
        }

        // Get an instance of the DotenvEditor and load the env file
        $this->dotenvEditor->load($envPath);
        $existingUri = $this->dotenvEditor->getValue('URI_PUBLIC');
        if ($this->isConfiguredUri($existingUri) && !$force) {
            $this->config->set('site.uri.public', $existingUri);
            $this->io->success("Public URI is already configured in `$envPath`.");

            return self::SUCCESS;
        }

        // Get the URI argument from the input.
        $uri = $input->getArgument('uri');
        if (!is_string($uri) || trim($uri) === '') {
            if (!$input->isInteractive()) {
                $this->io->error('Provide URI_PUBLIC or run setup:uri interactively in production.');

                return self::FAILURE;
            }

            $uri = $this->io->ask('Enter the public site URI (for example, https://example.com)');
        }

        // Validate the URI format before proceeding.
        if (!is_string($uri) || !$this->isValidUri(trim($uri))) {
            $this->io->error('The public site URI must be an absolute HTTP or HTTPS URL with a host.');

            return self::FAILURE;
        }

        try {
            $uri = trim($uri);
            $this->dotenvEditor->setKey('URI_PUBLIC', $uri);
            $this->dotenvEditor->save();
        } catch (Exception $e) {
            $this->io->error($e->getMessage());

            return self::FAILURE;
        }

        $this->config->set('site.uri.public', $uri);
        $this->io->success("Public URI configured in `$envPath`.");

        return self::SUCCESS;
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
     * @return string The path to the .env file.
     * 
     * @throws Exception If the .env file cannot be found.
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
