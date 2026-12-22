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
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;
use UserFrosting\Support\DotenvEditor\DotenvEditor;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

/**
 * Helper command to setup mail config in .env file.
 */
#[AsCommand(
    name: 'setup:mail',
    aliases: ['setup:smtp'],
    description: 'UserFrosting Mail Configuration Wizard',
    help: 'Helper command to setup outgoing email configuration. This can also be done manually by editing the <comment>app/.env</comment> file or using global server environment variables.',
)]
class SetupMailCommand
{
    /**
     * @var string Path to the .env file
     */
    protected string $envPath = 'sprinkles://.env';

    /**
     * @var string SMTP setup string
     */
    private const Setup_SMTP = 'SMTP Server';

    /**
     * @var string Gmail setup string
     */
    private const Setup_Gmail = 'Gmail';

    /**
     * @var string Native mail setup string
     */
    private const Setup_Native = 'Native Mail';

    /**
     * @var string No email setup string
     */
    private const Setup_None = 'No email support';

    /**
     * Dependency injection.
     *
     * @param ResourceLocatorInterface $locator
     * @param Config                   $config
     * @param DotenvEditor             $dotenvEditor
     */
    public function __construct(
        protected ResourceLocatorInterface $locator,
        protected Config $config,
        protected DotenvEditor $dotenvEditor,
    ) {
    }

    /**
     * The `setup:mail` command.
     * UserFrosting Mail Configuration Wizard.
     *
     * @param SymfonyStyle $io           SymfonyStyle helper for command input and output.
     * @param bool         $force        Option: Force setup if SMTP appears to be already configured; default is false.
     * @param string|bool  $smtpHost     Option: The SMTP server hostname; pass false to prompt interactively.
     * @param string|bool  $smtpUser     Option: The SMTP server user; pass false to prompt interactively.
     * @param string|bool  $smtpPassword Option: The SMTP server password; pass false to prompt interactively.
     * @param string|bool  $smtpPort     Option: The SMTP server port; pass false to prompt interactively.
     * @param string|bool  $smtpAuth     Option: The SMTP server authentication; pass false to prompt interactively.
     * @param string|bool  $smtpSecure   Option: The SMTP server security type; pass false to prompt interactively.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Force setup if SMTP appears to be already configured')]
        bool $force = false,
        #[Option(name: 'smtp_host', description: 'The SMTP server hostname')]
        string|bool $smtpHost = false,
        #[Option(name: 'smtp_user', description: 'The SMTP server user')]
        string|bool $smtpUser = false,
        #[Option(name: 'smtp_password', description: 'The SMTP server password')]
        string|bool $smtpPassword = false,
        #[Option(name: 'smtp_port', description: 'The SMTP server port')]
        string|bool $smtpPort = false,
        #[Option(name: 'smtp_auth', description: 'The SMTP server authentication')]
        string|bool $smtpAuth = false,
        #[Option(name: 'smtp_secure', description: 'The SMTP server security type')]
        string|bool $smtpSecure = false,
    ): int {
        // Display header,
        $io->title("UserFrosting's Mail Setup Wizard");

        // Get env file path
        try {
            $envPath = $this->getEnvPath();
        } catch (Exception $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        // Get an instance of the DotenvEditor, then save to make sure empty
        // file is created if none exist before reading it.
        $this->dotenvEditor->load($envPath);
        $this->dotenvEditor->save();

        // Display config in verbose mode
        if ($io->isVerbose()) {
            $this->displayConfig($io);
        }

        // Get command options
        // Check if db is already setup
        if ($force === false && $this->isSmtpConfigured()) {
            $io->note('Mail appears to be already setup in .env file. Use the `php bakery setup:mail --force` command to run setup again.');

            return Command::SUCCESS;
        }

        // There may be some custom config or global env values defined on the server.
        // We'll check for that and ask for confirmation in this case.
        if ($this->compareEnvToConfig()) {
            $io->warning("Current mail configuration from config service differ from the configuration defined in `$envPath`. Configuration might not use environment variables, or a global system environment variables might be defined. It might not be required to setup mail again.");

            if (!$io->confirm('Continue with mail setup?', false)) {
                return Command::SUCCESS;
            }
        }

        // Display debug data in verbose mode.
        if ($io->isVerbose()) {
            $io->note("Mail configuration and SMTP credentials will be saved in `{$envPath}`");
        }

        // Ask for SMTP info
        $options = [
            'smtp_host'     => $smtpHost,
            'smtp_user'     => $smtpUser,
            'smtp_password' => $smtpPassword,
            'smtp_port'     => $smtpPort,
            'smtp_auth'     => $smtpAuth,
            'smtp_secure'   => $smtpSecure,
        ];
        $params = $this->askForMailMethod($io, $options);

        // Time to save
        $io->section('Saving data');
        foreach ($params as $key => $value) {
            $this->dotenvEditor->setKey($key, $value);
        }
        $this->dotenvEditor->save();

        // Success
        $io->success("Mail configuration saved to `$envPath`.\nYou can test outgoing mail using `test:mail` command.");

        return Command::SUCCESS;
    }

    /**
     * Ask with setup method to use.
     *
     * @param array<string, string|bool> $options
     *
     * @return array<string, string> The SMTP connection info
     */
    protected function askForMailMethod(SymfonyStyle $io, array $options): array
    {
        // If the user defined any of the command argument, skip right to SMTP method
        foreach ($options as $option) {
            if (is_string($option) && $option !== '') {
                return $this->askForSmtp($io, $options);
            }
        }

        // Display nice explanation and ask which method to use
        $io->write("In order to send registration emails, UserFrosting requires an outgoing mail server. When using UserFrosting in a production environment, a SMTP server should be used. A Gmail account or native mail command can be used when on a local dev environment. You can also choose to not setup an outgoing mail server at the moment, but account registration won't work. You can always re-run this command using the `--force` option or edit the configuration if you have problems sending email later.");

        // Ask which method to use
        $choice = $io->choice('Select setup method', [
            self::Setup_SMTP,
            self::Setup_Gmail,
            self::Setup_Native,
            self::Setup_None,
        ], self::Setup_SMTP);

        // @phpstan-ignore-next-line : $choice can only be one of the choices above, no need for default.
        return match ($choice) {
            self::Setup_SMTP   => $this->askForSmtp($io, $options),
            self::Setup_Gmail  => $this->askForGmail($io, $options),
            self::Setup_Native => $this->askForNative($io, $options),
            self::Setup_None   => $this->askForNone($io, $options),
        };
    }

