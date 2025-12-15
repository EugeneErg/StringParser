<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final class Group
{
    /** @var Chars[][] */
    private array $chars = [];

    /**
     * @param array<string, string>|null $cases
     */
    public function __construct(public readonly ?array $cases = null)
    {
    }

    /**
     * @param string $key
     * @param Chars[] $chars
     */
    public function addChars(string $key, array $chars): void
    {
        $this->chars[$key][] = $chars;
    }

    /**
     * @return Chars[]
     */
    public function getChars($key): array
    {
        return $this->chars[$key] ?? [];
    }
}