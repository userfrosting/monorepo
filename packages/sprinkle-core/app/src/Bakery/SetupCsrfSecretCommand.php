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

use Exception;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Support\DotenvEditor\DotenvEditor;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

/**
 * Initialize or rotate the CSRF signing secret in the application environment.
 */
#[AsCommand(
    name: 'setup:csrf-secret',
    description: 'Initialize the CSRF signing secret',
    help: 'Creates CSRF_SECRET in the application .env file. Existing secrets are preserved unless --force is used.',
)]
class SetupCsrfSecretCommand
{
    /**
     * @var string The path to the environment file
     */
    protected string $envPath = 'sprinkles://.env';

    /**
     * @var string The key for the CSRF secret in the environment file
     */
    protected string $secretKey = 'CSRF_SECRET';

    /**
     * @var int The minimum length for a manually provided secret
     */
    protected int $minimumSecretLength = 32;

    /**
     * Dependency injection.
     *
     * @param ResourceLocatorInterface $locator
     * @param DotenvEditor             $dotenvEditor
     */
    public function __construct(
        protected ResourceLocatorInterface $locator,
        protected DotenvEditor $dotenvEditor,
    ) {
    }

    /**
     * The `setup:csrf-secret` command.
     * Initialize the CSRF signing secret.
     *
     * @param SymfonyStyle   $io     SymfonyStyle helper for command input and output.
     * @param InputInterface $input  Command input.
     * @param ?string        $secret Argument: The CSRF secret; Optional; omit it to generate one or pass an empty value to prompt.
     * @param bool           $force  Option: Replace an existing CSRF secret; defaults to false.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        InputInterface $input,
        #[Argument(description: 'The CSRF secret; omit it to generate one or pass an empty value to prompt')]
        ?string $secret = null,
        #[Option(shortcut: 'f', description: 'Replace an existing CSRF secret')]
        bool $force = false,
    ): int {
        $io->title('CSRF Secret Setup');

        try {
            $envPath = $this->getEnvPath();
        } catch (Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $this->dotenvEditor->load($envPath);
        $existingSecret = $this->dotenvEditor->getValue($this->secretKey);
        if (is_string($existingSecret) && $existingSecret !== '' && !$force) {
            $io->success("CSRF secret is already configured in `$envPath`.");

            return Command::SUCCESS;
        }

        $secret = $this->askForSecret($io, $input, $secret);
        if ($secret === '') {
            $secret = bin2hex(random_bytes(32));
            $source = 'generated';
        } else {
            if (strlen($secret) < $this->minimumSecretLength) {
                $io->error("The CSRF secret must be at least {$this->minimumSecretLength} characters long.");

                return Command::FAILURE;
            }
            $source = 'provided';
        }

        try {
            $this->dotenvEditor->setKey($this->secretKey, $secret);
            $this->dotenvEditor->save();
        } catch (Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $action = $force && $existingSecret !== null && $existingSecret !== '' ? 'rotated' : 'configured';
        $io->success("CSRF secret $action ($source) in `$envPath`.");

        return Command::SUCCESS;
    }

    protected function askForSecret(SymfonyStyle $io, InputInterface $input, ?string $secret): string
    {
        if (is_string($secret) && $secret !== '') {
            return trim($secret);
        }

        if ($secret !== '' || !$input->isInteractive()) {
            return '';
        }

        $secret = $io->askHidden("Enter CSRF secret (minimum {$this->minimumSecretLength} characters; leave empty to generate)");

        return is_string($secret) ? trim($secret) : '';
    }

    protected function getEnvPath(): string
    {
        $path = $this->locator->findResource($this->envPath, all: true);

        if ($path === null) {
            throw new Exception('Could not find .env file');
        }

        return $path;
    }
}
