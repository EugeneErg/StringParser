<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

use JsonSerializable;

final readonly class Connection implements JsonSerializable
{
    /**
     * @param array<string, string> $cases
     */
    public function __construct(public Vertex $vertex, public array $cases)
    {
    }

    public function isEqual(self $connection): bool
    {
        return $this->vertex === $connection->vertex && $this->cases === $connection->cases;
    }

    public function jsonSerialize(): array
    {
        return [
            'vertex' => $this->vertex->chars,
            'node' => $this->vertex->cases,
            'cases' => $this->cases,
        ];
    }
}