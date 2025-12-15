<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final class Part
{
    private int $index = 1;

    /**
     * @param string[] $chars
     */
    public function __construct(public readonly int $position, public readonly array $chars)
    {
    }

    public function incIndex(): void
    {
        $this->index++;
    }

    public function getIndex(): int
    {
        return $this->index;
    }
}
