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

use Exception;
use Illuminate\Database\Capsule\Manager as Capsule;
use Psr\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;
use UserFrosting\Fortress\RequestSchema;
use UserFrosting\Fortress\RequestSchema\RequestSchemaInterface;
use UserFrosting\Fortress\Transformer\RequestDataTransformer;
use UserFrosting\Fortress\Validator\ServerSideValidator;
use UserFrosting\I18n\Translator;
use UserFrosting\Sprinkle\Account\Bakery\Exception\BakeryError;
use UserFrosting\Sprinkle\Account\Bakery\Exception\BakeryNote;
use UserFrosting\Sprinkle\Account\Database\Migrations\v400\RolesTable;
use UserFrosting\Sprinkle\Account\Database\Migrations\v400\RoleUsersTable;
use UserFrosting\Sprinkle\Account\Database\Migrations\v400\UsersTable;
use UserFrosting\Sprinkle\Account\Database\Models\Interfaces\UserInterface;
use UserFrosting\Sprinkle\Account\Database\Models\User;
use UserFrosting\Sprinkle\Account\Event\UserCreatedEvent;
use UserFrosting\Sprinkle\Account\Exceptions\AccountException;
use UserFrosting\Sprinkle\Account\Log\AccountActivityTypes;
use UserFrosting\Sprinkle\Account\Log\ActivityRecorderInterface;
use UserFrosting\Sprinkle\Account\Validators\UserValidation;
use UserFrosting\Sprinkle\Core\Bakery\Helper\DatabaseTest;
use UserFrosting\Sprinkle\Core\Database\Migrator\MigrationRepositoryInterface;
use UserFrosting\Support\Message\UserMessage;

#[AsCommand(
    name: 'create:user',
    description: 'Create a new user account.'
)]
class CreateUser
{
    use DatabaseTest;

    /**
     * @var string Request schema to use to validate data.
     */
    protected string $schema = 'schema://requests/register.yaml';

    /**
     * @var class-string[] Migration dependencies for this command to work
     */
    protected array $dependencies = [
        UsersTable::class,
        RolesTable::class,
        RoleUsersTable::class,
    ];

    /**
     * @var string The command name; as property so class can be reused.
     */
    protected string $commandTitle = 'Creating new user account';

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
     */
    public function __construct(
        protected MigrationRepositoryInterface $repository,
        protected UserValidation $userValidation,
        protected UserInterface $userModel,
        protected EventDispatcherInterface $eventDispatcher,
        protected ActivityRecorderInterface $logger,
        protected Capsule $capsule,
        protected Config $config,
        protected Translator $translator,
        protected RequestDataTransformer $transformer,
        protected ServerSideValidator $validator,
    ) {
    }

    /**
     * The `create:user` command.
     * Create a new user account.
     *
     * @param SymfonyStyle $io        SymfonyStyle helper for command input and output.
     * @param string|bool  $username  The user username; pass false to prompt interactively.
     * @param string|bool  $email     The user email; pass false to prompt interactively.
     * @param string|bool  $password  The user password; pass false to prompt interactively.
     * @param string|bool  $firstName The user first name; pass false to prompt interactively.
     * @param string|bool  $lastName  The user last name; pass false to prompt interactively.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'The user username')]
        string|bool $username = false,
        #[Option(description: 'The user email')]
        string|bool $email = false,
        #[Option(description: 'The user password')]
        string|bool $password = false,
        #[Option(name: 'firstName', description: 'The user first name')]
        string|bool $firstName = false,
        #[Option(name: 'lastName', description: 'The user last name')]
        string|bool $lastName = false,
    ): int {
        // Display header,
        $io->title($this->commandTitle);

        // Validate requirements before running command.
        try {
            $this->validateRequirements($io);
        } catch (BakeryError $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        } catch (BakeryNote $e) {
            $io->note($e->getMessage());

            return Command::SUCCESS;
        }

        // Compile all the data.
        $io->writeln("Please answer the following questions to create the user:\n");
        $schema = $this->getSchema();
        $ignoreInputOptions = false;

        while (true) {
            $data = $this->getUserData($io, [
                'username'  => $username,
                'email'     => $email,
                'password'  => $password,
                'firstName' => $firstName,
                'lastName'  => $lastName,
            ], $ignoreInputOptions);

            // Load the request schema, data transformer and validate data
            $data = $this->transformer->transform($schema, $data);
            $errors = $this->validator->validate($schema, $data);
            if (count($errors) === 0) {
                break;
            }

            foreach ($errors as $error) {
                $io->error($error);
            }

            $io->note('Validation failed. Please try again.');

            // If invalid data came from CLI options, prompt the user instead of
            // looping forever with the same invalid values.
            $ignoreInputOptions = true;
        }

        // Create model and validate.
        $user = new $this->userModel($data);

        // Try validation. Exceptions will be thrown if it fails.
        try {
            $this->userValidation->validate($user);
        } catch (AccountException $e) {
            $title = $this->translateExceptionPart($e->getTitle());
            $description = $this->translateExceptionPart($e->getDescription());
            $io->error("$title: $description");

            return Command::FAILURE;
        }

        // Ok, now we've got the info and we can create the new user.
        $io->write("\n<info>Saving the user data...</info>");

        $user = $this->capsule->getConnection()->transaction(function () use ($user) {
            $user->save();

            // Dispatch UserCreatedEvent
            $event = new UserCreatedEvent($user);
            $this->eventDispatcher->dispatch($event);
            $user = $event->user;

            // Create activity record
            $this->logger->record(
                user: null,
                type: AccountActivityTypes::CREATE,
                subject: $user
            );

            return $user;
        });

        $io->success('User creation successful!');

        return Command::SUCCESS;
    }

    /**
     * Validate the requirements for creating a user.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     *
     * @throws BakeryError if requirements are not met
     * @throws BakeryNote  if command execution should be skipped without failure
     */
    protected function validateRequirements(SymfonyStyle $io): void
    {
        // Check the database and migration status. testDB will throw an exception if it fails.
        // We then rethrow as an Bakery Error.
        try {
            $io->writeln('<info>Testing database connection</info>', OutputInterface::VERBOSITY_VERBOSE);
            $this->testDB($this->capsule);
            $io->writeln('Ok', OutputInterface::VERBOSITY_VERBOSE);
        } catch (Exception $e) {
            throw new BakeryError($e->getMessage());
        }

        // Need migration table
        if (!$this->repository->exists()) {
            throw new BakeryError("Migrations doesn't appear to have been run! Make sure the database is properly migrated by using the `php bakery migrate` command.");
        }

        // Make sure the required migrations have been run
        foreach ($this->dependencies as $migration) {
            if (!$this->repository->has($migration)) {
                throw new BakeryError("Migration `$migration` doesn't appear to have been run! Make sure all migrations are up to date by using the `php bakery migrate` command.");
            }
        }
    }

