<?php declare(strict_types=1);
/*
 * This file is part of Ender\ExceptionBundle.
 *
 * Copyright (c) Galactic-Shrine <support@galactic-shrine.com> and Contributors
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 */
namespace GalacticShrine\Ender\ExceptionBundle;

use GalacticShrine\Ender\ExceptionBundle\Exception\LocalizedException;
use GalacticShrine\Ender\TextManager\TextManager;
use GalacticShrine\Ender\TextManager\Exception\TextManagerException;

/**
 * Maintains a translated catalog of public-facing exception messages.
 * Exception class messages may contain internal details and should not be
 * returned to users without a deliberate public translation key.
 * 
 * Maintient un catalogue traduit de messages d'exception destinés au public.
 * Les messages de classe d'exception peuvent contenir des détails internes et ne
 * doivent pas être renvoyés aux utilisateurs sans une clé de traduction publique délibérée.
 */
final class ExceptionCatalog {

    public const DOMAIN = 'exceptions';

    private readonly TextManager $texts;

    public function __construct(?TextManager $texts = null) {

        $this->texts = $texts ?? new TextManager();
    }

    /**
     * Loads en.json, fr.json or another language from a package-specific
     * TranslateException directory. Other file formats work via loadFile().
     * 
     * Charge en.json, fr.json ou une autre langue à partir d'un répertoire TranslateException spécifique au package.
     * D'autres formats de fichiers fonctionnent via loadFile().
     */
    public function loadDirectory(string $directory, string $extension = 'json'): void {

        if (!is_dir($directory) || !is_readable($directory)) {

            throw new TextManagerException(sprintf('Exception translation directory missing: %s', $directory));
        }

        if (!in_array($extension, ['json', 'xml', 'xlf', 'xliff'], true)) {

            throw new TextManagerException(sprintf('Unsupported exception translation format: %s', $extension));
        }

        $files = scandir($directory);

        if ($files === false) {

            throw new TextManagerException(sprintf('Could not scan exception translations: %s', $directory));
        }

        $count = 0;

        foreach ($files as $file) {

            if (!preg_match('/\A[a-z]{2}\.' . preg_quote($extension, '/') . '\z/D', $file)) {

                continue;
            }

            $this->texts->loadFile($directory . DIRECTORY_SEPARATOR . $file, null, self::DOMAIN);
            ++$count;
        }

        if ($count === 0) {

            throw new TextManagerException(sprintf('No exception translations found in %s', $directory));
        }
    }

    public function render(LocalizedException $exception, ?string $language = null): string {

        $translated = $this->texts->getText(
            key: $exception->translationKey(),
            language: $language,
            domain: self::DOMAIN,
            parameters: $exception->parameters(),
        );

        return $translated !== 'Text not found' ? $translated : $this->texts->getText('Error.Generic', $language, self::DOMAIN);
    }

    public function manager(): TextManager {
        
        return $this->texts;
    }
}
