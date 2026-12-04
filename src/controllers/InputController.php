<?php

namespace digitalejungle\crafteasylayout\controllers;

use Craft;
use craft\base\ElementInterface;
use craft\base\FieldInterface;
use craft\elements\Entry;
use craft\errors\FieldNotFoundException;
use craft\fieldlayoutelements\CustomField;
use craft\web\Controller;
use digitalejungle\crafteasylayout\fields\EasyLayoutGridField;
use digitalejungle\crafteasylayout\helpers\GridMath;
use digitalejungle\crafteasylayout\Plugin as EasyLayout;
use yii\web\ForbiddenHttpException;
use yii\web\Response;

/**
 * Re-renders a single field’s input HTML for the current element,
 * so the client can refresh the UI after creating/updating a nested entry.
 *
 * Route: easy-layout/input/render-input
 */
class InputController extends Controller
{
    /**
     * Only authenticated control-panel users may call this.
     * Set to `true` or an array of actions to allow public access.
     */
    protected array|bool|int $allowAnonymous = false;

    /**
     * POST /actions/easy-layout/input/render-input
     *
     * Body params:
     * - fieldId: int (required) — the EasyLayoutGrid field ID to render
     * - elementId: int (required) — the parent element being edited
     * - siteId: int (optional) — site to resolve the element in; falls back to element’s site
     * - namespace: string (optional) — input namespace currently active in the form
     *
     * @return Response
     */
    public function actionRenderInput(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson(); // Ensures JSON structure/format. :contentReference[oaicite:1]{index=1}

        $request = Craft::$app->getRequest();

        $fieldId = (int)$request->getRequiredBodyParam('fieldId');
        $elementId = (int)$request->getRequiredBodyParam('elementId');
        $siteId = $request->getBodyParam('siteId') ? (int)$request->getBodyParam('siteId') : null;
        $namespace = $request->getBodyParam('namespace');

        $elementsService = Craft::$app->getElements();
        $fieldsService = Craft::$app->getFields();
        $view = Craft::$app->getView();

        // Resolve the element (drafts & revisions supported by core resolver).
        // If $siteId is provided, prefer it; otherwise let Craft determine the site.
        $element = $elementsService->getElementById($elementId, null, $siteId);
        if (!$element instanceof ElementInterface) {
            return $this->asFailure(Craft::t('app', 'Invalid element.'));
        }

        $field = $fieldsService->getFieldById($fieldId);
        // Matched by id, not handle — a layout can give a field its own
        // per-layout handle override, which isFieldIncluded($handle) would
        // then never match against the field's own global handle.
        $isFieldInLayout = $element->getFieldLayout()?->isFieldIncluded(
            function($layoutField) use ($fieldId) {
                if (!$layoutField instanceof CustomField) {
                    return false;
                }
                try {
                    // A layout can hold a *different* field whose own reference
                    // has gone stale (e.g. deleted outside the normal UI flow);
                    // that must not fail this field's own lookup.
                    return $layoutField->getField()->id === $fieldId;
                } catch (FieldNotFoundException) {
                    return false;
                }
            },
        ) ?? false;
        if (!$field instanceof FieldInterface || !$isFieldInLayout) {
            return $this->asFailure(Craft::t('app', 'Invalid field.'));
        }

        // This renders the field's *input* (editable) HTML, not a read-only
        // view — canSave, not canView, matches actionSaveLayout below.
        if (!$elementsService->canSave($element)) {
            throw new ForbiddenHttpException('User is not authorized to edit this element.');
        }

        // Temporarily adopt the current form’s input namespace (if supplied),
        // so generated input names/IDs match what the page expects.
        // Save/restore to avoid leaking state across requests.
        $oldNs = $view->getNamespace();       // Craft\web\View exposes namespace helpers. :contentReference[oaicite:2]{index=2}
        if (is_string($namespace) && $namespace !== '') {
            $view->setNamespace($namespace);
        }

        try {
            // Important: get the field VALUE *from the element*, then ask the field to render its input.
            $value = $element->getFieldValue($field->handle);

            // FieldInterface::getInputHtml($value, ?ElementInterface $element)
            // is the canonical way to render a field’s input. (CP-only usage.) :contentReference[oaicite:3]{index=3}
            $html = $field->getInputHtml($value, $element);
        } catch (\Throwable $e) {
            // Always restore the namespace before bailing out.
            if ($oldNs !== null) {
                $view->setNamespace($oldNs);
            }
            Craft::error('[Easy Layout] render-input failed: ' . $e->getMessage(), __METHOD__);
            return $this->asFailure(Craft::t('app', 'Couldn’t render the field input.'));
        }

        // Restore previous namespace.
        if ($oldNs !== null) {
            $view->setNamespace($oldNs);
        }

        return $this->asJson([
            'html' => $html,
        ]);
    }

    /**
     * POST /actions/easy-layout/input/save-layout
     *
     * Persists a single nested entry's width and position (grid columns,
     * plus row index), right after a GridStack drag/resize.
     *
     * Body params:
     * - fieldId: int (required) — the EasyLayoutGrid field the entry belongs to
     * - entryId: int (required) — the nested entry being moved/resized
     * - width: int (required) — the new width, in grid columns
     * - x: int (optional) — the new horizontal position, in grid columns
     * - y: int (optional) — the new row index
     */
    public function actionSaveLayout(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $request = Craft::$app->getRequest();
        $fieldId = (int)$request->getRequiredBodyParam('fieldId');
        $entryId = (int)$request->getRequiredBodyParam('entryId');
        $width = (int)$request->getRequiredBodyParam('width');
        $x = $request->getBodyParam('x');
        $x = $x !== null ? (int)$x : null;
        $y = $request->getBodyParam('y');
        $y = $y !== null ? (int)$y : null;

        $field = Craft::$app->getFields()->getFieldById($fieldId);
        if (!$field instanceof EasyLayoutGridField) {
            return $this->asFailure(Craft::t('easy-layout', 'Invalid field.'));
        }

        $entry = Craft::$app->getElements()->getElementById($entryId, Entry::class);
        // The entry must actually belong to THIS field, or we'd let any grid move anybody's entry.
        if (!$entry instanceof Entry || (int)$entry->fieldId !== (int)$field->id) {
            return $this->asFailure(Craft::t('easy-layout', 'Invalid entry.'));
        }

        if (!Craft::$app->getElements()->canSave($entry)) {
            throw new ForbiddenHttpException('User is not authorized to edit this entry.');
        }

        $clampedWidth = GridMath::clampWidth($width, $field->minWidth, $field->gridSize);
        $clampedX = $x !== null ? GridMath::clampX($x, $clampedWidth, $field->gridSize) : null;
        $clampedY = $y !== null ? max(0, $y) : null;

        EasyLayout::$plugin->widths->setLayout($entry->id, $clampedWidth, $clampedX, $clampedY);

        return $this->asJson(['width' => $clampedWidth, 'x' => $clampedX, 'y' => $clampedY]);
    }
}
