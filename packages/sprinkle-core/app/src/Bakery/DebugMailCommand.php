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
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;

/**
 * The `debug:mail` command.
 * CLI tool to display Mail Configuration.
 */
#[AsCommand(
    name: 'debug:mail',
    aliases: ['debug:smtp'],
    description: 'Display Mail Configuration'
)]
class DebugMailCommand
{
    /**
     * Dependency injection.
     *
     * @param Config $config
     */
    public function __construct(
        protected Config $config,
    ) {
    }

    /**
     * The `debug:mail` command.
     * Display Mail Configuration.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Mail Configuration');

        // Display database info
        $io->definitionList(
            ['From Email'   => $this->config->get('address_book.admin.email')],
            ['From Name'    => $this->config->get('address_book.admin.name')],
            new TableSeparator(),
            ['MAILER'       => $this->config->get('mail.mailer')],
            ['HOST'         => $this->config->get('mail.host')],
            ['USERNAME'     => $this->config->get('mail.username')],
            ['PASSWORD'     => (is_string($this->config->get('mail.password')) && $this->config->get('mail.password') !== '' ? '*********' : '')],
            ['PORT'         => $this->config->get('mail.port')],
            ['AUTH'         => $this->config->get('mail.auth')],
            ['SECURE'       => $this->config->get('mail.secure')],
        );

        $io->info('This command does not test the mail connection. It only display the current configuration. Use the `mail:test` command to test the connection.');

        return Command::SUCCESS;
    }
}
