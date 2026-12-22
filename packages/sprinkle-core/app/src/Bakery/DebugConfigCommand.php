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
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;

/**
 * debug:config CLI tool.
 */
#[AsCommand(
    name: 'debug:config',
    description: 'Display and validate configuration values',
    help: 'This command displays useful debugging information and validates specific configuration values, including that URI_PUBLIC is configured in production.',
)]
class DebugConfigCommand
{
    /**
     * Dependency injection.
     *
     * @param Config $config
     * @param string $envMode
     */
    public function __construct(
        protected Config $config,
        #[Inject('UF_MODE')]
        protected string $envMode,
    ) {
    }

    /**
     * Display and validate configuration values.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $this->displayDatabaseConfig($io);

        return $this->validatePublicUri($io);
    }

    /**
     * Validate public URI configuration in production.
     *
     * @return int Returns Command::SUCCESS if the public URI is correctly configured, Command::FAILURE otherwise.
     */
    protected function validatePublicUri(SymfonyStyle $io): int
    {
        if ($this->envMode !== 'production') {
            return Command::SUCCESS;
        }

        $publicUri = $this->config->get('site.uri.public');
        if (!is_string($publicUri) || trim($publicUri) === '') {
            $io->error('URI_PUBLIC environment variable must be set to the canonical public URL in production.');

            return Command::FAILURE;
        }

        $io->success('Public URI is configured.');

        return Command::SUCCESS;
    }

    /**
     * Display database configuration.
     */
    protected function displayDatabaseConfig(SymfonyStyle $io): void
    {
        // Get connection
        $connection = $this->config->get('db.default');

        // Get password for later
        $password = $this->config->get('db.connections.' . $connection . '.password');

        // Display database info
        $io->title('Database config');
        $io->definitionList(
            ['CONNECTION'   => $connection],
            new TableSeparator(),
            ['DRIVER'       => $this->config->get('db.connections.' . $connection . '.driver')],
            ['HOST'         => $this->config->get('db.connections.' . $connection . '.host')],
            ['PORT'         => $this->config->get('db.connections.' . $connection . '.port')],
            ['DATABASE'     => $this->config->get('db.connections.' . $connection . '.database')],
            ['USERNAME'     => $this->config->get('db.connections.' . $connection . '.username')],
            ['PASSWORD'     => (is_string($password)) ? '*********' : '']
        );
    }
}
