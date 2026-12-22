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
use UserFrosting\Sprinkle\Core\Bakery\Event\DatabasePruneEvent;
use UserFrosting\Sprinkle\Core\Database\Models\Interfaces\PrunableModelInterface;
use UserFrosting\Sprinkle\Core\Database\Models\Session;
use UserFrosting\Sprinkle\Core\Database\Models\Throttle;

/**
 * Prune expired records from database models.
 */
#[AsCommand(
    name: 'clean:database',
    description: 'Prunes expired records from database tables'
)]
class CleanDatabaseCommand
{
    /**
     * Dependency injection.
     *
     * @param EventDispatcherInterface $eventDispatcher
     */
    public function __construct(protected EventDispatcherInterface $eventDispatcher)
    {
    }

    /**
     * The `clean:database` command.
     * Prunes expired records from database tables.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Pruning expired database records');

        $event = new DatabasePruneEvent([
            Session::class,
            Throttle::class,
        ]);
        $this->eventDispatcher->dispatch($event);

        // Start progress bar for each model to be pruned
        $io->progressStart(count($event->getModels()));
        $prunedRecords = [];

        foreach ($event->getModels() as $modelClass) {
            /** @var PrunableModelInterface $model */
            $model = new $modelClass();
            $pruned = $model->pruneAll();
            $modelName = basename(str_replace('\\', '/', $modelClass));
            $prunedRecords[] = sprintf('<info>Pruned %d records from %s</info>', $pruned, $modelName);
            $io->progressAdvance();
        }

        // Display pruned records
        $io->progressFinish();
        $io->listing($prunedRecords);
        $io->success('Database cleanup complete');

        return Command::SUCCESS;
    }
}
