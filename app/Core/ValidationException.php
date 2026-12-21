<?php

declare(strict_types=1);

namespace Broken\Core;

final class ValidationException extends \RuntimeException
{
    /** @param list<string> $errors */
    public function __construct(public readonly array $errors, string $message = 'Перевір заповнені поля.')
    {
        parent::__construct($message);
    }
}