    /**
     * Ask for SMTP credential.
     *
     * @param array<string, string|bool> $options Command options
     *
     * @return array<string, string> The SMTP connection info
     */
    protected function askForSmtp(SymfonyStyle $io, array $options): array
    {
        // Get options
        $host = is_string($options['smtp_host']) ? $options['smtp_host'] : '';
        $user = is_string($options['smtp_user']) ? $options['smtp_user'] : '';
        $password = is_string($options['smtp_password']) ? $options['smtp_password'] : '';
        $port = is_string($options['smtp_port']) ? $options['smtp_port'] : '';
        $auth = is_string($options['smtp_auth']) ? $options['smtp_auth'] : '';
        $secure = is_string($options['smtp_secure']) ? $options['smtp_secure'] : '';

        // Validate options, if not set, ask for them// Ask for the smtp values now
        $host = ($host !== '') ? $host : $io->ask('SMTP Server Host', 'host.example.com');
        $user = ($user !== '') ? $user : $io->ask('SMTP Server User', 'relay@example.com');
        $password = ($password !== '') ? $password : $io->askHidden('SMTP Server Password', function ($password) {
            // Use custom validator to accept empty password
            return $password;
        });
        $port = ($port !== '') ? $port : $io->ask('SMTP Server Port', '587');
        $auth = ($auth !== '') ? $auth : $io->confirm('SMTP Server Authentication', true);
        $secure = ($secure !== '') ? $secure : $io->choice('SMTP Server Security type', ['tls', 'ssl', 'Other...'], 'tls');

        // Ask for custom input if 'other' was chosen
        if ($secure === 'Other...') {
            $secure = $io->ask('Enter custom SMTP Server Security type');
        }

        return [
            'MAIL_MAILER'   => 'smtp',
            'SMTP_HOST'     => strval($host),
            'SMTP_USER'     => strval($user),
            'SMTP_PASSWORD' => strval($password),
            'SMTP_PORT'     => strval($port),
            'SMTP_AUTH'     => ((bool) $auth) ? 'true' : 'false',
            'SMTP_SECURE'   => strval($secure),
        ];
    }

