<?php
namespace digitalejungle\crafteasylayout\controllers;

use Craft;
use craft\elements\Entry;
use craft\web\Controller;
use yii\web\Response;
use craft\base\ElementInterface;
use craft\base\FieldInterface;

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
     *
     * @var bool|array
     */
    protected array|bool $allowAnonymous = false;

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

        $fieldId   = (int)$request->getRequiredBodyParam('fieldId');
        $elementId = (int)$request->getRequiredBodyParam('elementId');
        $siteId    = $request->getBodyParam('siteId') ? (int)$request->getBodyParam('siteId') : null;
        $namespace = $request->getBodyParam('namespace');

        $elementsService = Craft::$app->getElements();
        $fieldsService   = Craft::$app->getFields();
        $view            = Craft::$app->getView();

        // Resolve the element (drafts & revisions supported by core resolver).
        // If $siteId is provided, prefer it; otherwise let Craft determine the site.
        $element = $elementsService->getElementById($elementId, null, $siteId);
        if (!$element instanceof ElementInterface) {
            return $this->asFailure(Craft::t('app', 'Invalid element.'));
        }

        $field = $fieldsService->getFieldById($fieldId);
        if (!$field instanceof FieldInterface) {
            return $this->asFailure(Craft::t('app', 'Invalid field.'));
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

            // FieldInterface::getInputHtml($value, ?ElementInterface $element = null, bool $inline = false)
            // is the canonical way to render a field’s input. (CP-only usage.) :contentReference[oaicite:3]{index=3}
            $html = $field->getInputHtml($value, $element, false);
        } catch (\Throwable $e) {
            // Always restore the namespace before bailing out.
            if ($oldNs !== null) {
                $view->setNamespace($oldNs);
            }
            Craft::error('[Easy Layout] render-input failed: '.$e->getMessage(), __METHOD__);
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
}
