<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class PartIndexes
{
    /**
     * @param Part[] $parts
     */
    public function __construct(
        public array $parts,
        public Parts $indexes,
    ) {
    }
}