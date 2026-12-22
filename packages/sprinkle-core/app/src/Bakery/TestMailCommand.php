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

use Carbon\Carbon;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Config\Config;
use UserFrosting\Sprinkle\Core\Mail\EmailRecipient;
use UserFrosting\Sprinkle\Core\Mail\Mailer;
use UserFrosting\Sprinkle\Core\Mail\StaticMailMessage;

/**
 * Command to test email setup.
 */
#[AsCommand(
    name: 'test:mail',
    description: 'Test mail settings',
    help: 'This command let you test the email sending capability of your UserFrosting setup.',
)]
final class TestMailCommand
{
    /**
     * Dependency injection.
     *
     * @param Config $config
     * @param Mailer $mailer
     */
    public function __construct(
        protected Config $config,
        protected Mailer $mailer,
    ) {
    }

    /**
     * The `test:mail` command.
     * Test mail settings.
     *
     * @param SymfonyStyle $io SymfonyStyle helper for command input and output.
     * @param ?string      $to Option: Email address to send test email to. Use admin contact if omitted.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Email address to send test email to. Use admin contact if omitted.')]
        ?string $to = null,
    ): int {
        $io->title('Testing Email Configuration');

        if ($to === null) {
            $to = $this->config->getString('address_book.admin.email', '');
        }

        $io->writeln("Sending test email to : $to");

        // Create and send email
        $title = $this->config->getString('site.title') . ' - Test email';
        $body = sprintf('A test email has been submitted from %s on %s.', $this->config->getString('site.title'), Carbon::now()->format('Y-m-d H:i:s'));
        $message = new StaticMailMessage($title, $body);
        $message->from($this->config->getArray('address_book.admin', []))
                ->addEmailRecipient(new EmailRecipient($to, $to));

        try {
            $this->mailer->send($message);
        } catch (PHPMailerException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success("Test email sent to $to !");

        return Command::SUCCESS;
    }
}
