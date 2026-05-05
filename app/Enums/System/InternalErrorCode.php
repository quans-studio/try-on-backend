<?php

namespace App\Enums\System;

use Symfony\Component\HttpFoundation\Response;

enum InternalErrorCode: int
{
    case ExampleCode = 1000;

    public function getLabel(): string
    {
        return __("enums/system/internal_error_code.{$this->value}");
    }

    public function getStatusCode(): int
    {
        return match ($this) {
            default => Response::HTTP_INTERNAL_SERVER_ERROR,
        };
    }
}
