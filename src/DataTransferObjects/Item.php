<?php

declare(strict_types=1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Item
{
    /**
     * @param Item[] $children
     */
    public function __construct(
        public string $startPattern,
        public string $endPattern,
        public bool $includeStart = false,
        public bool $includeEnd = true,
        public bool|null $save = true,// null - as and to parent
        public string|null $exception = null,
        public string|null $exclude = '\\s',
        public array $children = [],
    ) {
    }

    public function toRoot(string $name, bool $save): Root
    {
        return new Root(
            name: $name,
            startPattern: $this->startPattern,
            endPattern: $this->endPattern,
            includeStart: $this->includeStart,
            includeEnd: $this->includeEnd,
            save: $this->save ?? $save,
            exception: $this->exception,
            exclude: $this->exclude,
            children: $this->children,
        );
    }
}