    /**
     * Ask for Gmail.
     *
     * @param array<string, string|bool> $options Command options
     *
     * @return array<string, string> The SMTP connection info
     */
    protected function askForGmail(SymfonyStyle $io, array $options): array
    {
        // Get options
        $user = is_string($options['smtp_user']) ? $options['smtp_user'] : '';
        $password = is_string($options['smtp_password']) ? $options['smtp_password'] : '';

        // Validate options, if not set, ask for them
        $user = ($user !== '') ? $user : $io->ask('Your full Gmail (e.g. example@gmail.com)');
        $password = ($password !== '') ? $password : $io->askHidden('Your Gmail password', function ($password) {
            // Use custom validator to accept empty password
            return $password;
        });

        return [
            'MAIL_MAILER'   => 'smtp',
            'SMTP_HOST'     => 'smtp.gmail.com',
            'SMTP_USER'     => strval($user),
            'SMTP_PASSWORD' => strval($password),
        ];
    }

    /**
     * Process the "native mail" setup option.
     *
     * @param array<string, string|bool> $options
     *
     * @return array<string, string> The SMTP connection info
     */
    protected function askForNative(SymfonyStyle $io, array $options): array
    {
        // Display big warning and confirmation
        $io->warning('Native mail function should only be used locally, inside containers or for development purposes.');

        if ($io->confirm('Continue ?', false)) {
            return [
                'MAIL_MAILER'   => 'mail',
                'SMTP_HOST'     => '',
                'SMTP_USER'     => '',
                'SMTP_PASSWORD' => '',
                'SMTP_PORT'     => '',
                'SMTP_AUTH'     => '',
                'SMTP_SECURE'   => '',
            ];
        } else {
            return $this->askForMailMethod($io, $options);
        }
    }

    /**
     * Process the "no email support" setup option.
     *
     * @param array<string, string|bool> $options
     *
     * @return array<string, string> The SMTP connection info
     */
    protected function askForNone(SymfonyStyle $io, array $options): array
    {
        // Display big warning and confirmation
        $io->warning("By not setting up any outgoing mail server, public account registration won't work.");

        if ($io->confirm('Continue ?', false)) {
            return [
                'MAIL_MAILER'   => 'smtp',
                'SMTP_HOST'     => '',
                'SMTP_USER'     => '',
                'SMTP_PASSWORD' => '',
                'SMTP_PORT'     => '',
                'SMTP_AUTH'     => '',
                'SMTP_SECURE'   => '',
            ];
        } else {
            return $this->askForMailMethod($io, $options);
        }
    }

    /**
     * Check if SMTP host is defined or not, either in the env or config.
     * Note the host is the only one required to be defined in every scenario.
     *
     * @return bool true if SMTP_HOST is configured.
     */
    protected function isSmtpConfigured(): bool
    {
        $mailer = $this->dotenvEditor->keyExists('MAIL_MAILER') ? $this->dotenvEditor->getValue('MAIL_MAILER') : $this->config->get('mail.mailer');
        $host = $this->dotenvEditor->keyExists('SMTP_HOST') ? $this->dotenvEditor->getValue('SMTP_HOST') : $this->config->get('mail.host');

        if ($mailer === 'mail' || $mailer === 'smtp' && $host !== '' && $host !== null) {
            return true;
        } else {
            return false;
        }
    }

    /**
     * Returns the path to the .env file.
     *
     * @return string
     */
    protected function getEnvPath(): string
    {
        $path = $this->locator->findResource($this->envPath, all: true);

        if ($path === null) {
            throw new Exception('Could not find .env file');
        }

        return $path;
    }

