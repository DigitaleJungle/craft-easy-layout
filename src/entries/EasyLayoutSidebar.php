<?php
namespace digitalejungle\crafteasylayout\entries;

use Craft;
use craft\base\ElementInterface;
use craft\fieldlayoutelements\FieldLayoutElement;

/**
 * Adds custom HTML to the *sidebar* of Matrix blocks that belong to an
 * Easy-Layout Matrix field.
 *
 * Because we return `isSelectable() === false`, authors won’t see this
 * element in the field-layout designer; we’ll inject it automatically.
 */
class EasyLayoutSidebar extends FieldLayoutElement
{
    /* ──────────────────────────────
     *  Meta / UI designer helpers
     * ─────────────────────────── */

    public static function displayName(): string
    {
        return Craft::t('easy-layout', 'Easy-Layout Sidebar');
    }

    /** Not shown in the layout designer – we auto-insert it. */
    public static function isSelectable(): bool
    {
        return false;
    }

    /** Optional glyph in the layout designer (SVG path or null). */
    public static function icon(): ?string
    {
        return '@easy-layout/icon.svg';  // provide one later, or return null
    }

    /* ──────────────────────────────
     *  Rendering
     * ─────────────────────────── */

    /**
     * HTML that appears in the element-editor *sidebar*.
     *
     * @param mixed $value      Always `null` for UI elements (no data to load)
     * @param ElementInterface|null $element  The Matrix block element
     */
    public function getInputHtml(mixed $value, ?ElementInterface $element): string
    {
        return Craft::$app->getView()->renderTemplate(
            'easy-layout/_entrySidebar',
            [
                'element'   => $element,      // MatrixBlock (Entry element)
                'gridSize'  => $element?->getField()->gridSize ?? null,
                'stacking'  => $element?->getField()->allowStacking ?? null,
            ],
            Craft::$app->getView()::TEMPLATE_MODE_CP
        );
    }
}
