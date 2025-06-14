<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Result
{
    /**
     * @param array<self|Value> $children
     */
    public function __construct(
        public string $name,
        public array $children = [],
    ) {
    }
}