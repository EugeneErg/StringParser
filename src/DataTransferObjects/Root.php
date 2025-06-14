<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Root
{
    /**
     * @param Item[] $children
     */
    public function __construct(
        public string $name,
        public ?string $startPattern = null,
        public ?string $endPattern = null,
        public bool $includeStart = false,
        public bool $includeEnd = false,
        public bool $save = true,
        public ?string $exception = null,
        public ?string $exclude = '\\s',
        public array $children = [],
    ) {
    }
}