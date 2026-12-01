<?php

declare(strict_types=1);

namespace Tests;

use EugeneErg\StringParser\DataTransferObjects\Item;
use EugeneErg\StringParser\DataTransferObjects\Result;
use EugeneErg\StringParser\DataTransferObjects\Root;
use EugeneErg\StringParser\DataTransferObjects\Value;
use EugeneErg\StringParser\Exceptions\ParseException;
use EugeneErg\StringParser\Parser;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 */
final class ParserTest extends TestCase
{
    /**
     * A quoted string with escapes: a quote ends it unless an odd number of backslashes is before it.
     */
    private const STRING_END = '(?<!\\\\)(?:\\\\\\\\)*"';

    /**
     * @return list<mixed>
     */
    private static function tree(Result $result): array
    {
        return [$result->name, array_map(
            static fn (Result|Value $child): mixed => $child instanceof Value ? $child->value : self::tree($child),
            $result->children,
        )];
    }

    #[Test]
    public function regionsNest(): void
    {
        $root = new Root('expr', children: ['group' => new Item('\\(', '\\)', children: ['group' => new Item('\\(', '\\)')])]);

        // the end is a value of its region (includeEnd), whitespace is left out (exclude)
        $this->assertSame(
            ['expr', ['a', ['group', ['b', ['group', ['c', ')']], ')']], 'd']],
            self::tree((new Parser())->parse($root, 'a (b (c)) d')),
        );
    }

    #[Test]
    public function anEndLeftOutIsReadAgainByTheParent(): void
    {
        // includeEnd: false leaves the end where it is: here the parent reads ")" as text
        $root = new Root('expr', children: ['group' => new Item('\\(', '\\)', includeEnd: false)]);

        $this->assertSame(['expr', ['a', ['group', ['b']], ')c']], self::tree((new Parser())->parse($root, 'a(b)c')));
    }

    #[Test]
    public function escapedQuotesNeedTheirBackslashesCounted(): void
    {
        $root = new Root('po', children: ['string' => new Item('"', self::STRING_END, exclude: null)]);

        // the backslashes before the closing quote are part of the end value
        $this->assertSame(
            ['po', ['msgid', ['string', ['a \\"b', '"']], ['string', ['C:', '\\\\"']]]],
            self::tree((new Parser())->parse($root, 'msgid "a \\"b" "C:\\\\"')),
        );
    }

    #[Test]
    public function aStartCanBelongToTheRegion(): void
    {
        $root = new Root('text', exclude: null, children: ['tag' => new Item('<', '>', includeStart: true, exclude: null)]);

        $this->assertSame(['text', ['a ', ['tag', ['<b', '>']], ' c']], self::tree((new Parser())->parse($root, 'a <b> c')));
    }

    #[Test]
    public function whitespaceIsExcludedByDefault(): void
    {
        $this->assertSame(['words', ['abc']], self::tree((new Parser())->parse(new Root('words'), " a b\tc\n")));
        $this->assertSame(['words', [" a b\tc\n"]], self::tree((new Parser())->parse(new Root('words', exclude: null), " a b\tc\n")));
    }

    #[Test]
    public function aRegionCanBeMergedIntoItsParentOrLeftOut(): void
    {
        $merged = new Root('r', children: ['quote' => new Item("'", "'", save: null)]);
        $unsaved = new Root('r', children: ['comment' => new Item('/\\*', '\\*/', save: false)]);

        $this->assertSame(['r', ['a', 'b', "'", 'c']], self::tree((new Parser())->parse($merged, "a'b'c")));
        // the text of an unsaved region is left out, its included end is still a value
        $this->assertSame(['r', ['a', ['comment', ['*/']], 'c']], self::tree((new Parser())->parse($unsaved, 'a/*b*/c')));
    }

    #[Test]
    public function theRootCanStartLater(): void
    {
        $this->assertSame(['body', ['inside']], self::tree((new Parser())->parse(new Root('body', startPattern: '\\{', endPattern: '\\}'), 'before {inside} after')));
        $this->assertSame(
            ['body', ['{in', ['part', ['side', ']']]]],
            self::tree((new Parser())->parse(new Root('body', startPattern: '\\{', endPattern: '\\}', includeStart: true, children: ['part' => new Item('\\[', '\\]')]), 'x{in[side]}')),
        );
    }

    #[Test]
    public function anUnclosedRegionSaysWhereItWasOpened(): void
    {
        $root = new Root('po', children: ['string' => new Item('"', self::STRING_END, exclude: null)]);

        try {
            (new Parser())->parse($root, "msgid \"ok\"\nmsgstr \"Привет\nmsgid");
            self::fail('No exception');
        } catch (ParseException $exception) {
            $this->assertSame('End pattern: ' . self::STRING_END . ' not found for "string" opened at line 2, column 9.', $exception->getMessage());
            $this->assertSame([2, 9, 19], [$exception->lineNumber, $exception->column, $exception->offset]);
        }
    }

    #[Test]
    public function aForbiddenSequenceSaysWhereItsValueStarts(): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('A forbidden sequence was found: " " in "name" at line 2, column 3.');

        (new Parser())->parse(new Root('r', exclude: null, children: ['name' => new Item('\\{', '\\}', exception: '\\s', exclude: null)]), "x\n {a b}");
    }

    #[Test]
    public function aMissingStartIsReportedAtTheEnd(): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('Start pattern: \\{ not found at line 1, column 4.');

        (new Parser())->parse(new Root('body', startPattern: '\\{'), 'abc');
    }

    #[Test]
    public function invalidUtf8IsRefused(): void
    {
        $this->expectException(ParseException::class);
        $this->expectExceptionMessage('not valid UTF-8');

        (new Parser())->parse(new Root('r'), "\xFF");
    }
}
