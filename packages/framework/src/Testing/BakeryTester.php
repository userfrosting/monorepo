<?php

/*
 * UserFrosting Framework (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/framework
 * @copyright Copyright (c) 2013-2024 Alexander Weissman, Louis Charette, Jordan Mele
 * @license   https://github.com/userfrosting/framework/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Testing;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Trait that provide `runCommand` method to test Bakery commands.
 * Requires the CI (\UserFrosting\Testing\TestCase).
 */
class BakeryTester
{
    /**
     * Execute Bakery command.
     *
     * @param callable|Command $command   Commands to test.
     * @param mixed[]          $input     An array of command arguments and options
     * @param list<string>     $userInput An array of strings representing each input passed to the command input stream
     *
     * @return CommandTester
     */
    public static function runCommand(
        callable|Command $command,
        array $input = [],
        array $userInput = [],
        int $verbosity = OutputInterface::VERBOSITY_NORMAL,
    ): CommandTester {
        // Create command tester
        $commandTester = new CommandTester($command);

        // Set user input
        if (count($userInput) !== 0) {
            $commandTester->setInputs($userInput);
        }

        // Execute command
        $commandTester->execute($input, ['verbosity' => $verbosity]);

        return $commandTester;
    }
}
