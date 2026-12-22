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
use UserFrosting\Sprinkle\Core\Util\RouteList;

#[AsCommand(
    name: 'route:list',
    description: 'Generate a list of all registered routes'
)]
class RouteListCommand
{
    /**
     * Dependency injection.
     *
     * @param RouteList $routeList
     */
    public function __construct(protected RouteList $routeList)
    {
    }

    /**
     * The `route:list` command.
     * Generate a list of all registered routes.
     *
     * @param SymfonyStyle $io      SymfonyStyle helper for command input and output.      SymfonyStyle helper for command input and output.
     * @param ?string      $method  Option: Filter the routes by method.
     * @param ?string      $name    Option: Filter the routes by name.
     * @param ?string      $uri     Option: Filter the routes by uri.
     * @param ?string      $action  Option: Filter the routes by action.
     * @param bool         $reverse Option: Reverse the ordering of the routes.
     * @param string       $sort    Option: The column (method, uri, name, action) to sort by.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Filter the routes by method.')]
        ?string $method = null,
        #[Option(description: 'Filter the routes by name.')]
        ?string $name = null,
        #[Option(description: 'Filter the routes by uri.')]
        ?string $uri = null,
        #[Option(description: 'Filter the routes by action.')]
        ?string $action = null,
        #[Option(shortcut: 'r', description: 'Reverse the ordering of the routes.')]
        bool $reverse = false,
        #[Option(description: 'The column (method, uri, name, action) to sort by.')]
        string $sort = 'uri',
    ): int {
        $io->title('Registered Routes');

        try {
            $routes = $this->routeList->get(
                $method,
                $name,
                $uri,
                $action,
                $reverse,
                $sort,
            );
        } catch (\Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        // Display error if no routes
        if (count($routes) === 0) {
            $io->warning('No routes found.');

            return Command::FAILURE;
        }

        // Display routes
        $io->table(['Method', 'URI', 'Name', 'Action'], $routes);

        return Command::SUCCESS;
    }
}
