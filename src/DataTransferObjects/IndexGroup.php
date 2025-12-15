<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

use JsonSerializable;

final class IndexGroup implements JsonSerializable
{
    /**
     * @param int[][] $indexes
     */
    public function __construct(private array $indexes)
    {
    }

    public static function merge(self ...$indexes): self
    {
        $shift = 0;

        foreach ($indexes as $index) {
            $shift = $index->shift($shift) + 1;
        }

        return new self(array_replace(...array_map(static fn (self $group) => $group->indexes, $indexes)));
    }

    public function hasVariant(int $variant): bool
    {
        return isset($this->indexes[$variant]);
    }

    public function getVariants(): array
    {
        return array_keys($this->indexes);
    }

    public function hasIndex(int $variant, int $position): bool
    {
        return isset($this->indexes[$variant][$position]);
    }

    public function getIndex(int $variant, int $position): int
    {
        return $this->indexes[$variant][$position];
    }

    public function getPositions(int $variant): array
    {
        return $this->indexes[$variant];
    }

    public function addIndex(int $variant, int $position, int $value): void
    {
        $this->indexes[$variant][$position] = $value;
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    public function getRate(int $variant, int $position): array
    {
        if (isset($this->indexes[$variant][$position])) {
            return [$this->indexes[$variant][$position], $this->indexes[$variant][$position]];
        }

        $prev = null;

        foreach ($this->indexes[$variant] ?? [] as $positionA => $value) {
            if ($positionA > $position) {
                return [$prev + 1, $value - 1];
            }

            if ($positionA !== $position) {
                $prev = $value;
            }
        }

        return $prev === null ? [null, null] : [$prev + 1, null];
    }

    public function getCloseIndex(int $variant, int $position): int
    {
        $value = -1;

        foreach ($this->indexes[$variant] ?? [] as $positionA => $value) {
            if ($positionA > $position) {
                return $value;
            }
        }

        return $value + 1;
    }

    public function reindex(int $variant, int $position): void
    {
        if (isset($this->indexes[$variant][$position])) {
            return;
        }

        $value = -1;

        foreach ($this->indexes[$variant] ?? [] as $positionA => $value) {
            if ($positionA > $position) {
                $this->union($value);
                $this->indexes[$variant][$position] = $value;

                return;
            }
        }

        $this->union($value + 1);
        $this->indexes[$variant][$position] = $value + 1;
    }

    /**
     * @param int[] $group
     */
    public function union(int $value, array $group = []): void
    {
        foreach ($this->indexes as $variant => $indexes) {
            foreach ($indexes as $position => $valueB) {
                if (isset($group[$variant]) && $group[$variant] === $position) {
                    $this->indexes[$variant][$position] = $value;
                } elseif ($valueB >= $value) {
                    $this->indexes[$variant][$position] = $valueB + 1;
                }
            }
        }
    }

    public function shift(int $value): int
    {
        $result = 0;

        foreach ($this->indexes as $variant => $indexes) {
            foreach ($indexes as $position => $valueB) {
                $this->indexes[$variant][$position] = $valueB + $value;
                $result = max($result, $valueB + $value);
            }
        }

        return $result;
    }

    public function jsonSerialize(): array
    {
        $result = [];

        foreach ($this->indexes as $variant => $indexes) {
            $prev = -1;
            $index = str_pad((string) $variant, 3, ' ', STR_PAD_LEFT) . ': ';

            foreach ($indexes as $position => $value) {
                if ($value > $prev + 1) {
                    $index .= str_repeat('___, ', $value - $prev - 1);
                }

                $index .= str_pad((string) $position, 3, ' ', STR_PAD_LEFT) . ', ';
                $prev = $value;
            }

            $result[] = $index;
        }

        return $result;
    }
}