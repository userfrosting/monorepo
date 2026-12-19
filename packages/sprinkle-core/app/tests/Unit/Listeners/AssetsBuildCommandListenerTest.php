<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Tests\Unit\ServicesProvider;

use Mockery;
use Mockery\MockInterface;
use PHPUnit\Framework\TestCase;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Bakery\Event\AssetsBuildCommandEvent;
use UserFrosting\Sprinkle\Core\Listeners\AssetsBuildCommandListener;

class AssetsBuildCommandListenerTest extends TestCase
{
    /**
     * @dataProvider viteModeProvider
     *
     * @param string[] $expected
     * @param bool     $viteDev
     */
    public function testForVite(array $expected, bool $viteDev): void
    {
        /** @var Config&MockInterface */
        $config = Mockery::mock(Config::class)
            ->shouldReceive('getBool')->with('assets.vite.dev', true)->andReturn($viteDev)
            ->getMock();

        $event = new AssetsBuildCommandEvent();

        $listener = new AssetsBuildCommandListener($config);
        $listener($event);

        $this->assertSame($expected, $event->getCommands());
    }

    /**
     * @return array<string|string[]|bool>[]
     */
    public static function viteModeProvider(): array
    {
        return [
            [['assets:install'], true],
            [['assets:install', 'assets:vite'], false],
        ];
    }
}
