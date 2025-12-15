<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Variant
{
    public function __construct(public array $cases, public Chars $value)
    {
    }
}