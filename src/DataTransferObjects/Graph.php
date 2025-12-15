<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Graph
{
    /**
     * @param string[] $keys
     * @param array<string, array<string, string[]>> $connections
     */
    public function __construct(
        public array $keys,
        public array $connections,
    ) {
    }

    public function getKeys(string $case, string $value): array
    {
        return $this->connections[$case][$value] ?? [];
    }
}