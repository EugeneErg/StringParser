<?php

declare(strict_types=1);

namespace EugeneErg\StringParser\Exceptions;

use LogicException;

use function array_slice;

/**
 * The subject does not follow the grammar. A LogicException, as the parser threw before,
 * now with the place: lineNumber and column (from 1, in characters) and the character offset
 * (from 0). Exception::$line stays the line of PHP code that threw it.
 */
final class ParseException extends LogicException
{
    public function __construct(
        string $message,
        public readonly int $lineNumber,
        public readonly int $column,
        public readonly int $offset,
    ) {
        parent::__construct($message);
    }

    /**
     * @param list<string> $chars the subject, character by character
     * @param int $offset the character the problem is at
     */
    public static function at(string $message, array $chars, int $offset): self
    {
        $line = 1;
        $column = 1;

        foreach (array_slice($chars, 0, $offset) as $char) {
            if ($char === "\n") {
                ++$line;
                $column = 1;
            } else {
                ++$column;
            }
        }

        return new self(rtrim($message, '.') . ' at line ' . $line . ', column ' . $column . '.', $line, $column, $offset);
    }
}
