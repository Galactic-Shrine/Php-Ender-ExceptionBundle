<?php declare(strict_types=1);
/*
 * This file is part of Ender\ExceptionBundle.
 *
 * Copyright (c) Galactic-Shrine <support@galactic-shrine.com> and Contributors
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */
namespace GalacticShrine\Ender\ExceptionBundle\Exception;

use RuntimeException;
use Throwable;
use GalacticShrine\Translation\Contracts\TranslatableExceptionInterface;
use GalacticShrine\Translation\Contracts\TranslatableMessage;
use GalacticShrine\Translation\Contracts\ExceptionMessages;

/** 
 * Stores a translation key and safe display parameters independently of HTTP.
 * 
 * Stocke une clé de traduction et des paramètres d'affichage sûrs indépendamment du HTTP.
 */
class LocalizedException extends RuntimeException implements TranslatableExceptionInterface {

    /** @param array<string, bool|int|float|string> $parameters */
    public function __construct(private readonly string $translationKey, private readonly array $parameters = [], 
    int $code = 0, ?Throwable $previous = null,) {

        parent::__construct($translationKey, $code, $previous);
    }

    public function GetTranslatableMessage(): TranslatableMessage {

        return new TranslatableMessage(
            $this->translationKey, 
            $this->parameters, 
            ExceptionMessages::GENERIC_FALLBACK,
            ExceptionMessages::DOMAIN
        );
    }

    public function translationKey(): string {

        return $this->translationKey;
    }

    /** @return array<string, bool|int|float|string> */
    public function parameters(): array {

        return $this->parameters;
    }
}
