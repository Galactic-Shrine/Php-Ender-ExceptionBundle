<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\ExceptionBundle;

use GalacticShrine\Translation\Contracts\TranslatorInterface;
use GalacticShrine\Translation\Contracts\TranslatableExceptionInterface;
use GalacticShrine\Translation\Contracts\TranslatableMessage;
use Throwable;

/** Localizes any Throwable without depending on each component's translation implementation. */
final class ExceptionMessageResolver
{
    /** @var array<class-string<Throwable>, TranslatableMessage> */
    private array $Mappings = [];

    /** Maps domain errors to safe public messages; all unexpected errors use a generic public fallback. */
    public function Register(string $Class, TranslatableMessage $Message): void
    {
        if (!is_a($Class, Throwable::class, true)) {
            throw new \InvalidArgumentException('Expected a Throwable class.');
        }
        $this->Mappings[$Class] = $Message;
    }

    public function Resolve(Throwable $Error, ?TranslatorInterface $Translator = null, ?string $Locale = null): string
    {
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
