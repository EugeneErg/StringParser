<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

use JsonSerializable;

final class Vertex implements JsonSerializable
{
    public readonly array $cases;
    private array $nextConnections = [];
    private array $prevVertexes = [];

    public function __construct(public readonly Chars $chars, array $cases)
    {
        asort($cases);
        $this->cases = $cases;
    }

    public function setNext(string $key, Connection $connection): void
    {
        $this->nextConnections[$key] = $connection;
    }

    public function setPrev(string $key, self $vertex): void
    {
        $this->prevVertexes[$key] = $vertex;
    }

    public function getPrev(string $key): ?self
    {
        return $this->prevVertexes[$key] ?? null;
    }

    /**
     * @return Connection[]
     */
    public function getNextConnections(): array
    {
        return $this->nextConnections;
    }

    public function jsonSerialize(): array
    {
        return [
            'chars' => $this->chars,
            'cases' => $this->cases,
            'next_connections' => $this->nextConnections,
            //'prev_vertexes' => $this->prevVertexes,
        ];
    }

    public function addNextConnections(array $nextConnections): void
    {
        $this->nextConnections = array_replace_recursive($this->nextConnections, $nextConnections);
    }
}