<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Listeners;

use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Bakery\Event\AssetsBuildCommandEvent;

/**
 * Event listener for the AssetsBuildCommand.
 */
class AssetsBuildCommandListener
{
    /**
     * @var string[] Commands to run with Vite
     */
    protected array $viteCommands = [
        'assets:install',
    ];

    public function __construct(protected Config $config)
    {
    }

    /**
     * Handle the AssetsBuildCommandEvent event.
     *
     * @param AssetsBuildCommandEvent $event
     */
    public function __invoke(AssetsBuildCommandEvent $event): void
    {
        $event->addCommands($this->getViteCommands());
    }

    /**
     * Get the list of commands to run when using Vite as the asset bundler.
     *
     * @return string[]
     */
    protected function getViteCommands(): array
    {
        // Add `assets:vite` command if we are not in development mode.
        // This ensures that the Vite productions build is only added when we are in production mode.
        if ($this->config->getBool('assets.vite.dev', true) !== true) {
            if (!in_array('assets:vite', $this->viteCommands, true)) {
                $this->viteCommands[] = 'assets:vite';
            }
        }

        return $this->viteCommands;
    }
}
