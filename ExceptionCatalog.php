<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\ExceptionBundle;

use GalacticShrine\Ender\ExceptionBundle\Exception\LocalizedException;
use GalacticShrine\Ender\TextManager\TextManager;
use GalacticShrine\Ender\TextManager\Exception\TextManagerException;

/**
 * Maintains a translated catalog of public-facing exception messages.
 * Exception class messages may contain internal details and should not be
 * returned to users without a deliberate public translation key.
 */
final class ExceptionCatalog
{
    public const DOMAIN = 'exceptions';
    private readonly TextManager $texts;

    public function __construct(?TextManager $texts = null)
    {
        $this->texts = $texts ?? new TextManager();
    }

    /**
     * Loads en.json, fr.json or another language from a package-specific
     * TranslateException directory. Other file formats work via loadFile().
     */
    public function loadDirectory(string $directory, string $extension = 'json'): void
    {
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

    public function render(LocalizedException $exception, ?string $language = null): string
    {
        $translated = $this->texts->getText(
            $exception->translationKey(),
            $language,
            self::DOMAIN,
            $exception->parameters(),
        );
        return $translated !== 'Text not found'
            ? $translated
            : $this->texts->getText('Error.Generic', $language, self::DOMAIN);
    }

    public function manager(): TextManager
    {
        return $this->texts;
    }
}
