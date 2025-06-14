<?php

declare(strict_types = 1);

namespace EugeneErg\StringParser;

use EugeneErg\StringParser\DataTransferObjects\Result;
use EugeneErg\StringParser\DataTransferObjects\Root;
use EugeneErg\StringParser\DataTransferObjects\Value;
use LogicException;

readonly class Parser
{
    public function parse(Root $root, string $subject): Result
    {
        $chars = preg_split('{}us', $subject, -1, PREG_SPLIT_NO_EMPTY);
        $charSubject = '';

        if ($root->startPattern !== null) {
            foreach ($chars as $pos => $char) {
                $charSubject .= $char;

                if (preg_match('{(?<startPattern>' . $root->startPattern . ')\\z}us', $charSubject, $matches)) {
                    $offset = $pos - ($root->includeStart ? $this->getLength($matches['startPattern']) : 0);

                    return $this->parseChars($chars, $root, $offset);
                }
            }

            throw new LogicException('Start pattern: ' . $root->startPattern . ' not found.');
        }

        return $this->parseChars($chars, $root);
    }

    /**
     * @param string[] $chars
     */
    private function parseChars(array $chars, Root $root, int &$offset = 0): Result
    {
        //var_dump('-> ' . $root->name. ': "' . implode('', array_slice($chars, $offset, 20)) . '"');
        $subject = '';
        $children = [];
        $oldOffset = $offset;

        for (; $offset < count($chars); $offset++) {
            $subject .= $chars[$offset];

            foreach ($root->children as $name => $item) {
                if (preg_match('{\\A(?<value>.*)(?<startPattern>' . $item->startPattern . ')(?<includeValue>.*)\\z}us', $subject, $matches)) {
                    if ($item->includeStart) {
                        $value = $this->createValue($root->save, $root->exclude, $matches['value'], $root->exception, $root->name);

                        if ($value !== null) {
                            $children[] = $value;
                        }

                        $offset = $oldOffset + $this->getLength($matches['value']);
                        $child = $this->parseChars($chars, $item->toRoot($name, $root->save), $offset);
                        $subject = '';
                        $oldOffset = $offset;
                    } else {
                        $value = $this->createValue($root->save, $root->exclude, $matches['value'], $root->exception, $root->name);

                        if ($value !== null) {
                            $children[] = $value;
                        }

                        $offset = $oldOffset + $this->getLength($matches['value']) + $this->getLength($matches['startPattern']);
                        $child = $this->parseChars($chars, $item->toRoot($name, $root->save), $offset);
                        $subject = '';
                        $oldOffset = $offset;
                    }

                    if ($root->save) {
                        if ($item->save === null) {
                            foreach ($child->children as $childChild) {
                                $children[] = $childChild;
                            }
                        } else {
                            $children[] = $child;
                        }
                    }

                    $offset--;
                    //var_dump('<- ' . $root->name . ': "' . implode('', array_slice($chars, $offset + 1, 20)) . '"');

                    continue(2);
                }
            }

            if ($root->endPattern !== null && preg_match('{(?<value>.*)(?<endPattern>' . $root->endPattern . ')(?<excludeValue>.*)\\z}us', $subject, $matches)) {
                $value = $this->createValue($root->save, $root->exclude, $matches['value'], $root->exception, $root->name);

                if ($value !== null) {
                    $children[] = $value;
                }

                if ($root->includeEnd) {
                    $value = $this->createValue(true, $root->exclude, $matches['endPattern'], $root->exception, $root->name);

                    if ($value !== null) {
                        $children[] = $value;
                    }

                    $offset = $oldOffset + $this->getLength($matches['value']) + $this->getLength($matches['endPattern']);
                } else {
                    $offset = $oldOffset + $this->getLength($matches['value']);
                }

                return new Result($root->name, $children);
            }
        }

        if ($root->endPattern === null) {
            $value = $this->createValue(true, $root->exclude, $subject, $root->exception, $root->name);

            if ($value !== null) {
                $children[] = $value;
            }

            return new Result($root->name, $children);
        }

        throw new LogicException('End pattern: ' . $root->endPattern . ' not found.');
    }

    private function getLength(string $subject): int
    {
        return (int) preg_match_all('{.}us', $subject);
    }

    private function createValue(bool $save, ?string $exclude, string $value, ?string $exception, string $name): ?Value
    {
        if (!$save || $value === '') {
            return null;
        }

        $value = $exclude === null
            ? $value
            : preg_replace('{' . $exclude . '}us', '', $value);

        if ($value !== '' && $exception !== null && preg_match('{(?<exception>' . $exception . ')}us', $value, $match)) {
            throw new LogicException('A forbidden sequence was found: "' . $match['exception'] . '"');
        }

        return $value === '' ? null : new Value($name, $value);
    }
}