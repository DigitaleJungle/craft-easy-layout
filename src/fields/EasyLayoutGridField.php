<?php
namespace digitalejungle\crafteasylayout\fields;

use Craft;
use craft\fields\Matrix;
use craft\helpers\Cp;
use craft\models\EntryType;
use craft\helpers\Html;
use craft\web\View;
use craft\base\ElementInterface; 
use craft\elements\db\ElementQueryInterface;
use digitalejungle\crafteasylayout\assetbundles\EasyLayoutFieldInputAssetBundle;
use digitalejungle\crafteasylayout\assetbundles\EasyLayoutFieldSettingsAssetBundle;
use digitalejungle\crafteasylayout\controllers\SettingsController;
use digitalejungle\crafteasylayout\Plugin as EasyLayout;


class EasyLayoutGridField extends Matrix
    {
    public array $allowedEntryTypeIds = [];
    public int $gridSize = 12;
    public ?int $minWidth = null;
    public ?int $defaultWidth = null;
    public ?int $selectedMetaFieldId = null;

    public static function displayName(): string
    {
        return Craft::t('easy-layout', 'Easy Layout Grid');
    }
    public static function icon(): string
    {
        return '@digitalejungle/crafteasylayout/layout-field.svg';
    }
    public function init(): void
    {
        parent::init();
        $this->viewMode = 'cards';
        $this->showCardsInGrid = false;
        $this->allowedEntryTypeIds = array_values(array_filter(
            array_map('intval', (array)$this->allowedEntryTypeIds),
            static fn($v) => $v > 0
        ));
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['gridSize'], 'required'];
        $rules[] = [['gridSize'], 'integer', 'min' => 1];
        $rules[] = [['minWidth', 'defaultWidth'], 'integer', 'min' => 1];
        $rules[] = [
            ['minWidth', 'defaultWidth'],
            'compare',
            'compareAttribute' => 'gridSize',
            'operator' => '<=',
            'skipOnEmpty' => true,
            'message' => Craft::t('easy-layout', 'Cannot be larger than grid size.'),
            ];
        $rules[] = [['allowedEntryTypeIds'], 'each', 'rule' => ['integer']];
        $rules[] = [ 'allowedEntryTypeIds', function($attr) {
            [$options] = EasyLayout::$plugin->entryTypes
                ->filterByMeta($this->selectedMetaFieldId ? (int)$this->selectedMetaFieldId : null);
            $allowedIds = array_column($options, 'value');
            foreach ($this->$attr as $id) {
                if (!in_array($id, $allowedIds, true)) {
                    $this->addError($attr, Craft::t('easy-layout', 'Selected entry type is not compatible (missing Easy Layout Meta field).'));
                    break;
                }
            }
        }];
        $rules[] = [['entryTypes'], function(string $attr) {
            if (!$this->selectedMetaFieldId) {
                return;
            }
            $entriesService = Craft::$app->getEntries();
            $badLabels = [];
            foreach ((array)$this->entryTypes as $v) {
                $entryType = $v instanceof EntryType ? $v : $entriesService->getEntryType($v);
                if (!$entryType) {
                    $this->addError($attr, Craft::t('easy-layout', 'Invalid entry type selection.'));
                    return;
                }
                if (!$this->_entryTypeHasFieldId($entryType, (int)$this->selectedMetaFieldId)) {
                    $badLabels[] = $entryType->name;
                }
            }
            if ($badLabels) {
                $this->addError(
                    $attr,
                    Craft::t('easy-layout', '{types} do not include the selected Easy Layout Meta Field', [
                        'types' => implode(', ', $badLabels),
                    ])
                );
            }
        }];

        return $rules;
    }

    private function _entryTypeHasFieldId(EntryType $et, int $fieldId): bool
    {
        $layout = $et->getFieldLayout();
        if (!$layout) {
            return false;
        }

        foreach ($layout->getCustomFields() as $field) {
            if ((int)$field->id === $fieldId) {
                return true;
            }
        }
        return false;
    }

    public function getSettingsHtml(): ?string
    {
        $view = Craft::$app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);

        $view->registerAssetBundle(EasyLayoutFieldSettingsAssetBundle::class);

        $metaId = $view->formatInputId('selectedMetaFieldId');
        $wrapperId = $view->formatInputId('entryTypeSelectWrapper');
        $nsMetaId = $view->namespaceInputId($metaId);
        $nsWrapperId = $view->namespaceInputId($wrapperId);

        $metaOptions = [];
        foreach (Craft::$app->getFields()->getAllFields() as $field) {
            if ($field instanceof EasyLayoutMetaField) {
                $metaOptions[] = ['label' => $field->name, 'value' => (int)$field->id];
            }
        }

        $html  = \craft\helpers\Cp::selectFieldHtml([
            'label'        => Craft::t('easy-layout', 'Select Easy Layout Meta Field'),
            'instructions' => Craft::t('easy-layout', 'Choose one of your Easy Layout Meta fields.'),
            'id'           => $metaId,
            'name'         => 'selectedMetaFieldId',
            'options'      => $metaOptions,
            'value'        => $this->selectedMetaFieldId,
            'errors'       => $this->getErrors('selectedMetaFieldId'),
        ]);

        $entriesService = Craft::$app->getEntries();
        $available = EasyLayout::$plugin->entryTypes
            ->filterByMeta($this->selectedMetaFieldId ? (int)$this->selectedMetaFieldId : null);

        $selected = [];
        foreach ((array)($this->entryTypes ?? []) as $v) {
            $et = $v instanceof EntryType ? $v : $entriesService->getEntryType($v);
            if ($et && (!$this->selectedMetaFieldId || $this->_entryTypeHasFieldId($et, (int)$this->selectedMetaFieldId))) {
                $selected[] = $et;
            }
        }

        $chipsHtml = \craft\helpers\Cp::entryTypeSelectFieldHtml([
            'label'        => Craft::t('easy-layout', 'Entry Types'),
            'instructions' => Craft::t('easy-layout', 'Only types that include the selected Meta field will appear.'),
            'id'           => 'entryTypeSelect',
            'name'         => 'entryTypes[]',
            'values'       => $selected,
            'options'      => $available,
            'multiselect'  => true,
            'errors'       => $this->getErrors('entryTypes'),
        ]);

        $html .= \craft\helpers\Html::tag('div', $chipsHtml, [
            'id' => $wrapperId,
        ]);

        $nsJson = \craft\helpers\Json::encode($view->getNamespace() ?? '');

        $js = <<<JS
            (() => {
            console.log('meta field id: $nsMetaId');
            console.log('wrapper field id: $nsWrapperId');

            const meta = document.getElementById('$nsMetaId');
            const wrap = document.getElementById('$nsWrapperId');
            if (!meta || !wrap) return;

            async function refresh() {

                const selected = Array.from(
                    wrap.querySelectorAll('input[name$="[entryTypes][]"]')
                    ).map(el => el.value);

                console.log('selected', selected)
                const ns = $nsJson || null;
                
                console.log(ns);

                try {
                    const res = await Craft.sendActionRequest('POST', 'easy-layout/settings/refresh-entry-type-select', {
                        data: { metaId: meta.value || null, selected, namespace: ns }
                    });
                    wrap.innerHTML = res.data.html;

                    Craft.initUiElements(wrap);

                    window.dispatchEvent(new CustomEvent('easy-layout:entry-types-refreshed', { detail: { root: wrap } }));
                } catch (e) {
                    Craft.cp.displayError(Craft.t('app', 'Unable to refresh entry types.'));
                    console.error(e);
                }
            }

            meta.addEventListener('change', refresh);
            })();
        JS;

        $view->registerJs($js, \craft\web\View::POS_END);

        $html .= \craft\helpers\Cp::textFieldHtml([
            'label'        => Craft::t('easy-layout', 'Min Entries'),
            'instructions' => Craft::t('easy-layout', 'Minimum number of entries allowed.'),
            'name'         => 'minEntries',
            'type'         => 'number',
            'min'          => 0,
            'size'         => 3,
            'value'        => $this->minEntries ?? null,
            'errors'       => $this->getErrors('minEntries'),
        ]);

        $html .= \craft\helpers\Cp::textFieldHtml([
            'label'        => Craft::t('easy-layout', 'Max Entries'),
            'instructions' => Craft::t('easy-layout', 'Maximum number of entries allowed.'),
            'name'         => 'maxEntries',
            'type'         => 'number',
            'min'          => 0,
            'size'         => 3,
            'value'        => $this->maxEntries ?? null,
            'errors'       => $this->getErrors('maxEntries'),
        ]);

        $html .= \craft\helpers\Cp::lightswitchFieldHtml([
            'label'        => Craft::t('easy-layout', 'Enable versioning for entries in this field'),
            'instructions' => Craft::t('easy-layout', 'Expose revisions/notes for nested entries edited on their own screens.'),
            'name'         => 'enableVersioning',
            'on'           => (bool)($this->enableVersioning ?? false),
            'errors'       => $this->getErrors('enableVersioning'),
        ]);

        $html .= \craft\helpers\Cp::textFieldHtml([
            'label'        => Craft::t('easy-layout', '"New" Button Label'),
            'instructions' => Craft::t('easy-layout', 'Override the label for the create button (e.g. “New module”).'),
            'name'         => 'createButtonLabel',
            'type'         => 'text',
            'value'        => (string)($this->createButtonLabel ?? ''),
            'errors'       => $this->getErrors('createButtonLabel'),
            'placeholder'  => 'New entry',
        ]);

        $html .= Cp::textFieldHtml([
            'label'         => Craft::t('easy-layout', 'Grid size'),
            'instructions'  => Craft::t('easy-layout', 'Total number of columns (e.g. 12 for Bootstrap).'),
            'id'            => 'grid-size',
            'name'          => 'gridSize',
            'type'          => 'number',
            'min'           => 1,
            'value'         => $this->gridSize,
            'required'      => true,
            'size'          => 1,
        ]);

        $html .= Cp::textFieldHtml([
            'label'         => Craft::t('easy-layout', 'Minimal width'),
            'instructions'  => Craft::t('easy-layout', 'Minimum width (columns) for any block.'),
            'id'            => 'min-width',
            'name'          => 'minWidth',
            'type'          => 'number',
            'min'           => 1,
            'value'         => $this->minWidth,
            'size'          => 1,
            'errors'       => $this->getErrors('minWidth'),
        ]);

        $html .= Cp::textFieldHtml([
            'label'         => Craft::t('easy-layout', 'Default width'),
            'instructions'  => Craft::t('easy-layout', 'Width (columns) to use for new blocks by default.'),
            'id'            => 'default-width',
            'name'          => 'defaultWidth',
            'type'          => 'number',
            'min'           => 1,
            'value'         => $this->defaultWidth,
            'size'          => 1,
            'errors'       => $this->getErrors('defaultWidth'),
        ]);

        return $html;
    }

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string 
    {
        $view = \Craft::$app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);
        $view->registerAssetBundle(EasyLayoutFieldInputAssetBundle::class);

        if ($value instanceof ElementQueryInterface) {
            $entries = $value->all();
        } elseif (is_iterable($value)) {
            $entries = iterator_to_array($value);
        } else {
            $entries = [];
        }
        $hasEntries = !empty($entries);

        $cardsHtml = '';
        foreach ($entries as $entry) {
            $cardsHtml .= Cp::elementCardHtml($entry, [
                'context' => 'field',
                'autoReload' => true,
                'showActionMenu' => true,
                'sortable' => true,
                'attributes' => [
                    'data-id' => (string)$entry->id,
                    'data-site-id' => (string)$entry->siteId,
                    'data-type-id' => (string)$entry->typeId,
                ],
                // NOTE: no inputName — this is a nested-element field, not a relations field
            ]);
        }

        $gridHtml = $view->renderTemplate('easy-layout/_gridField', [
            'class'            => 'easy-layout-grid',
            'dataGridSize'   => (string)$this->gridSize,
            'dataMinWidth'   => $this->minWidth ? (string)$this->minWidth : '',
            'dataDefaultWidth'=> $this->defaultWidth ? (string)$this->defaultWidth : '',
            'newLabel'  => $this->createButtonLabel ? (string)$this->createButtonLabel : Craft::t('easy-layout', 'New Entry'),
            'metaDataFieldId' => $this->selectedMetaFieldId,
            'entries'         => $value,
            'hasEntries'      => $hasEntries,
            'fieldId' => (int)$this->id,
            'ownerId' => $element?->id,
            'primaryOwnerId'  => $element?->getCanonicalId(),
            'siteId' => $element?->siteId,
            'cardsHtml' => $cardsHtml,
        ]);

        $entriesService = Craft::$app->getEntries();
        $types = [];
        foreach ((array)$this->entryTypes as $t) {
            $types[] = $t instanceof EntryType ? $t : $entriesService->getEntryType((int)$t);
        }
        $types = array_values(array_filter($types));
        
        $chips = '';
        foreach ($types as $et) {
            $chips .= \craft\helpers\Cp::chipHtml($et, [
                'selectable' => false,
                'size' => 'small',
                'showThumb' => true,
                'labelHtml' => \craft\helpers\Html::tag('button', $et->name, [
                    'type' => 'button',
                    'class' => 'btn-as-chip',
                    'data-type-id' => (string)$et->id,
                ]),
            ]);
        }
        $chipsRow = \craft\helpers\Html::tag('div', $chips, [
            'class' => 'easy-layout-type-chips',
        ]);

        return $gridHtml . $chipsRow;
    }
}