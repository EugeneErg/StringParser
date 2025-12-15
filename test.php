<?php

use EugeneErg\StringParser\DataTransferObjects\IndexGroup2 as IndexGroup;

require __DIR__ . '/vendor/autoload.php';

/**
 * @param int[] $group
 * @param IndexGroup[] $indexes
 *
 * @return IndexGroup[]
 */
function addGroup(array $group, array $indexes): array
{
    $foundIndexes = [];
    $variantIndexes = [];
    $notFoundVariants = $group;

    foreach ($group as $variant => $position) {
        foreach ($indexes as $number => $index) {
            if ($index->hasVariant($variant)) {
                $variantIndexes[$number][$variant] = $position;
                $foundIndexes[$number] = $index;
                unset($notFoundVariants[$variant]);

                break;
            }
        }
    }

    $newGroup = [];

    foreach ($variantIndexes as $number => $subGroup) {
        $newGroup[$number] = $foundIndexes[$number]->unionGroup($subGroup);
    }

    $count = count($newGroup);

    if ($count > 1) {
        [$index, $value] = IndexGroup::merge($newGroup, $foundIndexes);

        foreach ($foundIndexes as $removedIndex => $subIndex) {
            unset($indexes[$removedIndex]);
        }

        $indexes[] = $index;

    } elseif ($count === 1) {
        $number = array_key_first($newGroup);
        $index = $indexes[$number];
        $value = $newGroup[$number];
    } else {
        $index = new IndexGroup();
        $value = 0;
        $indexes[] = $index;
    }

    foreach ($notFoundVariants as $variant => $position) {
        $index->addIndex($variant, $value, $position);
    }

    return $indexes;
}

