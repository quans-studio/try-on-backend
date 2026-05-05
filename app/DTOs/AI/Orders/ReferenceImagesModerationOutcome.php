<?php

namespace App\DTOs\AI\Orders;

final readonly class ReferenceImagesModerationOutcome
{
    private function __construct(
        public string $status,
        public ?string $unsafeReason = null,
    ) {
    }

    public static function ok(): self
    {
        return new self('ok');
    }

    public static function unsafe(string $reason): self
    {
        return new self('unsafe', $reason);
    }

    public static function internal(): self
    {
        return new self('internal');
    }

    public function isOk(): bool
    {
        return $this->status === 'ok';
    }

    public function isUnsafe(): bool
    {
        return $this->status === 'unsafe';
    }

    public function isInternal(): bool
    {
        return $this->status === 'internal';
    }
}
