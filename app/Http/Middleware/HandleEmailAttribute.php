<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;
use Illuminate\Support\Str;

final class HandleEmailAttribute extends TransformsRequest
{
    /**
     * @var string[]
     */
    protected array $transform = [
        'email',
    ];

    /**
     * Transform the given value.
     *
     * @param string $key
     * @param mixed $value
     */
    protected function transform($key, $value): mixed
    {
        if (!is_string($value) || !$this->shouldTransform($key)) {
            return $value;
        }

        return Str::replace(' ', '', Str::lower($value));
    }

    protected function shouldTransform(string $key): bool
    {
        return in_array($key, $this->transform, true);
    }
}
