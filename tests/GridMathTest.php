<?php

namespace digitalejungle\crafteasylayout\tests;

use digitalejungle\crafteasylayout\helpers\GridMath;
use PHPUnit\Framework\TestCase;

final class GridMathTest extends TestCase
{
    public function testClampWidthStaysWithinGrid(): void
    {
        self::assertSame(12, GridMath::clampWidth(20, 1, 12), 'width past the grid caps at gridSize');
        self::assertSame(1, GridMath::clampWidth(0, null, 12), 'no minWidth still floors at 1');
        self::assertSame(3, GridMath::clampWidth(3, 2, 12), 'width already inside bounds is unchanged');
        self::assertSame(2, GridMath::clampWidth(1, 2, 12), 'width below minWidth floors at minWidth');
    }

    public function testClampXKeepsBlockOnGrid(): void
    {
        self::assertSame(6, GridMath::clampX(6, 6, 12), 'x that exactly fits the remaining width is unchanged');
        self::assertSame(6, GridMath::clampX(10, 6, 12), 'x that would push the block past the right edge clamps back');
        self::assertSame(0, GridMath::clampX(-3, 6, 12), 'negative x floors at 0');
    }

    public function testBootstrapColumnsScalesAndClamps(): void
    {
        self::assertSame(6, GridMath::toBootstrapColumns(6, 12), 'half the grid is half of 12 columns');
        self::assertSame(12, GridMath::toBootstrapColumns(12, 12), 'full width is all 12 columns');
        self::assertSame(1, GridMath::toBootstrapColumns(0, 12), 'zero width still gets at least 1 column');
        self::assertSame(6, GridMath::toBootstrapColumns(3, 6), 'scales correctly from a non-12 grid size');
    }

    public function testBootstrapOffsetClampsToMax(): void
    {
        self::assertSame(0, GridMath::toBootstrapOffset(0, 12), 'no gap means no offset');
        self::assertSame(6, GridMath::toBootstrapOffset(6, 12), 'half a grid gap is half of 12 columns');
        self::assertSame(11, GridMath::toBootstrapOffset(12, 12), 'a full-grid gap still clamps to Bootstrap\'s max offset of 11');
    }

    public function testRowOffsetMeasuresFromThePrecedingBlocksEdgeNotFromZero(): void
    {
        // A row whose first block starts at x=2 (not x=0): the next block,
        // right after it with no real gap, must get offset 0 — not the same
        // offset as the first block, which summing widths instead of edges
        // used to produce.
        self::assertSame(0, GridMath::rowOffset(4, [[2, 2]], 6), 'a block flush against the preceding one gets no offset');

        // The row's own first block has no preceding siblings, so its offset
        // is still its raw x position.
        self::assertSame(4, GridMath::rowOffset(2, [], 6), 'a row that itself starts past column 0 keeps that gap');

        // A genuine gap after the preceding block is still measured correctly.
        self::assertSame(2, GridMath::rowOffset(5, [[2, 2]], 6), 'a real gap past the preceding block\'s edge is kept');
    }
}
