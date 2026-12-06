<?php

namespace digitalejungle\crafteasylayout\variables;

use digitalejungle\crafteasylayout\Plugin as EasyLayout;

/**
 * Access these methods via craft.easyLayout.* in Twig.
 */
class LayoutVariable
{
    /**
     * Returns the Bootstrap col/offset classes for a nested entry, e.g.
     * "col-md-6 offset-md-2". The field's own gridSize setting is looked up
     * automatically, so it never needs to be passed in.
     */
    public function getBootstrapClasses(int $entryId, string $breakpoint = 'md'): string
    {
        return EasyLayout::$plugin->widths->getBootstrapClasses($entryId, $breakpoint);
    }

    /**
     * Returns the grid column (x position) a nested entry was placed on
     * within its row.
     */
    public function getX(int $entryId): ?int
    {
        return EasyLayout::$plugin->widths->getX($entryId);
    }

    /**
     * Returns the grid row (y position) a nested entry was placed on, so a
     * template can tell where one row ends and the next begins.
     */
    public function getY(int $entryId): ?int
    {
        return EasyLayout::$plugin->widths->getY($entryId);
    }

    /**
     * Whether this nested entry starts a fresh row, so a template can
     * insert a wrap before it without tracking the previous row itself.
     */
    public function getBootstrapNewLine(int $entryId): bool
    {
        return EasyLayout::$plugin->widths->getBootstrapNewLine($entryId);
    }
}