    /**
     * There may be some custom config or global env values defined on the server.
     * We'll returns true if config doesn't match .env file params and ask for
     * confirmation in this case.
     *
     * @return bool
     */
    protected function compareEnvToConfig(): bool
    {
        // Get env keys. Use the config default if not defined.
        // This way, if the DOTENV is defined, it's value will be compared to
        // the config. Otherwise, the config default will be compare to itself.
        $env = [
            'MAIL_MAILER'   => ($this->dotenvEditor->keyExists('MAIL_MAILER')) ? $this->dotenvEditor->getValue('MAIL_MAILER') : $this->config->get('mail.mailer'),
            'SMTP_HOST'     => ($this->dotenvEditor->keyExists('SMTP_HOST')) ? $this->dotenvEditor->getValue('SMTP_HOST') : $this->config->get('mail.host'),
            'SMTP_USER'     => ($this->dotenvEditor->keyExists('SMTP_USER')) ? $this->dotenvEditor->getValue('SMTP_USER') : $this->config->get('mail.user'),
            'SMTP_PASSWORD' => ($this->dotenvEditor->keyExists('SMTP_PASSWORD')) ? $this->dotenvEditor->getValue('SMTP_PASSWORD') : $this->config->get('mail.password'),
            'SMTP_PORT'     => ($this->dotenvEditor->keyExists('SMTP_PORT')) ? $this->dotenvEditor->getValue('SMTP_PORT') : $this->config->get('mail.port'),
            'SMTP_AUTH'     => ($this->dotenvEditor->keyExists('SMTP_AUTH')) ? $this->dotenvEditor->getValue('SMTP_AUTH') : $this->config->get('mail.auth'),
            'SMTP_SECURE'   => ($this->dotenvEditor->keyExists('SMTP_SECURE')) ? $this->dotenvEditor->getValue('SMTP_SECURE') : $this->config->get('mail.secure'),
        ];

        return (string) $this->config->get('mail.mailer') !== (string) $env['MAIL_MAILER'] ||
            (string) $this->config->get('mail.host') !== (string) $env['SMTP_HOST'] ||
            (string) $this->config->get('mail.username') !== (string) $env['SMTP_USER'] ||
            (string) $this->config->get('mail.password') !== (string) $env['SMTP_PASSWORD'] ||
            (string) $this->config->get('mail.port') !== (string) $env['SMTP_PORT'] ||
            (string) $this->config->get('mail.auth') !== (string) $env['SMTP_AUTH'] ||
            (string) $this->config->get('mail.secure') !== (string) $env['SMTP_SECURE'];
    }

    /**
     * Display current mail config, comparing the config file to the .env file.
     */
    protected function displayConfig(SymfonyStyle $io): void
    {
        $io->section('Current Configuration');

        // Get keys
        $env = [
            'MAIL_MAILER'   => ($this->dotenvEditor->keyExists('MAIL_MAILER')) ? $this->dotenvEditor->getValue('MAIL_MAILER') : 'smtp',
            'SMTP_HOST'     => ($this->dotenvEditor->keyExists('SMTP_HOST')) ? $this->dotenvEditor->getValue('SMTP_HOST') : '',
            'SMTP_USER'     => ($this->dotenvEditor->keyExists('SMTP_USER')) ? $this->dotenvEditor->getValue('SMTP_USER') : '',
            'SMTP_PASSWORD' => ($this->dotenvEditor->keyExists('SMTP_PASSWORD')) ? '*********' : '',
            'SMTP_PORT'     => ($this->dotenvEditor->keyExists('SMTP_PORT')) ? $this->dotenvEditor->getValue('SMTP_PORT') : '',
            'SMTP_AUTH'     => ($this->dotenvEditor->keyExists('SMTP_AUTH')) ? $this->dotenvEditor->getValue('SMTP_AUTH') : '',
            'SMTP_SECURE'   => ($this->dotenvEditor->keyExists('SMTP_SECURE')) ? $this->dotenvEditor->getValue('SMTP_SECURE') : '',
        ];

        // Format Password from env & config for display
        $password = (is_string($this->config->get('mail.password')) && $this->config->get('mail.password') !== '') ? '*********' : '';

        $io->table(['Param', 'Config', 'Env'], [
            ['MAILER', $this->config->get('mail.mailer'), $env['MAIL_MAILER']],
            ['HOST', $this->config->get('mail.host'), $env['SMTP_HOST']],
            ['USERNAME', $this->config->get('mail.username'), $env['SMTP_USER']],
            ['PASSWORD', $password, $env['SMTP_PASSWORD']],
            ['PORT', $this->config->get('mail.port'), $env['SMTP_PORT']],
            ['AUTH', $this->config->get('mail.auth'), $env['SMTP_AUTH']],
            ['SECURE', $this->config->get('mail.secure'), $env['SMTP_SECURE']],
        ]);
    }
}
