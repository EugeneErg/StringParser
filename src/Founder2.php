<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser;

use EugeneErg\StringParser\DataTransferObjects\Graph;
use EugeneErg\StringParser\DataTransferObjects\Map;
use EugeneErg\StringParser\DataTransferObjects\Set;
use EugeneErg\StringParser\DataTransferObjects\Tree;
use EugeneErg\StringParser\DataTransferObjects\Variant;
use Generator;

readonly class Founder2
{
    /**
     * @param Variant[] $variants
     */
    public function getStructure(array $variants): Set
    {
        $count = count($variants);

        if ($count === 0) {
            return new Set();
        }

        if ($count === 1) {
            $key = array_key_first($variants);

            return new Set($variants[$key]->value);
        }

        $graph = [];

        foreach ($variants as $key => $variant) {
            foreach ($variant->cases as $case => $value) {
                $graph[$case][$value][] = $key;
            }
        }

        $graph = new Graph(array_map(static fn (int|string $value) => (string) $value, array_keys($variants)), $graph);
        $map = new Map($variants);
        $key = (string) array_key_first($variants);
        $firstVariant = $variants[$key];
        unset($variants[$key]);

        return $this->getBranchStructure($map, $key, $firstVariant, $variants, $graph);
    }

    private function getBranchStructure(Map $map, string $firstKey, Variant $firstVariant, array $variants, Graph $graph): Set
    {
        $position = $map->getNextPosition($firstKey);
        //var_dump('-> getBranchStructure(key: ' . $firstKey . ', char: ' . ($firstVariant->value[$position] ?? '') . ', position: ' . $position . ')');
        $length = $firstVariant->value->length();

        if ($variants === []) {
            for (; $position < $firstVariant->value->length(); $position = $map->getNextPosition($firstKey)) {
                /*var_dump([
                    'firstKey' => $firstKey,
                    'position' => $position,
                    'cases' => $firstVariant->cases,
                    'char' => $firstVariant->value[$position],
                ]);*/
                $map->setItem($firstKey, $position, $firstVariant->cases);
            }


            //var_dump(json_encode($map, flags: JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
            $result = $this->mapToSet($map);
            //var_dump(json_encode($result, flags: JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));
            //var_dump('<- getBranchStructure');

            return $result;
        }

        if ($length > $position) {
            $char = $firstVariant->value[$position];

            $trees[$char] = $this->getTree($char, $firstKey, $position, $variants, $firstVariant->cases, $map);
            //$map->setItem($firstKey, $position, $firstVariant->cases); todo check: все случаи должны включать первый вариант

            $result = $this->getSubStructure($map, $firstKey, $firstVariant, $trees[$char], $variants, $graph);
            //var_dump('<- getBranchStructure');

            return $result;
        }

        $newVariants = $variants;

        /*foreach ($variants as $key => $variant) {
            $newVariants[$key] = new Variant(
                array_diff_assoc($variant->cases, $firstVariant->cases),
                $variant->value,
            );
        }*/

        $firstKey = (string) array_key_first($newVariants);
        $firstVariant = $newVariants[$firstKey];
        unset($newVariants[$firstKey]);
        $result = $this->getBranchStructure($map, $firstKey, $firstVariant, $newVariants, $graph);
        //var_dump('<- getBranchStructure');

        return $result;
    }

    /**
     * @param Variant[] $variants
     */
    private function getSubStructure(
        Map $map,
        string $firstKey,
        Variant $firstVariant,
        Tree $tree,
        array $variants,
        Graph $graph,
    ): Set {
        $check = false;//$tree->char === 'г' && count($tree->positions) === 5;

        $fk = array_key_first($tree->positions);
        $p = $tree->positions[$fk][0];
        //var_dump('-> getSubStructure(key: ' . $firstKey . ', char: ' . $tree->char . ', position: ' . $p . ')');
        $result = null;
        $resultIndex = null;

        foreach ($this->getCasesVariants($tree->cases) as $subCases) {
            $keys = $this->getKeysPositions($subCases, $graph);
            $positions = $this->getSubPositions($tree->positions, $keys);

            if ($positions === null) {
                continue;
            }

            foreach ($this->combineGenerator($positions) as $subPositions) {
                /*var_dump([
                    'positions' => $subPositions,
                    'cases' => $subCases,
                    'char' => $tree->char,
                ]);*/
                $newResult = $this->getBranchStructure(
                    $map->setItems($subPositions, $subCases, $tree->char),
                    $firstKey,
                    $firstVariant,
                    $variants,
                    $graph,
                );

                $newResultIndex = $newResult->getIndex();

                if ($resultIndex === null || $newResultIndex < $resultIndex) {
                    $resultIndex = $newResultIndex;
                    $result = $newResult;
                }
            }
        }

        //var_dump('<- getSubStructure');

        if ($result === null) {
            $this->print(
                firstKey: $firstKey,
                tree: $tree,
                map: $map,
                result: $result,
            );
        }

        return $result;
    }

    /**
     * @param Variant[] $variants
     * @param array<string, string> $cases
     */
    private function getTree(
        string $char,
        string $firstKey,
        int $firstPosition,
        array $variants,
        array $cases,
        Map $map,
    ): ?Tree {
        $result = [$firstKey => [$firstPosition]];

        foreach ($variants as $key => $variant) {
            $positions = $map->getPositions($firstKey, $firstPosition, (string) $key);

            //$this->print(positions: $positions);

            if ($positions !== []) {
                $result[$key] = $positions;
            }
        }

        return new Tree($char, $result, $cases);
    }

    /**
     * @param array<string, string> $cases
     *
     * @return Generator<array<string, string>>
     */
    private function getCasesVariants(array $cases): Generator
    {
        $keys = array_keys($cases);
        $n = count($keys);

        for ($i = 1; $i < (1 << $n); $i++) {
            $subset = [];

            for ($j = 0; $j < $n; $j++) {
                if ($i & (1 << $j)) {
                    $key = $keys[$j];
                    $subset[$key] = $cases[$key];
                }
            }

            yield $subset;
        }

        yield [];
    }

    private function mapToSet(Map $map): Set
    {
        //var_dump(json_encode($map, flags: JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT));


        return $map->toSet();
    }

    private function getKeysPositions(array $cases, Graph $graph): array
    {
        $result = $graph->keys;

        foreach ($cases as $case => $value) {
            $result = array_intersect($result, $graph->getKeys($case, $value));
        }

        return $result;
    }

    private function getSubPositions(array $positions, array $keys): ?array
    {
        $result = [];

        foreach ($keys as $key) {
            if (!isset($positions[$key])) {
                return null;
            }

            $result[$key] = $positions[$key];
        }

        return $result;
    }

    private function combineGenerator(array $arrays): Generator
    {
        if ($arrays === []) {
            yield [];

            return;
        }

        $key = array_key_first($arrays);
        $first = $arrays[$key];
        unset($arrays[$key]);

        foreach ($first as $item) {
            foreach ($this->combineGenerator($arrays) as $combination) {
                yield array_replace([$key => $item], $combination);
            }
        }
    }

    private function print(mixed ...$values): void
    {
        var_dump(json_encode($values, flags: JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        die;
    }
}