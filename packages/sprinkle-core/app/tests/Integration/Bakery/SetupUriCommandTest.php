<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Tests\Integration\Bakery;

use Mockery;
use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Bakery\SetupUriCommand;
use UserFrosting\Sprinkle\Core\Core;
use UserFrosting\Sprinkle\Core\Tests\CoreTestCase;
use UserFrosting\Support\DotenvEditor\DotenvEditor;
use UserFrosting\Testing\BakeryTester;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

class SetupUriCommandTest extends CoreTestCase
{
    use MockeryPHPUnitIntegration;

    protected string $envPath;

    public function setUp(): void
    {
        parent::setUp();

        $this->envPath = tempnam(sys_get_temp_dir(), 'uf-uri-env-');
        file_put_contents($this->envPath, "UF_MODE=production\n");

        $locator = Mockery::mock(ResourceLocatorInterface::class);
        $locator->shouldReceive('findResource')
            ->with('sprinkles://.env', true, true)
            ->zeroOrMoreTimes()
            ->andReturn($this->envPath);
        $this->getContainer()->set(ResourceLocatorInterface::class, $locator);
        $this->getContainer()->set('UF_MODE', 'production');
        $this->getContainer()->get(Config::class)->set('site.uri.public', null);
    }

    public function tearDown(): void
    {
        @unlink($this->envPath);

        parent::tearDown();
    }

    public function testPromptsAndPersistsMissingUri(): void
    {
        $uri = 'https://example.test';
        $result = BakeryTester::runCommand(
            $this->getService(SetupUriCommand::class),
            userInput: [$uri]
        );

        $this->assertSame(0, $result->getStatusCode(), $result->getDisplay());
        $this->assertSame($uri, $this->readPublicUri());
        $this->assertSame($uri, $this->getContainer()->get(Config::class)->get('site.uri.public'));
    }

    public function testSkipsWhenUriIsAlreadyConfigured(): void
    {
        $uri = 'https://configured.example';
        $this->getContainer()->get(Config::class)->set('site.uri.public', $uri);

        $result = BakeryTester::runCommand($this->getService(SetupUriCommand::class));

        $this->assertSame(0, $result->getStatusCode(), $result->getDisplay());
        $this->assertStringContainsString('already configured', $result->getDisplay());
        $this->assertSame('', $this->readPublicUri());
    }

    public function testUsesUriAlreadySavedInEnvFile(): void
    {
        $uri = 'https://configured.example';
        file_put_contents($this->envPath, "UF_MODE=production\nURI_PUBLIC=\"$uri\"\n");

        $result = BakeryTester::runCommand($this->getService(SetupUriCommand::class));

        $this->assertSame(0, $result->getStatusCode(), $result->getDisplay());
        $this->assertStringContainsString('already configured', $result->getDisplay());
        $this->assertSame($uri, $this->getContainer()->get(Config::class)->get('site.uri.public'));
    }

    public function testSkipsOutsideProduction(): void
    {
        $this->getContainer()->set('UF_MODE', 'debug');

        $result = BakeryTester::runCommand($this->getService(SetupUriCommand::class));

        $this->assertSame(0, $result->getStatusCode(), $result->getDisplay());
        $this->assertStringContainsString('Skipping public URI setup outside production.', $result->getDisplay());
        $this->assertSame('', $this->readPublicUri());
    }

    public function testForceReplacesExistingUriInDevelopment(): void
    {
        $existingUri = 'https://old.example';
        $uri = 'https://new.example';
        file_put_contents($this->envPath, "UF_MODE=debug\nURI_PUBLIC=\"$existingUri\"\n");
        $this->getContainer()->set('UF_MODE', 'debug');
        $this->getContainer()->get(Config::class)->set('site.uri.public', $existingUri);

        $result = BakeryTester::runCommand(
            $this->getService(SetupUriCommand::class),
            input: ['--force' => true],
            userInput: [$uri]
        );

        $this->assertSame(0, $result->getStatusCode(), $result->getDisplay());
        $this->assertSame($uri, $this->readPublicUri());
        $this->assertSame($uri, $this->getContainer()->get(Config::class)->get('site.uri.public'));
    }

    public function testDisplaysEnvPathInVerboseMode(): void
    {
        $uri = 'https://example.test';
        $result = BakeryTester::runCommand(
            $this->getService(SetupUriCommand::class),
            input: ['uri' => $uri],
            verbosity: OutputInterface::VERBOSITY_VERBOSE
        );

        $this->assertSame(0, $result->getStatusCode(), $result->getDisplay());
        $this->assertStringContainsString('Environment mode will be saved in', $result->getDisplay());
        $this->assertSame($uri, $this->readPublicUri());
    }

    public function testFailsWhenEnvFileCannotBeFound(): void
    {
        $locator = Mockery::mock(ResourceLocatorInterface::class);
        $locator->shouldReceive('findResource')
            ->with('sprinkles://.env', true, true)
            ->once()
            ->andReturn(null);
        $this->getContainer()->set(ResourceLocatorInterface::class, $locator);

        $result = BakeryTester::runCommand($this->getService(SetupUriCommand::class));

        $this->assertSame(1, $result->getStatusCode());
        $this->assertStringContainsString('Could not find .env file', $result->getDisplay());
    }

    public function testFailsWithoutUriInNonInteractiveMode(): void
    {
        $tester = new CommandTester($this->getService(SetupUriCommand::class));
        $tester->execute([], ['interactive' => false]);

        $this->assertSame(1, $tester->getStatusCode());
        $this->assertStringContainsString('Provide URI_PUBLIC', $tester->getDisplay());
        $this->assertSame('', $this->readPublicUri());
    }

    public function testFailsWhenEnvFileCannotBeSaved(): void
    {
        $uri = 'https://example.test';
        $dotenvEditor = Mockery::mock(DotenvEditor::class);
        $dotenvEditor->shouldReceive('load')->once()->with($this->envPath)->andReturnSelf();
        $dotenvEditor->shouldReceive('getValue')->once()->with('URI_PUBLIC')->andReturn(null);
        $dotenvEditor->shouldReceive('setKey')->once()->with('URI_PUBLIC', $uri)->andReturnSelf();
        $dotenvEditor->shouldReceive('save')->once()->andThrow(new \RuntimeException('Unable to save .env file'));
        $this->getContainer()->set(DotenvEditor::class, $dotenvEditor);

        $result = BakeryTester::runCommand(
            $this->getService(SetupUriCommand::class),
            input: ['uri' => $uri]
        );

        $this->assertSame(1, $result->getStatusCode());
        $this->assertStringContainsString('Unable to save .env file', $result->getDisplay());
    }

    public function testRejectsInvalidUri(): void
    {
        $result = BakeryTester::runCommand(
            $this->getService(SetupUriCommand::class),
            userInput: ['not a URL']
        );

        $this->assertSame(1, $result->getStatusCode());
        $this->assertStringContainsString('absolute HTTP or HTTPS URL', $result->getDisplay());
        $this->assertSame('', $this->readPublicUri());
    }

    public function testCoreRegistersCommand(): void
    {
        $this->assertContains(SetupUriCommand::class, (new Core())->getBakeryCommands());
    }

    private function readPublicUri(): string
    {
        $dotenvEditor = new DotenvEditor();
        $dotenvEditor->load($this->envPath);
        $value = $dotenvEditor->getValue('URI_PUBLIC');

        return is_string($value) ? $value : '';
    }
}
