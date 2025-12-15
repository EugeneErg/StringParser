<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser\DataTransferObjects;

final class Link
{
    private ?self $previous = null;
    private ?self $next = null;

    public function __construct(public array $positions)
    {
    }

    public function getPrevious(): ?self
    {
        return $this->previous;
    }

    public function getNext(): ?self
    {
        return $this->next;
    }

    public function setPrevious(self $previous): void
    {
        if ($this->previous !== null) {
            $this->previous->next = null;
        }

        $this->previous = $previous;

        if (isset($previous->next)) {
            $previous->next->previous = null;
        }

        $previous->next = $this;
    }

    public function setNext(self $next): void
    {
        $next->setPrevious($this);
    }
}