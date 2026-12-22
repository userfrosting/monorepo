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
use UserFrosting\Sprinkle\SprinkleManager;
use UserFrosting\Sprinkle\SprinkleRecipe;

/**
 * Sprinkle:list CLI tool.
 */
#[AsCommand(
    name: 'sprinkle:list',
    description: 'List all available sprinkles and their params'
)]
class SprinkleListCommand
{
    /**
     * @var string[] The table header
     */
    protected $headers = ['Sprinkle', 'Namespace', 'Path'];

    /**
     * Dependency injection.
     *
     * @param SprinkleManager $sprinkleManager
     */
    public function __construct(protected SprinkleManager $sprinkleManager)
    {
    }

    /**
     * The `sprinkle:list` command.
     * List all available sprinkles and their params.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Loaded Sprinkles');

        // Get sprinkle list and Compile the routes into a displayable format.
        $sprinkles = $this->sprinkleManager->getSprinkles();
        $sprinklesTable = array_map([$this, 'mapSprinkle'], $sprinkles);

        // Display table
        $io->table($this->headers, $sprinklesTable);

        return Command::SUCCESS;
    }

    /**
     * Map Sprinkle Class into table.
     *
     * @param SprinkleRecipe $sprinkle
     *
     * @return string[]
     */
    protected function mapSprinkle(SprinkleRecipe $sprinkle): array
    {
        return [
            'sprinkle'  => $sprinkle->getName(),
            'class'     => $sprinkle::class,
            'path'      => $sprinkle->getPath(),
        ];
    }
}
