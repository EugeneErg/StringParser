<?php

declare(strict_types=1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Root
{
    /**
     * @param Item[] $children
     */
    public function __construct(
        public string $name,
        public string|null $startPattern = null,
        public string|null $endPattern = null,
        public bool $includeStart = false,
        public bool $includeEnd = false,
        public bool $save = true,
        public string|null $exception = null,
        public string|null $exclude = '\\s',
        public array $children = [],
    ) {
    }
}
