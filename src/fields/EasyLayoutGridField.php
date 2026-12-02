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
use craft\elements\Entry;
use digitalejungle\crafteasylayout\assetbundles\EasyLayoutFieldInputAssetBundle;
use digitalejungle\crafteasylayout\assetbundles\EasyLayoutFieldSettingsAssetBundle;
use digitalejungle\crafteasylayout\Plugin as EasyLayout;


class EasyLayoutGridField extends Matrix
    {
    public int $gridSize = 12;
    public ?int $minWidth = null;
    public ?int $defaultWidth = null;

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

        return $rules;
    }

    private function _entryWidth(Entry $entry): int
    {
        $default = $this->defaultWidth ?: $this->gridSize;

        $width = EasyLayout::$plugin->widths->getWidth($entry->id);

        if (!$width || $width < 1 || $width > $this->gridSize) {
            return $default;
        }

        return $width;
    }

    private function _entryX(Entry $entry): ?int
    {
        $x = EasyLayout::$plugin->widths->getX($entry->id);

        if ($x === null || $x < 0 || $x >= $this->gridSize) {
            return null;
        }

        return $x;
    }

    private function _entryY(Entry $entry): ?int
    {
        $y = EasyLayout::$plugin->widths->getY($entry->id);

        return ($y !== null && $y >= 0) ? $y : null;
    }

    public function getSettingsHtml(): ?string
    {
        $view = Craft::$app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);

        $view->registerAssetBundle(EasyLayoutFieldSettingsAssetBundle::class);

        $entriesService = Craft::$app->getEntries();
        $available = $entriesService->getAllEntryTypes();

        $selected = [];
        foreach ((array)($this->entryTypes ?? []) as $v) {
            $et = $v instanceof EntryType ? $v : $entriesService->getEntryType($v);
            if ($et) {
                $selected[] = $et;
            }
        }

        $html = \craft\helpers\Cp::entryTypeSelectFieldHtml([
            'label'        => Craft::t('easy-layout', 'Entry Types'),
            'instructions' => Craft::t('easy-layout', 'Which entry types can be placed in this grid.'),
            'id'           => 'entryTypeSelect',
            'name'         => 'entryTypes[]',
            'values'       => $selected,
            'options'      => $available,
            'multiselect'  => true,
            'errors'       => $this->getErrors('entryTypes'),
        ]);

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

        // Craft's nested-elements/reorder action (used below by the JS) requires
        // this exact authorization, normally granted by NestedElementManager —
        // which we bypass since this field renders its own GridStack markup.
        $attribute = sprintf('field:%s', $this->handle);
        if ($element !== null) {
            $authorizedOwnerId = $element->id;
            if ($element->isProvisionalDraft && $element->creatorId === Craft::$app->getUser()->getIdentity()?->id) {
                $authorizedOwnerId = $element->getCanonicalId();
            }
            Craft::$app->getSession()->authorize(sprintf('reorderNestedElements::%s::%s', $authorizedOwnerId, $attribute));
        }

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
            $card = Cp::elementCardHtml($entry, [
                'context' => 'field',
                'autoReload' => true,
                'showActionMenu' => true,
                // Craft's own sortable wires up its native Garnish.DragSort,
                // which fights GridStack for the same drag gesture. The whole
                // card is the GridStack drag handle instead (see the JS).
                'sortable' => false,
                'attributes' => [
                    'data-id' => (string)$entry->id,
                    'data-site-id' => (string)$entry->siteId,
                    'data-type-id' => (string)$entry->typeId,
                ],
                // NOTE: no inputName — this is a nested-element field, not a relations field
            ]);

            $x = $this->_entryX($entry);
            // GridStack treats a missing gs-y as "auto-position me," which
            // then ignores gs-x too — default y to row 0 so a saved x (from
            // before y was tracked) still sticks.
            $y = $x !== null ? ($this->_entryY($entry) ?? 0) : null;

            $cardsHtml .= Html::tag('div', Html::tag('div', $card, [
                'class' => 'grid-stack-item-content',
            ]), [
                'class' => 'grid-stack-item',
                'gs-w' => (string)$this->_entryWidth($entry),
                'gs-x' => $x !== null ? (string)$x : null,
                'gs-y' => $y !== null ? (string)$y : null,
                'gs-min-w' => $this->minWidth ? (string)$this->minWidth : null,
                'data-entry-id' => (string)$entry->id,
            ]);
        }

        $gridHtml = $view->renderTemplate('easy-layout/_gridField', [
            'class'            => 'easy-layout-grid',
            'dataGridSize'   => (string)$this->gridSize,
            'dataMinWidth'   => $this->minWidth ? (string)$this->minWidth : '',
            'dataDefaultWidth'=> $this->defaultWidth ? (string)$this->defaultWidth : '',
            'newLabel'  => $this->createButtonLabel ? (string)$this->createButtonLabel : Craft::t('easy-layout', 'New Entry'),
            'entries'         => $value,
            'hasEntries'      => $hasEntries,
            'fieldId' => (int)$this->id,
            'fieldHandle' => $attribute,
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