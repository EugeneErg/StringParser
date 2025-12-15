<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Set
{
    /**
     * @var array<Chars|Select>
     */
    public array $options;

    public function __construct(Chars|Select ...$options)
    {
        $this->options = $options;
    }

    public function getIndex(): int
    {
        $result = 0;

        foreach ($this->options as $option) {
            $result += $option instanceof Chars
                ? $option->length()
                : $option->getIndex();
        }

        return $result;
    }
}