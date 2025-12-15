<?php

declare(strict_types = 1);

function makeMutableGenerator(array &$array): Generator
{
    for (
        $value = reset($array),
        $key = key($array);
        $key !== null;
        $value = next($array),
        $key = key($array)
    ) {
        yield $key => $value;
    }
}


$result = [9];

foreach (makeMutableGenerator($result) as $value) {
    $add = intdiv($value, 2);

    if ($add > 0) {
        $result[] = $add;
    }
}

var_dump($result);