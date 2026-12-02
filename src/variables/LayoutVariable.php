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
}
