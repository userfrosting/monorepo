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
use UserFrosting\Sprinkle\Core\Bakery\Helper\ShellCommandHelper;

/**
 * Alias for `php serve` command.
 */
#[AsCommand(
    name: 'serve',
    description: 'Alias for `php -S` command',
)]
final class ServeCommand extends Command
{
    use ShellCommandHelper;

    /**
     * {@inheritDoc}
     */
    protected function configure(): void
    {
        $help = [
            'Run the php built-in web server to test your application.',
            'This is a simple way to test your application without having to configure a full web server.',
            'Hit `<info>ctrl+c</info>` to quit.',
        ];

        $this->setHelp(implode(' ', $help));
    }

    /**
     * The `serve` command.
     * Alias for `php -S` command.
     *
     * @param SymfonyStyle $io   SymfonyStyle helper for command input and output.   SymfonyStyle helper for command input and output.
     * @param ?string      $port Option: The port to serve the application on; defaults to the value of the `SERVE_PORT` environment variable or `8080` if not set.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(name: 'port', shortcut: 'p', description: 'The port to serve the application on')]
        ?string $port = null,
    ): int {
        $io->title('PHP built-in web server');
        $io->info('Press `ctrl+c` to quit');

        $port ??= (string) env('SERVE_PORT', 8080);
        $this->executeCommand($io, "php -S localhost:$port -t public");

        return Command::SUCCESS;
    }
}
