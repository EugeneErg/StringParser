<?php

declare(strict_types=1);

namespace EugeneErg\StringParser;

use EugeneErg\StringParser\DataTransferObjects\Result;
use EugeneErg\StringParser\DataTransferObjects\Root;
use EugeneErg\StringParser\DataTransferObjects\Value;
use EugeneErg\StringParser\Exceptions\ParseException;

use function count;

use const PREG_SPLIT_NO_EMPTY;

/**
 * Splits a string into a tree of named regions described by a grammar (Root and Item):
 * each region starts and ends at a regular expression and may contain other regions.
 *
 * The subject is read character by character (UTF-8). At every character the children of
 * the current region are tried first, then its end pattern. Errors are ParseException
 * (a LogicException) with the line and column where the problem is.
 */
readonly class Parser
{
    /**
     * @throws ParseException a start or end pattern is not found, or a forbidden sequence is
     */
    public function parse(Root $root, string $subject): Result
    {
        $chars = preg_split('{}us', $subject, -1, PREG_SPLIT_NO_EMPTY);

        if ($chars === false) {
            throw new ParseException('The subject is not valid UTF-8.', 1, 1, 0);
        }

        if ($root->startPattern === null) {
            return $this->parseChars($chars, $root);
        }

        $charSubject = '';

        foreach ($chars as $pos => $char) {
            $charSubject .= $char;

            if (preg_match('{(?<startPattern>' . $root->startPattern . ')\\z}us', $charSubject, $matches) === 1) {
                // the region starts after its start pattern, or at it when the start is included
                $offset = $pos + 1 - ($root->includeStart ? $this->getLength($matches['startPattern']) : 0);

                return $this->parseChars($chars, $root, $offset);
            }
        }

        throw ParseException::at('Start pattern: ' . $root->startPattern . ' not found.', $chars, count($chars));
    }

    /**
     * @param list<string> $chars
     */
    private function parseChars(array $chars, Root $root, int &$offset = 0): Result
    {
        $subject = '';
        $children = [];
        $oldOffset = $offset;
        $opened = $offset;

        for (; $offset < count($chars); ++$offset) {
            $subject .= $chars[$offset];

            foreach ($root->children as $name => $item) {
                if (preg_match('{\\A(?<value>.*)(?<startPattern>' . $item->startPattern . ')(?<includeValue>.*)\\z}us', $subject, $matches) !== 1) {
                    continue;
                }

                $value = $this->createValue($root->save, $root->exclude, $matches['value'], $root->exception, $root->name, $chars, $oldOffset);

                if ($value !== null) {
                    $children[] = $value;
                }

                $offset = $oldOffset + $this->getLength($matches['value']) + ($item->includeStart ? 0 : $this->getLength($matches['startPattern']));
                $child = $this->parseChars($chars, $item->toRoot($name, $root->save), $offset);
                $subject = '';
                $oldOffset = $offset;

                if ($root->save) {
                    if ($item->save === null) {
                        foreach ($child->children as $childChild) {
                            $children[] = $childChild;
                        }
                    } else {
                        $children[] = $child;
                    }
                }

                --$offset;

                continue 2;
            }

            if ($root->endPattern !== null && preg_match('{(?<value>.*)(?<endPattern>' . $root->endPattern . ')(?<excludeValue>.*)\\z}us', $subject, $matches) === 1) {
                $value = $this->createValue($root->save, $root->exclude, $matches['value'], $root->exception, $root->name, $chars, $oldOffset);

                if ($value !== null) {
                    $children[] = $value;
                }

                if ($root->includeEnd) {
                    $end = $oldOffset + $this->getLength($matches['value']);
                    $value = $this->createValue(true, $root->exclude, $matches['endPattern'], $root->exception, $root->name, $chars, $end);

                    if ($value !== null) {
                        $children[] = $value;
                    }

                    $offset = $end + $this->getLength($matches['endPattern']);
                } else {
                    $offset = $oldOffset + $this->getLength($matches['value']);
                }

                return new Result($root->name, $children);
            }
        }

        if ($root->endPattern === null) {
            $value = $this->createValue(true, $root->exclude, $subject, $root->exception, $root->name, $chars, $oldOffset);

            if ($value !== null) {
                $children[] = $value;
            }

            return new Result($root->name, $children);
        }

        throw ParseException::at('End pattern: ' . $root->endPattern . ' not found for "' . $root->name . '" opened', $chars, $opened);
    }

    private function getLength(string $subject): int
    {
        return (int) preg_match_all('{.}us', $subject);
    }

    /**
     * @param list<string> $chars
     * @param int $offset where the value starts in $chars, for the position of an error
     */
    private function createValue(bool $save, string|null $exclude, string $value, string|null $exception, string $name, array $chars, int $offset): Value|null
    {
        if (!$save || $value === '') {
            return null;
        }

        $value = $exclude === null
            ? $value
            : (string) preg_replace('{' . $exclude . '}us', '', $value);

        if ($value !== '' && $exception !== null && preg_match('{(?<exception>' . $exception . ')}us', $value, $match) === 1) {
            throw ParseException::at('A forbidden sequence was found: "' . $match['exception'] . '" in "' . $name . '"', $chars, $offset);
        }

        return $value === '' ? null : new Value($name, $value);
    }
}
