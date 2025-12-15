<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Select
{
    /**
     * @param Set[] $options
     */
    public function __construct(public string $value, public array $options)
    {
    }

    public function getIndex(): int
    {
        $result = strlen($this->value);

        foreach ($this->options as $value => $option) {
            $result += strlen($value) + $option->getIndex();
        }

        return $result;
    }
}