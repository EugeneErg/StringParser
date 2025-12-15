<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser;

use EugeneErg\StringParser\DataTransferObjects\Parts;
use EugeneErg\StringParser\DataTransferObjects\Part;
use EugeneErg\StringParser\DataTransferObjects\Set;
use EugeneErg\StringParser\DataTransferObjects\Variant;
use EugeneErg\StringParser\DataTransferObjects\Variants;

readonly class Founder
{
    /**
     * @param Variant[] $variants
     */
    public function getStructure(array $variants): Set
    {
        $keys = array_keys($variants);//todo
        $variants = array_values($variants);
        $groups = [];
        $generalGroup = [];
        $partIndexes = [];

        foreach ($variants as $key => $variant) {
            $splitVariants = Variants::fromVariant($variant);
            $generalGroup[$key] = $splitVariants;
            $partIndexes[$key] = new Parts();

            foreach ($variant->cases as $case => $value) {
                $groups[$case][$value][$key] = $splitVariants;
            }
        }

        $parts = [];

        foreach ($generalGroup as $posA => $variantA) {
            for ($posB = $posA + 1; $posB < count($generalGroup); $posB++) {
                $variantB = $generalGroup[$posB];
                [$parts[$posA][$posB], $parts[$posB][$posA]] = $this->getParts(
                    $variantA,
                    $variantB,
                    $partIndexes[$posA],
                    $partIndexes[$posB],
                );
            }
        }

        foreach ($partIndexes as $key => $partIndex) {
            $this->getIntersections($partIndex);
        }




        die;



        //todo Нужно найти конфликтующие варианты и выбрать один из них
        //todo необходимо проиндексировать варианты
        //todo необходимо подобрать токены, сумма индексов которых будет наибольшей.







        return $this->getGroupStructure($generalGroup, $groups);



        /**
         * todo
            определять части, точно не находящиеся в одной группе
            часть может не находиться ни в одной группе (селект не добавляет символов, только задает правила ветвления)
            в каких бы группах не была часть, есть вероятность, что она задается вместе с остальными символами из своего варианта в любой другой группе

           todo
            подумать, что делать при повторах: В одной строке две буквы т, в другом одна. Одна лишняя.
            как определить, какая?
            подумать, что делать если одна строка 0123456789, а другая 9876543210. Очевидно что только один символ общий

         */

        do {
            $changed = false;

            foreach ($groups as $case => $values) {
                foreach ($values as $value => $variants) {
                    $groups[$case][$value] = $this->unsetDiff((string) $case, $variants, $changed);
                }
            }
        } while ($changed);


        var_export($allVariants);die;
    }

    /**
     * @param Variants[] $variants
     *
     * @return Variants[]
     */
    private function unsetDiff(string $case, array $variants, bool &$changed): array
    {
        if (count($variants) < 2) {
            return $variants;
        }

        $compare = static fn (Variant $variantA, Variant $variantB) => $variantA->value <=> $variantB->value;
        $arguments = array_map(
            static fn (Variants $variants) => $variants->getVariants($case),
            $variants,
        );
        $arguments[] = $compare;
        $intersects = array_uintersect_assoc(...$arguments);

        foreach ($variants as $variant) {
            $badVariants = array_udiff_assoc($variant->getVariants($case), $intersects, $compare);

            if ($badVariants !== []) {
                $changed = true;
            }

            foreach ($badVariants as $pos => $char) {
                $variant->unsetCase((string) $pos, $case);
            }
        }

        return $variants;
    }

    /**
     * @param Variants[] $variants
     */
    private function getMatchCount(array $variants, int $position): int
    {
        if ($variants === []) {
            return 0;
        }

        $first = array_key_first($variants);
        $firstVariant = $variants[$first];

        if (count($variants) === 1) {
            return count($firstVariant->chars) - $position;
        }

        for ($result = 0; $result + $position < count($firstVariant->cases); $result++) {
            $value = $firstVariant->cases[$result + $position];

            foreach ($variants as $variant) {
                if (($variant->chars[$result + $position] ?? null) !== $value) {
                    return $result;
                }
            }
        }

        return count($firstVariant->chars) - $position;
    }

    private function getGroupStructure(array $generalGroup, array $groups, int &$position = 0): Set
    {
        $result = [];
        $count = $this->getMatchCount($generalGroup, $position);

        if ($count > 0) {
            //$result[] = $generalGroup
            $position += $count;
        }
    }

    /**
     * @return array{0: Part[], 1: Part[]}
     */
    private function getParts(Variants $variantA, Variants $variantB, Parts $partsA, Parts $partsB): array
    {
        $m = count($variantA->chars);
        $n = count($variantB->chars);
        $dp = array_fill(0, $m + 1, array_fill(0, $n + 1, 0));

        for ($i = 1; $i <= $m; $i++) {
            for ($j = 1; $j <= $n; $j++) {
                $dp[$i][$j] = $variantA->chars[$i - 1] === $variantB->chars[$j - 1]
                    ? $dp[$i - 1][$j - 1] + 1
                    :  max($dp[$i - 1][$j], $dp[$i][$j - 1]);
            }
        }

        $i = $m; $j = $n;
        $commonA = [];
        $commonB = [];
        $resultA = [];
        $resultB = [];
        $aPos = $m + 1;
        $bPos = $n + 1;

        while ($i > 0 && $j > 0) {
            if ($variantA->chars[$i - 1] === $variantB->chars[$j - 1]) {
                if ($aPos === $i && $bPos === $j) {
                    $resultA = $variantA->chars[$i - 1] . $resultA;
                    $resultB = $variantB->chars[$j - 1] . $resultB;
                    $aPos--;
                    $bPos--;
                } else {
                    if ($resultA !== []) {
                        $commonA[] = $partsA->getPart($aPos, $resultA);
                    }

                    if ($resultB !== []) {
                        $commonB[] = $partsB->getPart($bPos, $resultB);
                    }

                    $aPos = $i - 1;
                    $resultA = $variantA->chars[$i - 1];
                    $bPos = $j - 1;
                    $resultB = $variantB->chars[$j - 1];
                }

                $i--; $j--;
            } elseif ($dp[$i - 1][$j] > $dp[$i][$j - 1]) {
                $i--;
            } else {
                $j--;
            }
        }

        if ($resultA !== []) {
            $commonA[] = $partsA->getPart($aPos, $resultA);
        }

        if ($resultB !== []) {
            $commonB[] = $partsB->getPart($bPos, $resultB);
        }

        return [array_reverse($commonA), array_reverse($commonB)];
    }

    private function getIntersections(Parts $partIndex)
    {
        $items = $partIndex->getItems();

        //foreach ()

    }
}