    /**
     * Get field from input options, or ask user to enter it otherwise.
     *
     * @param SymfonyStyle $io                 SymfonyStyle helper for command input and output.
     * @param string|bool  $inputOption
     * @param string       $field
     * @param string       $question
     * @param bool         $hidden
     * @param bool         $ignoreInputOptions
     *
     * @return string
     */
    protected function getField(
        SymfonyStyle $io,
        string|bool $inputOption,
        string $field,
        string $question,
        bool $hidden = false,
        bool $ignoreInputOptions = false,
    ): string {
        if (!$ignoreInputOptions && is_string($inputOption) && $inputOption !== '') {
            return $inputOption;
        }

        $value = ($hidden) ? $io->askHidden($question) : $io->ask($question);

        if (!is_string($value) || $value === '') {
            $io->error("You must enter a string value for $field");

            return $this->getField($io, $inputOption, $field, $question, $hidden, $ignoreInputOptions);
        }

        return $value;
    }

    /**
     * Load the request schema.
     *
     * @return RequestSchemaInterface
     */
    protected function getSchema(): RequestSchemaInterface
    {
        $schema = new RequestSchema($this->schema);
        $schema->set('password.validators.length.min', $this->config->get('site.password.length.min'));
        $schema->set('password.validators.length.max', $this->config->get('site.password.length.max'));
        $schema->set('passwordc.validators.length.min', $this->config->get('site.password.length.min'));
        $schema->set('passwordc.validators.length.max', $this->config->get('site.password.length.max'));

        return $schema;
    }

    /**
     * Get the user data from the input.
     *
     * @param array{username: string|bool, email: string|bool, password: string|bool, firstName: string|bool, lastName: string|bool} $options
     * @param bool                                                                                                                   $ignoreInputOptions
     *
     * @return array<string, string|bool>
     */
    protected function getUserData(SymfonyStyle $io, array $options, bool $ignoreInputOptions = false): array
    {
        return [
            'user_name'     => $this->getField($io, $options['username'], 'username', 'Enter username', false, $ignoreInputOptions),
            'password'      => $this->getField($io, $options['password'], 'password', 'Enter password', true, $ignoreInputOptions),
            'passwordc'     => $this->getField($io, $options['password'], 'password', 'Confirm password', true, $ignoreInputOptions),
            'email'         => $this->getField($io, $options['email'], 'email', 'Enter a valid email address', false, $ignoreInputOptions),
            'first_name'    => $this->getField($io, $options['firstName'], 'firstName', 'Enter first name', false, $ignoreInputOptions),
            'last_name'     => $this->getField($io, $options['lastName'], 'lastName', 'Enter last name', false, $ignoreInputOptions),
            'locale'        => $this->config->getString('site.registration.user_defaults.locale', 'en_US'),
            'flag_verified' => true,
            'flag_enabled'  => true,
        ];
    }

    /**
     * Translate a string or UserMessage to a string.
     *
     * @param string|UserMessage $message
     *
     * @return string
     */
    protected function translateExceptionPart(string|UserMessage $message): string
    {
        if ($message instanceof UserMessage) {
            return $this->translator->translate($message->message, $message->parameters);
        }

        return $this->translator->translate($message);
    }
}
