<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final readonly class Between
{
    public function __construct(public int $from, public int $to)
    {
    }
}