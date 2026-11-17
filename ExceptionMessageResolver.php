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

use GalacticShrine\Translation\Contracts\TranslatorInterface;
use GalacticShrine\Translation\Contracts\TranslatableExceptionInterface;
use GalacticShrine\Translation\Contracts\TranslatableMessage;
use Throwable;

/** 
 * Localizes any Throwable without depending on each component's translation implementation.
 * 
 * Localise n'importe quel Throwable sans dépendre de l'implémentation de traduction de chaque composant.
 */
final class ExceptionMessageResolver {

    /** @var array<class-string<Throwable>, TranslatableMessage> */
    private array $Mappings = [];

    /** 
     * Maps domain errors to safe public messages; all unexpected errors use a generic public fallback.
     * 
     * Mappe les erreurs de domaine sur des messages publics sûrs ; toutes les erreurs inattendues utilisent un message public générique de secours.
     */
    public function Register(string $Class, TranslatableMessage $Message): void {

        if (!is_a($Class, Throwable::class, true)) {

            throw new \InvalidArgumentException('Expected a Throwable class.');
        }

        $this->Mappings[$Class] = $Message;
    }

    public function Resolve(Throwable $Error, ?TranslatorInterface $Translator = null, ?string $Locale = null): string {

        if ($Error instanceof TranslatableExceptionInterface) {

            return $Error->GetTranslatableMessage()->Render($Translator, $Locale);
        }

        foreach ($this->Mappings as $Type => $Message) {

            if ($Error instanceof $Type) { return $Message->Render($Translator, $Locale); }
        }
        
        return (new TranslatableMessage('ender.error.generic', [], 'An unexpected error occurred.', 'exceptions'))
            ->Render($Translator, $Locale);
    }
}
