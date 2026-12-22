<?php

/*
 * UserFrosting (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/UserFrosting
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/UserFrosting/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\App\Bakery;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Sample Bakery command.
 *
 * N.B.: This file is sage to edit or delete. If you delete this class, don't
 *       forget to delete the corresponding entry in the Sprinkle Recipe!
 */
#[AsCommand(
    name: 'hello',
    description: 'Show hello world message'
)]
class HelloCommand
{
    /**
     * The `hello` command.
     * Shows hello world message.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io): int
    {
        $io->title('Hello !');
        $io->success('Hello world');

        return Command::SUCCESS;
    }
}
