<?php

require __DIR__ . '/vendor/autoload.php';

use EugeneErg\StringParser\DataTransferObjects\Chars;
use EugeneErg\StringParser\DataTransferObjects\Select;
use EugeneErg\StringParser\DataTransferObjects\Set;
use EugeneErg\StringParser\DataTransferObjects\Variant;
use EugeneErg\StringParser\Founder2;


$founder = new Founder2();

$variants = [
    new Variant(['gender' => 'male', 'num_guests' => 'one'], Chars::fromString('Он пригласил одного гостя')),
    new Variant(['gender' => 'male', 'num_guests' => 'few'], Chars::fromString('Он пригласил {num_guests} гостей')),
    new Variant(['gender' => 'male', 'num_guests' => 'many'], Chars::fromString('Он пригласил {num_guests} гостей')),
    new Variant(['gender' => 'male', 'num_guests' => 'other'], Chars::fromString('Он пригласил {num_guests} гостей')),
    new Variant(['gender' => 'female', 'num_guests' => 'one'], Chars::fromString('Она пригласила одну гостью')),
    new Variant(['gender' => 'female', 'num_guests' => 'few'], Chars::fromString('Она пригласила {num_guests} гостей')),
    new Variant(['gender' => 'female', 'num_guests' => 'many'], Chars::fromString('Она пригласила {num_guests} гостей')),
    new Variant(['gender' => 'female', 'num_guests' => 'other'], Chars::fromString('Она пригласила {num_guests} гостей')),
    new Variant(['gender' => 'other', 'num_guests' => 'other'], Chars::fromString('Они пригласили гостей')),
];
//$variants = [
//    new Variant(['num_guests' => 'one'], Chars::fromString('гость')),
//    new Variant(['num_guests' => 'few'], Chars::fromString('{num_guests} гостя')),
//    new Variant(['num_guests' => 'many'], Chars::fromString('{num_guests} гостей')),
//    new Variant(['num_guests' => 'other'], Chars::fromString('гости')),
//];
$result = $founder->getStructure($variants);

var_dump(json_encode($result, flags: JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

die;



$message = '{gender, select,
    male {Он {num_guests, plural,
        one {пригласил одного гостя}
        few {пригласил # гостей}
        many {пригласил # гостей}
        other {пригласил # гостей}}}
    female {Она {num_guests, plural,
        one {пригласила одну гостью}
        few {пригласила # гостей}
        many {пригласила # гостей}
        other {пригласила # гостей}}}
    other {Они пригласили гостей}
}';