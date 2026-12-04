<?php

namespace digitalejungle\crafteasylayout\helpers;

/**
 * Grid-column arithmetic shared by the save-layout action and the front-end
 * Bootstrap-class renderer. Pure functions, no Craft dependency, so they're
 * testable without booting the CMS.
 */
final class GridMath
{
    /** Clamp a width to [max(minWidth, 1), gridSize]. */
    public static function clampWidth(int $width, ?int $minWidth, int $gridSize): int
    {
        return max($minWidth ?: 1, min($gridSize, $width));
    }

    /** Clamp x so a block of the given width never runs past the grid's right edge. */
    public static function clampX(int $x, int $width, int $gridSize): int
    {
        return max(0, min($gridSize - $width, $x));
    }

    /** Scale a width on a gridSize-column grid to Bootstrap's fixed 12-column grid (1-12). */
    public static function toBootstrapColumns(int $width, int $gridSize): int
    {
        return max(1, min(12, (int)round($width / $gridSize * 12)));
    }

    /** Scale a relative gap on a gridSize-column grid to a Bootstrap offset (0-11). */
    public static function toBootstrapOffset(int $relativeX, int $gridSize): int
    {
        return max(0, min(11, (int)round($relativeX / $gridSize * 12)));
    }

    /**
     * The Bootstrap offset for a block at $x, given the blocks already
     * placed earlier in its row. The gap is measured from the rightmost
     * edge those blocks reach, not from column 0 — a row that itself
     * starts past x=0 (its first block isn't at the left edge) must not
     * carry that same starting gap into every block after it.
     *
     * @param array<array{0: int, 1: int}> $precedingBlocks each a [x, width] pair
     */
    public static function rowOffset(int $x, array $precedingBlocks, int $gridSize): int
    {
        $precedingEnd = 0;
        foreach ($precedingBlocks as [$blockX, $blockWidth]) {
            $precedingEnd = max($precedingEnd, $blockX + $blockWidth);
        }

        $relativeX = max(0, $x - $precedingEnd);
        return self::toBootstrapOffset($relativeX, $gridSize);
    }
}
