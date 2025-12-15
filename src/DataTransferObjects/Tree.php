<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Tree
{
    /**
     * @param int[][] $positions
     * @param array<string, string> $cases
     */
    public function __construct(public string $char, public array $positions, public array $cases)
    {
    }
}