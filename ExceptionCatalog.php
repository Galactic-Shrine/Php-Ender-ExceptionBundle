<?php declare(strict_types=1);
/*
 * This file is part of Ender\ExceptionBundle.
 *
 * Copyright (c) Galactic-Shrine <support@galactic-shrine.com> and Contributors
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace GalacticShrine\Ender\ExceptionBundle;

use Composer\InstalledVersions;
use GalacticShrine\Ender\TextManager\TextManager;
use GalacticShrine\Ender\TextManager\Exception\TextManagerException;
use GalacticShrine\Translation\Contracts\ExceptionMessages;
use GalacticShrine\Translation\Contracts\TranslatableExceptionInterface;
use GalacticShrine\Translation\Contracts\TranslatableMessage;
use Throwable;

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

    public const DOMAIN = ExceptionMessages::DOMAIN;
    private const FILE_DOMAIN = 'Exception';
    private const PACKAGE_DOMAIN = 'PublicException';

    private readonly TextManager $texts;

    public function __construct(?TextManager $texts = null) {

        $this->texts = $texts ?? new TextManager();
    }

    /** Loads one representation through TextManager. */
    public function loadDirectory(string $directory, string $extension = 'json'): void {
        if (!in_array($extension, ['json', 'xml', 'yaml', 'yml', 'xlf', 'xliff'], true)) {
            throw TextManagerException::ForPublicMessage('ender.translation.catalogue_format_unsupported',
                'This catalogue format is unsupported.', sprintf('Unsupported exception translation format: %s', $extension));
        }
        $this->texts->loadDirectory($directory, self::DOMAIN, $extension, domainAliases: [
            TextManager::DEFAULT_DOMAIN => self::DOMAIN,
            self::FILE_DOMAIN => self::DOMAIN,
            'exception' => self::DOMAIN,
        ]);
    }

    public static function populate(TextManager $texts, ?string $format = null): void
    {
        $format ??= $_SERVER['ENDER_EXCEPTION_CATALOG_FORMAT'] ?? $_ENV['ENDER_EXCEPTION_CATALOG_FORMAT']
            ?? (getenv('ENDER_EXCEPTION_CATALOG_FORMAT') ?: 'json');
        $extension = match ($format) {
            'xliff' => 'xlf',
            'yml' => 'yaml',
            default => $format,
        };
        if (!in_array($extension, ['json', 'xml', 'yaml', 'xlf'], true)) {
            throw TextManagerException::ForPublicMessage('ender.translation.catalogue_format_unsupported',
                'This catalogue format is unsupported.', sprintf('Unsupported exception translation format: %s', $extension));
        }
        $locations = self::locations();
        $load = static fn (?string $locale): TextManager => self::readCatalogues($locations, $extension, $locale);
        if (method_exists($texts, 'deferCatalogues')) {
            $texts->deferCatalogues($load);
        } else {
            $texts->merge($load(null));
        }
    }

    /** @return list<string> Catalogue paths through the filename domain. */
    private static function locations(): array
    {
        $locations = [];
        if (class_exists(InstalledVersions::class)) {
            $packages = InstalledVersions::getInstalledPackages();
            sort($packages, SORT_STRING);
            foreach ($packages as $package) {
                if (!str_starts_with($package, 'ender/')) {
                    continue;
                }
                $directory = InstalledVersions::getInstallPath($package);
                if ($directory !== null) {
                    $prefix = $directory . '/Translate/' . self::PACKAGE_DOMAIN;
                    if (is_file($prefix . '.en.json')) {
                        $locations[] = $prefix;
                    }
                }
            }
        }
        // The bundle's own messages and older monolithic catalogues keep precedence.
        $locations[] = __DIR__ . '/Translate/' . self::FILE_DOMAIN;
        return $locations;
    }

    private static function readCatalogues(array $locations, string $extension, ?string $locale): TextManager
    {
        $builtIn = new TextManager();
        foreach ($locations as $prefix) {
            $files = $locale === null ? (glob($prefix . '.*.' . $extension) ?: [])
                : [$prefix . '.' . $locale . '.' . $extension];
            foreach ($files as $file) {
                if (!is_file($file)) {
                    continue;
                }
                try {
                    $builtIn->loadFile($file, domain: self::DOMAIN);
                } catch (TextManagerException) {
                    // A broken packaged representation can still fall back to another locale.
                }
            }
        }
        foreach ($builtIn->all()[self::DOMAIN] ?? [] as $locale => $entries) {
            foreach ($entries as $key => $value) {
                $domain = match (true) {
                    str_starts_with($key, 'ender.http.') => 'http',
                    str_starts_with($key, 'ender.console.') => 'console',
                    str_starts_with($key, 'ender.session.') => 'security',
                    default => null,
                };
                if ($domain !== null) {
                    $builtIn->addText($locale, $key, $value, $domain);
                }
            }
        }
        return $builtIn;
    }

    public function render(TranslatableExceptionInterface|Throwable $exception, ?string $language = null): string {
        $message = $exception instanceof TranslatableExceptionInterface
            ? $exception->GetTranslatableMessage()
            : ExceptionMessages::FindAttached($exception);
        $message ??= new TranslatableMessage('Error.Generic', [], ExceptionMessages::GENERIC_FALLBACK, self::DOMAIN);
        try {
            $result = $this->texts->getText($message->Key, $language, self::DOMAIN, $message->Parameters);
            if ($result !== 'Text not found') {
                return $result;
            }
            // Historical users can override the generic key in their directory.
            $generic = $this->texts->getText('Error.Generic', $language, self::DOMAIN);
            if ($generic !== 'Text not found') {
                return $generic;
            }
        } catch (Throwable) {
            // Do not turn a translation failure into a second public error.
        }
        return $message->Fallback === '' ? ExceptionMessages::GENERIC_FALLBACK : $message->Render();
    }

    public function manager(): TextManager {
        
        return $this->texts;
    }
}
