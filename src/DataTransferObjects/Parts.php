<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final class Parts
{
    /** @var Part[][] */
    private array $items = [];

    /**
     * @param string[] $chars
     */
    public function getPart(int $position, array $chars): Part
    {
        $value = implode('', $chars);

        if (isset($this->items[$position][$value])) {
            $this->items[$position][$value]->incIndex();
        } else {
            $this->items[$position][$value] = new Part($position, $chars);
        }

        return $this->items[$position][$value];
    }

    /**
     * @return Part[][]
     */
    public function getItems(): array
    {
        return $this->items;
    }
}