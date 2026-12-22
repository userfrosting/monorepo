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
use Twig\Loader\FilesystemLoader;

/**
 * debug:twig CLI tool.
 *
 * Command that list all twig namespaces and their paths, including main paths
 */
#[AsCommand(
    name: 'debug:twig',
    description: 'List all twig namespaces to help debugging.'
)]
class DebugTwigCommand
{
    /**
     * Dependency injection.
     *
     * @param FilesystemLoader $loader
     */
    public function __construct(protected FilesystemLoader $loader)
    {
    }

    /**
     * The `debug:twig` command.
     * List all twig namespaces to help debugging.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Twig Namespaces');

        foreach ($this->loader->getNamespaces() as $namespace) {
            $slug = ($namespace === '__main__') ? '<comment>Main paths</comment>' : "<info>@$namespace</info>";
            $io->writeln($slug);
            $io->listing($this->loader->getPaths($namespace));
        }

        return Command::SUCCESS;
    }
}
