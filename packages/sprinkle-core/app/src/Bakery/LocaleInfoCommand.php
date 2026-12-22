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

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\Sprinkle\Core\I18n\SiteLocale;

/**
 * locale:info command.
 * List all available locales.
 */
#[AsCommand(
    name: 'locale:info',
    description: 'Information about available locales',
    help: 'This command list all available locale as well as the default locale.',
)]
class LocaleInfoCommand
{
    /**
     * Dependency injection.
     *
     * @param SiteLocale $locale
     */
    public function __construct(protected SiteLocale $locale)
    {
    }

    /**
     * The `locale:info` command.
     * Information about available locales.
     *
     * @param SymfonyStyle    $io     SymfonyStyle helper for command input and output.
     * @param OutputInterface $output Command output.
     *
     * @return int The command exit status code.
     */
    public function __invoke(SymfonyStyle $io, OutputInterface $output): int
    {
        $io->title('Available locales');

        // Get available locales
        /** @var \UserFrosting\I18n\Locale[] $available */
        $available = $this->locale->getAvailable();

        // Prepare table headers and lines array
        $table = new Table($output);
        $table->setHeaders(['Identifier', 'Name', 'Regional', 'Parents', 'Default']);

        foreach ($available as $locale) {
            $table->addRow([
                $locale->getIdentifier(),
                $locale->getName(),
                $locale->getRegionalName(),
                implode(', ', $locale->getDependentLocalesIdentifier()),
                ($locale->getIdentifier() === $this->locale->getDefaultLocale()) ? 'Yes' : '',
            ]);
        }

        $table->render();

        // Everything went fine, return 0 exit code
        return Command::SUCCESS;
    }
}
