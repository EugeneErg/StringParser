<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

use ArrayAccess;
use ArrayObject;
use IteratorAggregate;
use JsonSerializable;
use RuntimeException;
use Stringable;
use Traversable;

final readonly class Chars implements Stringable, JsonSerializable, IteratorAggregate, ArrayAccess
{
    public array $chars;

    public function __construct(string ...$chars)
    {
        $this->chars = $chars;
    }

    public static function fromString(string $value): self
    {
        return new self(...preg_split('{}us', $value, -1, PREG_SPLIT_NO_EMPTY));
    }

    public static function merge(self ...$chars): self
    {
        $result = [];

        foreach ($chars as $char) {
            $result[] = $char->chars;
        }

        return new self(...array_merge(...$result));
    }

    public function length(): int
    {
        return count($this->chars);
    }

    public function __toString(): string
    {
        return implode('', $this->chars);
    }

    public function jsonSerialize(): string
    {
        return (string) $this;
    }

    /**
     * @return Traversable<string>
     */
    public function getIterator(): Traversable
    {
        return new ArrayObject($this->chars);
    }

    public function find(string $char, int $offset = 0): ?int
    {
        for (; $offset < $this->length(); $offset++) {
            if ($this->chars[$offset] === $char) {
                return $offset;
            }
        }

        return null;
    }

    public function offsetExists(mixed $offset): bool
    {
        return isset($this->chars[$offset]);
    }

    public function offsetGet(mixed $offset): string
    {
        return $this->chars[$offset];
    }

    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new RuntimeException('Method is not allowed.');
    }

    public function offsetUnset(mixed $offset): void
    {
        throw new RuntimeException('Method is not allowed.');
    }

    /**
     * @return int[]
     */
    public function positions(string $char, ?int $from = null, ?int $to = null): array
    {
        $result = [];
        $from = $from === null ? 0 : max(0, $from);
        $to = $to === null ? $this->length() : min($to, $this->length());

        for ($position = $from; $position < $to; $position++) {
            if ($this->chars[$position] === $char) {
                $result[] = $position;
            }
        }

        return $result;
    }
}