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
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\I18n\Dictionary;
use UserFrosting\Sprinkle\Core\Bakery\Helper\LocaleOption;
use UserFrosting\Sprinkle\Core\I18n\SiteLocale;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

#[AsCommand(
    name: 'locale:dictionary',
    description: 'Display locale dictionary',
    help: 'Show the compiled dictionary for the selected locale.',
)]
class LocaleDictionaryCommand
{
    use LocaleOption;

    /**
     * Dependency injection.
     *
     * @param ResourceLocatorInterface $locator
     * @param SiteLocale               $locale
     */
    public function __construct(
        protected ResourceLocatorInterface $locator,
        protected SiteLocale $locale,
    ) {
    }

    /**
     * The `locale:dictionary` command.
     * Display locale dictionary.
     *
     * @param SymfonyStyle    $io         SymfonyStyle helper for command input and output.
     * @param OutputInterface $output     Command output.
     * @param ?string         $localeName Option: The selected locale; Optional; If not provided, will ask the user.
     * @param int             $width      Option: Set the length for preview column text; Optional; default is 100.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        OutputInterface $output,
        #[Option(name: 'locale', shortcut: 'l', description: 'The selected locale.')]
        ?string $localeName = null,
        #[Option(name: 'width', shortcut: 'w', description: 'Set the length for preview column text.')]
        int $width = 100,
    ): int {
        $locale = $this->getLocale($io, $this->locale, $localeName ?? '');

        $io->title("Dictionary for {$locale->getName()} locale");

        // Get dictionary for both locales
        $dictionary = new Dictionary($locale, $this->locator);

        $table = new Table($output);
        $table->setHeaders(['Key', 'Value']);
        $table->setColumnMaxWidth(1, $width);

        foreach ($dictionary->getFlattenDictionary() as $key => $value) {
            $table->addRow([
                $key, $value,
            ]);
        }

        $table->render();

        // Everything went fine, return 0 exit code
        return Command::SUCCESS;
    }
}
