<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

use JsonSerializable;
use LogicException;

final class Map implements JsonSerializable
{
    /** @var array<string, array<int, array<string, string>|null>> */
    //private array $keyPositionCases = [];
    //private array $connections = [];
    private array $groups = [];
    private array $finalPositions = [];

    private static $q = 0;

    /**
     * @param Variant[] $variants
     */
    public function __construct(public readonly array $variants)
    {
    }

    /**
     * @param array<string, string>|null $cases
     */
    public function setItem(string $key, int $position, array $cases): void
    {
        $maxFinalPosition = $this->findFinalPosition($key, $position);

        if ($this->finalPositions[$maxFinalPosition][0][$key] ?? null === $position) {
            throw new LogicException('Position already set');
        }

        array_splice($this->finalPositions, $maxFinalPosition, 0, [[$key => $position], $cases]);
    }

    /**
     * @param array<string, int> $branch
     * @param array<string, string> $cases
     */
    public function setItems(array $branch, array $cases, string $char): self
    {
        $result = clone $this;

        if (count($branch) > 1) {
            $result->groups[] = [$branch, $cases, $char];
        }

        $maxFinalPosition = 0;

        foreach ($branch as $key => $position) {
            $maxFinalPosition = max($maxFinalPosition, $result->findFinalPosition($key, $position));
        }

        array_splice($result->finalPositions, $maxFinalPosition, 0, [$branch, $cases]);

        return $result;
    }

    public function getNextPosition(string $key): int
    {
        $prev = null;

        foreach ($this->finalPositions as $finalPosition) {
            if (isset($finalPosition[0][$key])) {
                if ($finalPosition[0][$key] - ($prev ?? -2) > 1) {
                    return ($prev ?? -1) + 1;
                }

                $prev = $finalPosition[0][$key];
            }
        }

        return $prev === null ? 0 : $prev + 1;
    }

