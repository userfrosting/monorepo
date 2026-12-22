<?php

declare(strict_types=1);

/*
 * UserFrosting Core Sprinkle (http://www.userfrosting.com)
 *
 * @link      https://github.com/userfrosting/sprinkle-core
 * @copyright Copyright (c) 2013-2024 Alexander Weissman & Louis Charette
 * @license   https://github.com/userfrosting/sprinkle-core/blob/master/LICENSE.md (MIT License)
 */

namespace UserFrosting\Sprinkle\Core\Bakery\Helper;

use Symfony\Component\Console\Style\SymfonyStyle;
use UserFrosting\I18n\Locale;
use UserFrosting\Sprinkle\Core\Exceptions\NotFoundException;
use UserFrosting\Sprinkle\Core\I18n\SiteLocale;

/**
 * Locale Helper.
 *
 * Provides:
 *  - askForLocale
 *  - getLocale
 */
trait LocaleOption
{
    /**
     * Display locale selection question.
     *
     * @return string Selected locale identifier
     */
    protected function askForLocale(SymfonyStyle $io, SiteLocale $locale, string $name): string
    {
        $availableLocales = $locale->getAvailableIdentifiers();
        $defaultLocale = $locale->getDefaultLocale();

        $answer = $io->choice("Select $name", $availableLocales, $defaultLocale);

        return $answer;
    }

    protected function getLocale(SymfonyStyle $io, SiteLocale $locale, ?string $option): Locale
    {
        // Ask for locale if not provided or empty
        if ($option === null || $option === '') {
            $identifier = $this->askForLocale($io, $locale, 'locale');
        } else {
            $identifier = $option;
        }

        if (!$locale->isAvailable($identifier)) {
            throw new NotFoundException("Locale `$identifier` is not available");
        }

        return new Locale($identifier);
    }
}
