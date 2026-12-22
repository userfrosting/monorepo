<?php

declare(strict_types=1);

/*
 * UserFrosting Account Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-account
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-account/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Account\Bakery;

use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;
use UserFrosting\Fortress\Transformer\RequestDataTransformer;
use UserFrosting\Fortress\Validator\ServerSideValidator;
use UserFrosting\I18n\Translator;
use UserFrosting\Sprinkle\Account\Bakery\Exception\BakeryNote;
use UserFrosting\Sprinkle\Account\Database\Models\Group;
use UserFrosting\Sprinkle\Account\Database\Models\Interfaces\UserInterface;
use UserFrosting\Sprinkle\Account\Database\Models\Permission;
use UserFrosting\Sprinkle\Account\Database\Models\Role;
use UserFrosting\Sprinkle\Account\Database\Models\User;
use UserFrosting\Sprinkle\Account\Database\Seeds\DefaultGroups;
use UserFrosting\Sprinkle\Account\Database\Seeds\DefaultPermissions;
use UserFrosting\Sprinkle\Account\Database\Seeds\DefaultRoles;
use UserFrosting\Sprinkle\Account\Database\Seeds\UpdatePermissions;
use UserFrosting\Sprinkle\Account\Log\ActivityRecorderInterface;
use UserFrosting\Sprinkle\Account\Validators\UserValidation;
use UserFrosting\Sprinkle\Core\Database\Migrator\MigrationRepositoryInterface;

/**
 * Create root user CLI command. Same as CreateUser, but will abort if the root user already exists.
 * This allows to add this command to the bake command.
 */
#[AsCommand(
    name: 'create:admin-user',
    description: 'Create a new admin (root) user.'
)]
class CreateAdminUser extends CreateUser
{
    /** @var string The command name */
    protected string $commandTitle = 'Creating new admin (root) user';

    /**
     * Dependency injection.
     *
     * @param MigrationRepositoryInterface $repository
     * @param UserValidation               $userValidation
     * @param UserInterface                $userModel
     * @param EventDispatcherInterface     $eventDispatcher
     * @param ActivityRecorderInterface    $logger
     * @param Capsule                      $capsule
     * @param Config                       $config
     * @param Translator                   $translator
     * @param RequestDataTransformer       $transformer
     * @param ServerSideValidator          $validator
     * @param DefaultGroups                $defaultGroups
     * @param DefaultPermissions           $defaultPermissions
     * @param UpdatePermissions            $updatePermissions
     * @param DefaultRoles                 $defaultRoles
     */
    public function __construct(
        MigrationRepositoryInterface $repository,
        UserValidation $userValidation,
        UserInterface $userModel,
        EventDispatcherInterface $eventDispatcher,
        ActivityRecorderInterface $logger,
        Capsule $capsule,
        Config $config,
        Translator $translator,
        RequestDataTransformer $transformer,
        ServerSideValidator $validator,
        protected DefaultGroups $defaultGroups,
        protected DefaultPermissions $defaultPermissions,
        protected UpdatePermissions $updatePermissions,
        protected DefaultRoles $defaultRoles,
    ) {
        parent::__construct(
            $repository,
            $userValidation,
            $userModel,
            $eventDispatcher,
            $logger,
            $capsule,
            $config,
            $translator,
            $transformer,
            $validator,
        );
    }

    /**
     * {@inheritdoc}
     */
    protected function validateRequirements(SymfonyStyle $io): void
    {
        parent::validateRequirements($io);

        // Make sure that there are no users currently in the user table
        // We setup the root account here so it can be done independent of the version check
        // TODO : We should get the id from config.
        if (User::count() > 0) {
            throw new BakeryNote("Table 'users' is not empty. Skipping root account setup.");
        }

        // Run seeds if needed
        if (Group::count() === 0) {
            $io->note('Running default groups seed...');
            $this->defaultGroups->run();
        }
        if (Role::count() === 0) {
            $io->note('Running default roles seed...');
            $this->defaultRoles->run();
        }
        if (Permission::count() === 0) {
            $io->note('Running default permissions seed...');
            $this->defaultPermissions->run();
            $this->updatePermissions->run();
        }
    }
}
