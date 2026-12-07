<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Tests\Unit\Bakery;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Bakery\DebugConfigCommand;
use UserFrosting\Testing\ContainerStub;

class DebugConfigCommandTest extends TestCase
{
    public function testProductionFailsWhenPublicUriIsMissing(): void
    {
        $result = $this->runCommand('production', null);

        $this->assertSame(1, $result->getStatusCode());
        $this->assertStringContainsString('URI_PUBLIC', $result->getDisplay());
        $this->assertStringContainsString('Database config', $result->getDisplay());
    }

    public function testProductionSucceedsWhenPublicUriIsConfigured(): void
    {
        $result = $this->runCommand('production', 'https://example.com');

        $this->assertSame(0, $result->getStatusCode());
        $this->assertStringContainsString('Public URI is configured.', $result->getDisplay());
        $this->assertStringContainsString('Database config', $result->getDisplay());
    }

    public function testSkipsUriCheckOutsideProduction(): void
    {
        $result = $this->runCommand('testing', null);

        $this->assertSame(0, $result->getStatusCode());
        $this->assertStringNotContainsString('URI_PUBLIC', $result->getDisplay());
        $this->assertStringContainsString('Database config', $result->getDisplay());
    }

    private function runCommand(string $envMode, ?string $publicUri): CommandTester
    {
        $container = ContainerStub::create();
        $container->set(Config::class, new Config([
            'db' => [
                'default'     => 'sqlite',
                'connections' => [
                    'sqlite' => [
                        'driver'   => 'sqlite',
                        'host'     => 'localhost',
                        'port'     => null,
                        'database' => ':memory:',
                        'username' => 'root',
                        'password' => null,
                    ],
                ],
            ],
            'site' => [
                'uri' => [
                    'public' => $publicUri,
                ],
            ],
        ]));
        $container->set('UF_MODE', $envMode);

        /** @var DebugConfigCommand */
        $command = $container->get(DebugConfigCommand::class);
        $application = new Application();
        $application->add($command);
        $tester = new CommandTester($command);
        $tester->execute(['command' => 'debug:config']);

        return $tester;
    }
}
