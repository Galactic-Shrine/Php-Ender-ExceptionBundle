<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\ExceptionBundle\Exception;

use RuntimeException;
use Throwable;

/** Stores a translation key and safe display parameters independently of HTTP. */
class LocalizedException extends RuntimeException
{
    /** @param array<string, bool|int|float|string> $parameters */
    public function __construct(
        private readonly string $translationKey,
        private readonly array $parameters = [],
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        parent::__construct($translationKey, $code, $previous);
    }

    public function translationKey(): string
    {
        return $this->translationKey;
    }

    /** @return array<string, bool|int|float|string> */
    public function parameters(): array
    {
        return $this->parameters;
    }
}