function getItemResult(array $counts, IndexGroup $index, int $variantA, int $position, int $variantB): array
{
    [$from, $to] = $index->getRate($variantA, $position);
    $result = [];
    $prev = -1;

    foreach ($index->getPositions($variantB) as $value => $positionB) {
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

/**
 * @param int[] $counts
 *
 * @return int[]
 */
function getPositions(array $counts, IndexGroup $index, array $group, int $variantB): array
{
    $result = null;

    foreach ($group as $variantA => $positionA) {
        $itemResult = getItemResult($counts, $index, $variantA, $positionA, $variantB);
        $result = $result === null
            ? $itemResult
            : array_intersect($result, $itemResult);
    }

    return $result;
}

function getFirstRandGroup(array &$counts): array
{
    $count = rand(1, min(count($counts), 5));
    $randomVariants = $count === 1 ? [array_rand($counts)] : array_rand($counts, $count);
    $group = [];

    foreach ($randomVariants as $variant) {
        $key = array_rand($counts[$variant]);
        $value = $counts[$variant][$key];
        unset($counts[$variant][$key]);

        if ($counts[$variant] === []) {
            unset($counts[$variant]);
        }

        $group[$variant] = $value;
    }

    return $group;
}

/**
 * @param IndexGroup[] $indexes
 */
function getNextRandGroup(array $counts, array $originalCounts, array $indexes): array
{
    $count = rand(1, min(count($counts), 5));
    $randomVariants = $count === 1 ? [array_rand($counts)] : array_rand($counts, $count);
    $result = [];
    $groupsVariants = [];

    foreach ($randomVariants as $variantKey => $variant) {
        foreach ($indexes as $number => $index) {
            if ($index->hasVariant($variant)) {
                $groupsVariants[$number][] = $variant;
                unset($randomVariants[$variantKey]);

                break;
            }
        }
    }

    foreach ($randomVariants as $variant) {
        $result[$variant] = array_rand($counts[$variant]);
    }

    foreach ($groupsVariants as $number => $variants) {
        $rootVariant = array_shift($variants);
        $rootPosition = array_rand($counts[$rootVariant]);
        $group = [$rootVariant => $rootPosition];
        $result[$rootVariant] = $rootPosition;

        foreach ($variants as $variant) {
            $positions = getPositions($originalCounts, $indexes[$number], $group, $variant);

            if ($positions === []) {
                continue;
            }

            $value = $positions[array_rand($positions)];
            $key = array_search($value, $counts[$variant], true);//todo fix

            if ($key === false) {
                var_dump([
                    'positions' => json_encode($positions),
                    'value' => json_encode($value),
                    'variant' => $variant,
                    'counts' => json_encode($counts[$variant]),
                    'result' => json_encode($indexes, flags: JSON_PRETTY_PRINT),
                    'originalCounts' => json_encode($originalCounts[$variant]),
                ]);

                throw new LogicException('Position not found.');
            }

            $group[$variant] = $value;
            $result[$variant] = $value;
        }
    }

    return $result;
}

function removeGroupFromCounts(array $group, array &$rangeCounts): void
{
    foreach ($group as $variant => $position) {
       unset($rangeCounts[$variant][$position]);

       if ($rangeCounts[$variant] === []) {
           unset($rangeCounts[$variant]);
       }
    }
}

/**
 * @param array $groups
 * @param IndexGroup[] $result
 */
function check(array $groups, array $result): void
{
    $variantResults = [];

    foreach ($result as $number => $item) {
        foreach ($item->getVariants() as $variant) {
            $variantResults[$variant] = $number;
        }
    }

    foreach ($groups as $group) {
        $number = null;
        $value = null;

        foreach ($group as $variant => $position) {
            if (!isset($variantResults[$variant])) {
                var_dump($groups);

                throw new LogicException('Index not found.');
            }

            $newNumber = $variantResults[$variant];

            if ($number === null) {
                $number = $newNumber;
            } elseif ($number !== $newNumber) {
                var_dump($groups);

                throw new LogicException('Different index in group variants.');
            }

            $newValue = $result[$number]->getIndex($variant, $position);

            if ($value === null) {
                $value = $newValue;
            } elseif ($value !== $newValue) {
                var_dump($groups);

                throw new LogicException('Different index in group variants.');
            }
        }

        $coll = $result[$number]->getCount($value);

        if ($coll !== count($group)) {
            var_dump($groups);

            throw new LogicException('Incorrect index.');
        }
    }
}

$counts = [
    0 => 15,
    1 => 5,
    2 => 10,
    3 => 7,
    5 => 6,
    7 => 4
];
$rangeCounts = [];

foreach ($counts as $variant => $count) {
    $rangeCounts[$variant] = range(0, $count - 1);
}

$specGroups = [
    //[0 => 3],
    //[0 => 2],

    //[0 => 1, 1 => 2, 2 => 1, 3 => 1, 5 => 4, 7 => 2],
    //[0 => 8, 3 => 3, 5 => 5],
    //[0 => 4, 1 => 3, 2 => 10, 3 => 2, 7 => 4],

    //[0 => 1, 1 => 2, 2 => 0],
    //[1 => 0],
    //[0 => 0, 1 => 1],

    //[1 => 0],
    //[0 => 1, 1 => 1],
    //[0 => 0],

    //[0 => 0],
    //[1 => 0],
    //[0 => 1, 1 => 1],

    //[0 => 1],
    //[1 => 0],
    //[0 => 0, 1 => 1],

    //[0 => 0],
    //[1 => 1],
    //[0 => 1, 1 => 0],

    //[0 => 1],
    //[1 => 1],
    //[0 => 0, 1 => 0],

    //[0 => 1],
    //[1 => 0],
    //[0 => 2, 1 => 2],
    //[0 => 0, 1 => 1],
];

/**
 * __**__!__***
 * **__________***
 */

if ($specGroups !== []) {
    $group = array_shift($specGroups);
    $groups = [$group];
    var_dump(json_encode((object) $group));
    $result = addGroup($group, []);
    var_dump(json_encode($result, flags: JSON_PRETTY_PRINT));
    check($groups, $result);

    foreach ($specGroups as $group) {
        $groups[] = $group;
        var_dump(json_encode((object) $group));
        $result = addGroup($group, $result);
        var_dump(json_encode($result, flags: JSON_PRETTY_PRINT));
        check($groups, $result);
    }
} else {
    $test = 1;
    do {
        $count = 20;//rand(1, 100);
        $counts = [];

        for ($i = 0; $i < $count; $i++) {
            $counts[$i] = 10;//rand(5, 20);
        }

        $rangeCounts = [];

        foreach ($counts as $variant => $count) {
            $rangeCounts[$variant] = range(0, $count - 1);
        }

        $group = getFirstRandGroup($rangeCounts);
        $groups = [$group];
            var_dump(json_encode((object) $group));
        $result = addGroup($group, []);
            var_dump(json_encode($result, flags: JSON_PRETTY_PRINT));
        check($groups, $result);

//        $case = [
//            [                                3 => 3,         5 => 5,         7 => 7        ],
//            [        1 => 2,                                 5 => 4,                 8 => 8],
//            [                2 => 5,                         5 => 8                        ],
//        ];
//
//        foreach ($case as $variant => $indexes) {
//            foreach ($indexes as $value => $position) {
//               unset($rangeCounts[$variant][$position]);
//
//               if ($rangeCounts[$variant] === []) {
//                   unset($rangeCounts[$variant]);
//               }
//            }
//        }
//
//        $result = [
//            new IndexGroup($case),
//        ];


        //var_dump(json_encode($result, flags: JSON_PRETTY_PRINT));

        while ($rangeCounts !== []) {
            $group = getNextRandGroup($rangeCounts, $counts, $result);
            removeGroupFromCounts($group, $rangeCounts);
            $groups[] = $group;
                var_dump(json_encode((object) $group));
            $result = addGroup($group, $result);
                var_dump(json_encode($result, flags: JSON_PRETTY_PRINT));
            check($groups, $result);
        }

        var_dump('test: ' . $test);
        //sleep(1);
        $test++;
    } while (false);
}

die;


//0: 0123456789ABCDF
//1:                01234
//2:                     0123456789
//3:                               0123456
//5:                                      012345
//7:                                            0123
$result = [];
$result = addGroup([0 => 1, 3 => 2, 7 => 0], []);
//var_dump(['!!!' => json_encode($result, flags: JSON_PRETTY_PRINT)], $result);die;

//0: 0[1]23456789ABCDF
//1:                  01234
//2:                       0123456789
//3:                                 01[2]3456
//5:                                          012345
//7:                                                [0]123
// =>
//0: 0                 [1]23456789ABCDF
//1:  01234
//2:       0123456789
//3:                 01[2]             3456
//5:                                        012345
//7:                                              [0]123
$result = addGroup([0 => 4, 5 => 3, 7 => 2], $result);
$result = addGroup([2 => 4, 1 => 2], $result);
$result = addGroup([0 => 9, 2 => 8], $result);


var_dump(json_encode($result, flags: JSON_PRETTY_PRINT), $positions);

//!!! Рабочая версия алгоритма !!!