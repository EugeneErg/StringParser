<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Value
{
    public function __construct(public string $name, public string $value)
    {
    }
}