    /**
     * @return int[]
     */
    public function getPositions(string $keyA, int $position, string $keyB): array
    {
        $connections = [];

        foreach ($this->variants as $key => $variant) {
            $key = (string) $key;

            if ($key !== $keyA) {
                $connections[$key] = $this->getConnection($keyA, $position, $key);
            }
        }

        $char = $this->variants[$keyA]->value[$position];

        do {
            $changed = false;

            foreach ($connections as $keyAA => $connection) {
                $keyAA = (string) $keyAA;

                foreach ($this->variants as $keyBB => $variant) {
                    $keyBB = (string) $keyBB;

                    if ($keyAA === $keyBB) {
                        continue;
                    }

                    $newLeftConnection = $this->getConnection($keyAA, $connection[0], $keyBB);
                    $newRightConnection = $this->getConnection($keyAA, $connection[1], $keyBB);

                    if (isset($connections[$keyBB])) {
                        $original = $connections[$keyBB];
                        $connections[$keyBB] = [
                            max($newLeftConnection[0], $newRightConnection[0], $original[0]),
                            min($newLeftConnection[1], $newRightConnection[1], $original[1]),
                        ];
                        $changed = $changed || $connections[$keyBB] !== $original;
                    } else {
                        $connections[$keyBB] = [
                            max($newLeftConnection[0], $newRightConnection[0]),
                            min($newLeftConnection[1], $newRightConnection[1]),
                        ];
                        $changed = true;
                    }

                    if ($connections[$keyBB][0] > $connections[$keyBB][1]) {
                        $this->print(
                            char: $char,
                            keyA: $keyA,
                            keyB: $keyB,
                            connections: $connections,
                            keyAA: $keyAA,
                            keyBB: $keyBB,
                            this: $this,
                        );

                        throw new LogicException('Connection intersect.');
                    }
                }
            }
        } while ($changed);

        $result = [];

        for ($i = $connections[$keyB][0] + 1; $i < $connections[$keyB][1]; $i++) {
            if ($this->variants[$keyB]->value[$i] === $char && !isset($this->keyPositionCases[$keyB][$i])) {
                $result[] = $i;
            }
        }

        $this->print2(
            keyA: $keyA,
            keyB: $keyB,
            char: $char,
            result: $result,
        );

        return $result;
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    public function getConnection(string $keyA, int $position, string $keyB): array
    {
        if (empty($this->connections[$keyA][$keyB])) {
            return [-1, $this->variants[$keyB]->value->length()];
        }

        $fromPositionB = null;
        $toPositionB = null;

        foreach ($this->connections[$keyA][$keyB] as $positionA => $toPositionB) {
            if ($positionA > $position) {
                break;
            }

            $fromPositionB = $toPositionB;
        }

        if ($fromPositionB === null && $toPositionB === null) {
            return [-1, $this->variants[$keyB]->value->length()];
        }

        if ($fromPositionB === null) {
            return [-1, $toPositionB];
        }

        if ($toPositionB === $fromPositionB) {
            return [$fromPositionB, $this->variants[$keyB]->value->length()];
        }

        return [$fromPositionB, $toPositionB];
    }

    public function toSet(): Set
    {
        self::$q++;
        var_dump(self::$q);

        /** @var Vertex[][] $graph */
        $graph = [];
        $mainVertex = new Vertex(new Chars(), []);
        $lastConnection = new Connection(new Vertex(new Chars(), []), []);

        foreach ($this->keyPositionCases as $key => $positions) {
            $prev = null;
            $key = (string) $key;

            foreach ($positions as $position => $cases) {
                $vertex = new Vertex(new Chars($this->variants[$key]->value[$position]), $cases);

                if ($prev === null) {
                    $mainVertex->setNext($key, new Connection($vertex, $vertex->cases));
                    $vertex->setPrev($key, $mainVertex);
                }

                $graph[$key][$position] = $vertex;

                if (isset($prev)) {
                    $prev->setNext($key, new Connection($vertex, array_diff_assoc($vertex->cases, $prev->cases)));
                    $vertex->setPrev($key, $prev);
                }

                $prev = $vertex;
            }

            if ($prev !== null) {
                $prev->setNext($key, $lastConnection);
                $lastConnection->vertex->setPrev($key, $prev);
            }
        }

        foreach ($this->groups as [$group, $cases, $char]) {
            $vertex = new Vertex(new Chars($char), $cases);

            foreach ($group as $key => $position) {
                $key = (string) $key;

                foreach ($graph[$key][$position]->getNextConnections() as $keyA => $connection) {
                    $vertex->setNext((string) $keyA, $connection);
                    $connection->vertex->setPrev((string) $keyA, $vertex);
                }

                $prev = $graph[$key][$position]->getPrev($key);
                $graph[$key][$position] = $vertex;
                $prev?->setNext($key, new Connection($vertex, array_diff_assoc($vertex->cases, $prev->cases)));
            }
        }

        $lastGraphKey = array_key_last($graph);

        $this->print(
            this: $this,
            groups: $this->groups,
            lastGraphValue: $graph[$lastGraphKey],
            //connections: $this->connections,
        );

        return $this->vertexToSet($mainVertex);
    }

    private function vertexToSet(Vertex $vertex): Set
    {
        ['option' => $result] = $this->findNode($this->getUniqueConnections($vertex->getNextConnections()), $vertex->cases);

        return $result;
    }

    /**
     * @param Connection[] $connections
     *
     * @return Connection[]
     */
    private function getUniqueConnections(array $connections): array
    {
        $result = array_values($connections);
        $count = count($result);

        foreach ($result as $i => $value) {
            for ($j = $i + 1; $j < $count; $j++) {
                if ($value->isEqual($result[$j])) {
                    unset($result[$i]);
                    break;
                }
            }
        }

        return $result;
    }

    public function jsonSerialize(): array
    {
        $result = [];

        foreach ($this->keyPositionCases as $key => $casesByPositions) {
            foreach ($casesByPositions as $position => $cases) {
                $result[$key][$position . '[' . $this->variants[$key]->value[$position] . ']'] = $cases;
            }
        }

        return $result;
    }

    /**
     * @param Connection[] $connections
     * @param array<string, string> $node
     *
     * @return array{vertex: Vertex, branch: Select}
     */
    private function getBranch(array $connections, array $node, array $parents): array
    {
        /** @var array<string, array<string, Connection[]>> $cases */
        $cases = [];

        foreach ($connections as $connection) {
            foreach ($connection->cases as $case => $value) {
                $cases[$case][$value][] = $connection;
            }
        }

        if ($cases === []) {
            $this->print(this: $this, connections: $connections, node: $node, parents: $parents);
        }

        uasort($cases, fn (array $aCases, array $bCases) => count($bCases) <=> count($aCases));

        $select = (string) array_key_first($cases);
        $selectConnections = $cases[$select];
        unset($cases[$select]);
        $options = [];
        $vertex = null;

        foreach ($selectConnections as $value => $valueConnections) {
            $child = $node;
            $child[$select] = $value;
            asort($child);
            $newParents = $parents;
            $newParents[] = $node;
            ['vertex' => $vertex, 'option' => $options[$value]] = $this->findNode(
                $this->unsetCase($select, $valueConnections),
                $child,
                $newParents,
            );
        }

        return ['vertex' => $vertex, 'branch' => new Select($select, $options)];
    }

    /**
     * @param Connection[] $connections
     * @param array<string, string> $node
     * @param array<string, string>[] $parents
     *
     * @return array{vertex: Vertex|null, option: Set}
     */
    private function findNode(array $connections, array $node, array $parents = []): array
    {
        $vertex = null;
        $vertexParentNumber = null;
        $result = [];
        $chars = [];

        while ($connections !== []) {
            $selectConnections = [];

            foreach ($connections as $connection) {
                $parentNumber = $this->findParentNumber($node, $connection->vertex->cases, $parents);

                if ($parentNumber === true) {
                    continue;
                }

                if ($parentNumber === false) {
                    $selectConnections[] = $connection;
                } elseif ($vertexParentNumber === null || $parentNumber > $vertexParentNumber) {
                    $vertex = $connection->vertex;
                    $vertexParentNumber = $parentNumber;
                }
            }

            if ($selectConnections !== []) {
                if ($chars !== []) {
                    $chars = Chars::merge(...$chars);
                    $result[] = $chars;
                    $chars = [];
                }

                if (
                    count($selectConnections) === 1
                    && (string) $selectConnections[0]->vertex->chars === 'п'
                    && count($node) === 1
                    && ($node['gender'] ?? null) === 'other'
                ) {
                    //$this->print();
                }

                ['vertex' => $vertex, 'branch' => $branch] = $this->getBranch($selectConnections, $node, $parents);

                if (array_diff_assoc($node, $vertex->cases) !== []) {
                    break;
                }

                $connections = $this->getUniqueConnections($vertex->getNextConnections());
                $result[] = $branch;
                $chars[] = $vertex->chars;
                $vertex = null;
            } else {
                if ($vertex !== null) {
                    break;
                }

                $firstConnectionKey = array_key_first($connections);
                $firstConnection = $connections[$firstConnectionKey];
                $chars[] = $firstConnection->vertex->chars;
                $connections = $this->getUniqueConnections($firstConnection->vertex->getNextConnections());
            }
        }

        if ($chars !== []) {
            $chars = Chars::merge(...$chars);
            $result[] = $chars;
        }

        return ['vertex' => $vertex, 'option' => new Set(...$result)];
    }

    /**
     * @param Connection[] $connections
     *
     * @return Connection[]
     */
    private function unsetCase(string $case, array $connections): array
    {
        $result = [];

        foreach ($connections as $connection) {
            $cases = $connection->cases;
            unset($cases[$case]);
            $result[] = new Connection($connection->vertex, $cases, []);
        }

        return $result;
    }

    private function print(mixed ...$values): void
    {
        $this->print2(...$values);
        die;
    }

    private function print2(mixed ...$values): void
    {
        var_dump(json_encode($values, flags: JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    }

    private function findParentNumber(array $node, array $cases, array $parents): int|bool
    {
        if ($cases === $node) {
            return true;
        }

        if (array_diff_assoc($node, $cases) === []) {
            return false;
        }

        for ($i = count($parents) - 1; $i >=0; $i--) {
            if (array_diff_assoc($parents[$i], $cases) === []) {
                return $i;
            }
        }

        throw new LogicException('Wtf');
    }

    private function findFinalPosition(string $key, int $position): int
    {
        foreach ($this->finalPositions as $number => $finalPosition) {
            if (isset($finalPosition[0][$key]) && $finalPosition[0][$key] > $position) {
                return $number;
            }
        }

        //todo
    }
}