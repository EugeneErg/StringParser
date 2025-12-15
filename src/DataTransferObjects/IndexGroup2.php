<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

use JsonSerializable;
use LogicException;

final class IndexGroup2 implements JsonSerializable
{
    /**
     * @param int[][] $indexes
     */
    public function __construct(private array $indexes = [])
    {
    }

    /**
     * @param int[] $group
     * @param self[] $indexes
     *
     * @return array{0: ?self, 1: int}
     */
    public static function merge(array $group, array $indexes): array
    {
        /** @var self|null $result */
        $result = null;
        $resultValue = 0;

        foreach ($group as $number => $value) {
            $result = $result === null
                ? $indexes[$number]
                : $result->mergeWithValue($resultValue, $indexes[$number], $value);
            $resultValue += $value;
        }

        return [$result, $resultValue];
    }

    public function hasVariant(int $variant): bool
    {
        return isset($this->indexes[$variant]);
    }

    public function getVariants(): array
    {
        return array_keys($this->indexes);
    }

    public function getIndex(int $variant, int $position): int
    {
        return array_search($position, $this->indexes[$variant] ?? [], true);
    }

    public function getPositions(int $variant): array//todo check used
    {
        return $this->indexes[$variant];
    }

    public function addIndex(int $variant, int $value, int $position): void
    {
        $this->indexes[$variant][$value] = $position;
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    public function getRate(int $variant, int $position): array
    {
        $result = array_search($position, $this->indexes[$variant] ?? [], true);

        if ($result !== false) {
            return [$result, $result];
        }

        $prev = null;

        foreach ($this->indexes[$variant] ?? [] as $value => $positionA) {
            if ($positionA > $position) {
                return [$prev + 1, $value - 1];
            }

            if ($positionA !== $position) {
                $prev = $value;
            }
        }

        return $prev === null ? [null, null] : [$prev + 1, null];
    }

    public function unionGroup(array $group): int
    {
        $resultFrom = 0;
        $resultTo = null;
        $shifted = false;

        foreach ($group as $variant => $position) {
            [$from, $to] = $this->getBetween($variant, $position);

            if ($to !== null && $to < $from) {
                if ($resultFrom === $to) {
                    $resultFrom = $from;//todo check
                }

                if ($resultTo >= $to) {
                    $resultTo++;
                }

                $this->shift(1, $from);
                $to = $from;
                $shifted = true;
            }

            $resultFrom = max($resultFrom, $from);

            if ($resultTo !== null || $to !== null) {
                $resultTo = min($resultTo ?? $to, $to ?? $resultTo);
            }
        }

        if ($resultTo === null || $resultTo >= $resultFrom || $resultFrom === $resultTo + 1) {
            if (!$shifted) {
                $this->shift(1, $resultFrom, []);//array_keys($group));
            }

            /*if (($group[0] ?? null) === 0) {
                var_dump([
                    'resultFrom' => $resultFrom,
                    'resultTo' => $resultTo,
                    'this' => json_encode($this, flags: JSON_PRETTY_PRINT),
                ]);die;
            }*/

            $this->insert($resultFrom, $group);

            return $resultFrom;
        }

        throw new LogicException('Unexpected case');
    }

    private function shift(int $value, int $offset = 0): void
    {
        $result = [];

        foreach ($this->indexes as $variant => $indexes) {
            foreach ($indexes as $valueB => $position) {
                $valueB >= $offset
                    ? $result[$variant][$valueB + $value] = $position
                    : $result[$variant][$valueB] = $position;
            }
        }

        $this->indexes = $result;
    }

    public function jsonSerialize(): array
    {
        $result = [];

        foreach ($this->indexes as $variant => $indexes) {
            $prev = -1;
            $index = str_pad((string) $variant, 3, ' ', STR_PAD_LEFT) . ': ';

            foreach ($indexes as $value => $position) {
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

    private function getBetween(int $variant, int $position): array
    {
        $prev = -1;
        $value = -1;

        foreach ($this->indexes[$variant] ?? [] as $value => $positionA) {
            if ($positionA > $position) {
                return [$prev + 1, $value - 1];
            }

            $prev = $value;
        }

        return [$value + 1, null];
    }

    private function insert(int $value, array $group): void
    {
        foreach ($group as $variant => $position) {
            $this->addIndex($variant, $value, $position);
            ksort($this->indexes[$variant]);
        }
    }

    private function mergeWithValue(int $valueA, self $other, int $valueB): self
    {
        /**
         * !*
         * !*
         */

        // **!*
        // ****!***
        if ($valueB > 0 ) {
            // ____**!*
            // ****!***

            /**
             * !*
             * !*
             */
            $this->shift($valueB);
        }

        if ($valueA > 0) {
            // ____**!*
            // ****__!***

            /**
             * !*
             * !*
             */
            $other->shift($valueA, $valueB);
        }

        // ____**!*
        // ****__!_***

        /**
         * !*
         * !_*
         */
        $maxValue = $this->getMaxValue();
        $offset = $valueA + $valueB + 1;

        if ($maxValue - $offset + 1 > 0) {
            $other->shift($maxValue - $offset + 1, $offset);
        }

        //var_dump($maxValue, $offset);
        //var_dump(json_encode($this, flags: JSON_PRETTY_PRINT));
        //var_dump(json_encode($other, flags: JSON_PRETTY_PRINT));
        //die;

        $result = clone $this;

        foreach ($other->indexes as $variant => $positions) {
            $result->indexes[$variant] = $positions;
        }

        return $result;
    }

    private function getMaxValue(): ?int
    {
        $result = null;

        foreach ($this->indexes as $positions) {
            $lastKey = array_key_last($positions);

            if ($result === null || $lastKey > $result) {
                $result = $lastKey;
            }
        }

        return $result;
    }

    public function getCount(int $value): int
    {
        $result = 0;

        foreach ($this->indexes as $positions) {
            $result += isset($positions[$value]);
        }

        return $result;
    }

    public function getRange(int $variant, int $position): array
    {
        [$from, $to] = $this->getRate($variant, $position);

        $result = [];
        $prev = -1;

        foreach ($this->getPositions($variantB) as $value => $positionB) {
            if ($from === null || $value >= $from) {
                for ($i = $prev + 1; $i < $positionB; $i++) {
                    $result[] = $i;
                }
            }

            if ($to !== null && $value > $to) {
                return $result;
            }

            $prev = $positionB;
        }

        for ($i = $prev + 1; $i < $counts[$variantB]; $i++) {
            $result[] = $i;
        }

        return $result;
    }
}