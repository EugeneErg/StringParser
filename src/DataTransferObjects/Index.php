<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final class Index
{
    private array $cases = [];

    public function __construct(public readonly string $value, array $cases)
    {
        $this->addCases($cases);
    }

    public function addCases(array $cases): void
    {
        foreach ($cases as $key => $value) {
            isset($this->cases[$key][$value])
                ? $this->cases[$key][$value]++
                : $this->cases[$key][$value] = 1;
        }
    }

    public function getCases(): array
    {
        return $this->cases;
    }
}