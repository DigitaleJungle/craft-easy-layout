<?php
namespace digitalejungle\crafteasylayout\controllers;

use Craft;
use craft\helpers\Cp;
use craft\models\EntryType;
use craft\web\Controller;
use craft\web\View;
use yii\web\Response;

use digitalejungle\crafteasylayout\Plugin as EasyLayout;

class SettingsController extends Controller
{
    protected array|int|bool $allowAnonymous = false;

    public function actionRefreshEntryTypeSelect(): Response
    {
        $this->requireCpRequest();
        $this->requirePostRequest();

        $request = \Craft::$app->getRequest();
        $metaId = (int)$request->getBodyParam('metaId', 0) ?: null;
        $selectedIds = array_map('intval', (array)$request->getBodyParam('selected', []));
        $namespace = $request->getBodyParam('namespace');

        $available = EasyLayout::$plugin->entryTypes->filterByMeta($metaId);
        $selected  = EasyLayout::$plugin->entryTypes->fromIds($selectedIds, $metaId);

        $view = \Craft::$app->getView();
        $view->setTemplateMode(\craft\web\View::TEMPLATE_MODE_CP);

        $chipsHtml = \craft\helpers\Cp::entryTypeSelectFieldHtml([
            'label'        => \Craft::t('easy-layout', 'Entry Types'),
            'instructions' => \Craft::t('easy-layout', 'Only types that include the selected Meta field will appear.'),
            'id'           => 'entryTypeSelect',
            'name'         => 'entryTypes[]',
            'values'       => $selected,
            'options'      => $available,
            'multiselect'  => true,
            'errors'       => [],
        ]);

        $chipsHtml = \craft\helpers\Html::namespaceHtml($chipsHtml, $namespace);

        return $this->asJson([
            'html' => $chipsHtml,
        ]);
    }

    private function entryTypeHasFieldId(EntryType $et, int $fieldId): bool
    {
        foreach ($et->getCustomFields() as $field) {
            if ((int) $field->id === $fieldId) {
                return true;
            }
        }
        return false;
    }
}
