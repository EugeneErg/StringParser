<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

use Stringable;

final readonly class Variants implements Stringable
{
    public function __construct(public array $cases, public array $chars)
    {
    }

    public static function fromVariant(Variant $variant): self
    {
        return new self(
            $variant->cases,
            preg_split('{}us', $variant->value, -1, PREG_SPLIT_NO_EMPTY),
        );
    }

    public function getVariants(string $case): array
    {
        return array_filter($this->variants, static fn (Variant $variant) => isset($variant->cases[$case]));
    }

    public function __toString(): string
    {
        return implode('', $this->chars);
    }

    public function unsetCase(string $position, string $case): void
    {
        $variant = $this->variants[$position];
        $cases = $variant->cases;
        unset($cases[$case]);

        $this->variants[$position] = new Variant($cases, $variant->value);
    }

    public function slice(int $position): array
    {
        return array_slice($this->chars, $position);
    }
}