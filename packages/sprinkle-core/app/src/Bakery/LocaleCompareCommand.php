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
use Symfony\Component\Console\Helper\TableCell;
use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\I18n\Compare;
use UserFrosting\I18n\Dictionary;
use UserFrosting\I18n\DictionaryInterface;
use UserFrosting\Sprinkle\Core\Bakery\Helper\LocaleOption;
use UserFrosting\Sprinkle\Core\Exceptions\NotFoundException;
use UserFrosting\Sprinkle\Core\I18n\SiteLocale;
use UserFrosting\UniformResourceLocator\ResourceLocatorInterface;

#[AsCommand(
    name: 'locale:compare',
    description: 'Compare locale dictionaries',
    help: 'Compare two locales and list missing keys, empty values, and duplicate values.',
)]
class LocaleCompareCommand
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
     * The `locale:compare` command.
     * Compare locale dictionaries.
     *
     * @param SymfonyStyle $io     SymfonyStyle helper for command input and output.
     * @param ?string      $left   Option: The base locale to compare against; Optional; If not provided, will ask the user.
     * @param ?string      $right  Option: The second locale to compare; Optional; If not provided, will ask the user.
     * @param int          $length Option: Set the length for preview column text; Optional; default is 50.
     *
     * @return int The command exit status code.
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(name: 'left', shortcut: 'l', description: 'The base locale to compare against.')]
        ?string $left = null,
        #[Option(name: 'right', shortcut: 'r', description: 'The second locale to compare.')]
        ?string $right = null,
        #[Option(description: 'Set the length for preview column text.')]
        int $length = 50,
    ): int {
        $io->title('Locale Comparison');

        // Get locale to compare
        try {
            $leftLocale = $this->getLocale($io, $this->locale, $left ?? '');
            $rightLocale = $this->getLocale($io, $this->locale, $right ?? '');
        } catch (NotFoundException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->section("Comparing `{$leftLocale->getIdentifier()}` with `{$rightLocale->getIdentifier()}`");

        // Get dictionary for both locales
        $leftDictionary = new Dictionary($leftLocale, $this->locator);
        $rightDictionary = new Dictionary($rightLocale, $this->locator);

        // Display all relevant tables
        $this->compareDictionaries($io, $leftDictionary, $rightDictionary, $length);
        $this->dictionariesKeys($io, $leftDictionary, $rightDictionary, $length);
        $this->dictionariesValues($io, $leftDictionary, $rightDictionary, $length);
        $this->emptyValues($io, $rightDictionary);

        // Done
        return Command::SUCCESS;
    }

    /**
     * Display dictionary comparison table.
     *
     * @param DictionaryInterface $leftDictionary
     * @param DictionaryInterface $rightDictionary
     */
    protected function compareDictionaries(
        SymfonyStyle $io,
        DictionaryInterface $leftDictionary,
        DictionaryInterface $rightDictionary,
        int $length,
    ): void {
        $io->section("Comparison between {$rightDictionary->getLocale()->getName()} and {$leftDictionary->getLocale()->getName()}");

        $diff = Compare::dictionaries($leftDictionary, $rightDictionary);

        $table = new Table($io);
        $table->setHeaders(['Key', $leftDictionary->getLocale()->getIdentifier(), $rightDictionary->getLocale()->getIdentifier()]);
        $table->setColumnMaxWidth(1, $length);
        $table->setColumnMaxWidth(2, $length);

        if (count($diff) === 0) {
            $table->addRow([new TableCell('No difference between the two locales.', ['colspan' => 3])]);
        } else {
            foreach ($diff as $key => $value) {
                $table->addRow([
                    $key,
                    $leftDictionary->get($key),
                    $rightDictionary->get($key),
                ]);
            }
        }

        $table->render();
    }

    /**
     * Display dictionary keys comparison table.
     *
     * @param DictionaryInterface $leftDictionary
     * @param DictionaryInterface $rightDictionary
     */
    protected function dictionariesKeys(
        SymfonyStyle $io,
        DictionaryInterface $leftDictionary,
        DictionaryInterface $rightDictionary,
        int $length,
    ): void {
        $io->section("Missing keys from {$rightDictionary->getLocale()->getName()} found in {$leftDictionary->getLocale()->getName()}");

        $diff = Compare::dictionariesKeys($leftDictionary, $rightDictionary);

        $table = new Table($io);
        $table->setHeaders(['Key', $leftDictionary->getLocale()->getIdentifier(), $rightDictionary->getLocale()->getIdentifier()]);
        $table->setColumnMaxWidth(1, $length);

        if (count($diff) === 0) {
            $table->addRow([new TableCell('No missing keys.', ['colspan' => 3])]);
        } else {
            foreach ($diff as $key) {
                $table->addRow([
                    $key,
                    $leftDictionary->get($key),
                    $rightDictionary->get($key),
                ]);
            }
        }

        $table->render();
    }

    /**
     * Display dictionary values comparison table.
     *
     * @param DictionaryInterface $leftDictionary
     * @param DictionaryInterface $rightDictionary
     */
    protected function dictionariesValues(
        SymfonyStyle $io,
        DictionaryInterface $leftDictionary,
        DictionaryInterface $rightDictionary,
        int $length,
    ): void {
        $io->section("Same values found in both {$leftDictionary->getLocale()->getName()} and {$rightDictionary->getLocale()->getName()} locale");
        //$io->writeln("Theses keys might required to be translated");

        $diff = Compare::dictionariesValues($leftDictionary, $rightDictionary);

        $table = new Table($io);
        $table->setHeaders(['Key', $leftDictionary->getLocale()->getIdentifier(), $rightDictionary->getLocale()->getIdentifier()]);
        $table->setColumnMaxWidth(1, $length);
        $table->setColumnMaxWidth(2, $length);

        foreach ($diff as $key => $value) {
            $table->addRow([
                $key,
                $leftDictionary->get($key),
                $rightDictionary->get($key),
            ]);
        }

        $table->render();
    }

    /**
     * Display locale empty values table.
     *
     * @param DictionaryInterface $dictionary
     */
    protected function emptyValues(SymfonyStyle $io, DictionaryInterface $dictionary): void
    {
        $io->section("Empty values for {$dictionary->getLocale()->getName()} locale");

        $diff = Compare::dictionariesEmptyValues($dictionary);

        $table = new Table($io);
        $table->setHeaders(['Key']);

        if (count($diff) === 0) {
            $table->addRow(['No empty values.']);
        } else {
            foreach ($diff as $key => $value) {
                $table->addRow([$value]);
            }
        }

        $table->render();
    }
}
