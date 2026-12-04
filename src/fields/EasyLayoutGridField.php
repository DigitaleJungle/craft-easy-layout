<?php

namespace digitalejungle\crafteasylayout\fields;

use Craft;
use craft\base\ElementInterface;
use craft\behaviors\DraftBehavior;
use craft\elements\db\ElementQueryInterface;
use craft\elements\Entry;
use craft\fields\Matrix;
use craft\helpers\Cp;
use craft\helpers\Html;
use craft\web\View;
use digitalejungle\crafteasylayout\assetbundles\EasyLayoutFieldInputAssetBundle;
use digitalejungle\crafteasylayout\Plugin as EasyLayout;

class EasyLayoutGridField extends Matrix
{
    public int $gridSize = 12;
    public ?int $minWidth = null;
    public ?int $defaultWidth = null;

    /**
     * Whether this field is currently rendering its own entries as cards
     * (i.e. inside the foreach in inputHtml() below). Entry::getActionMenuItems()
     * also fires while Craft builds an entry's own full edit-screen menu —
     * which, unlike the card menu, doesn't hide destructive items — so
     * plugin event listeners need this to tell the two apart. See Plugin::init().
     */
    private static bool $renderingCards = false;

    public static function isRenderingCards(): bool
    {
        return self::$renderingCards;
    }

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
        $rules[] = [
            ['defaultWidth'],
            function(string $attribute): void {
                if ($this->minWidth !== null && $this->defaultWidth !== null && $this->defaultWidth < $this->minWidth) {
                    $this->addError($attribute, Craft::t('easy-layout', 'Cannot be smaller than minimal width.'));
                }
            },
        ];

        return $rules;
    }

    /** @param array{width: int, x: int|null, y: int|null}|null $layout */
    private function _entryWidth(?array $layout): int
    {
        $default = $this->defaultWidth ?: $this->gridSize;
        $width = $layout['width'] ?? null;

        if (!$width || $width < 1 || $width > $this->gridSize) {
            return $default;
        }

        return $width;
    }

    /** @param array{width: int, x: int|null, y: int|null}|null $layout */
    private function _entryX(?array $layout): ?int
    {
        $x = $layout['x'] ?? null;

        if ($x === null || $x < 0 || $x >= $this->gridSize) {
            return null;
        }

        return $x;
    }

    /** @param array{width: int, x: int|null, y: int|null}|null $layout */
    private function _entryY(?array $layout): ?int
    {
        $y = $layout['y'] ?? null;

        return ($y !== null && $y >= 0) ? $y : null;
    }

    public function getSettingsHtml(): ?string
    {
        $view = Craft::$app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);

        $entriesService = Craft::$app->getEntries();
        $available = $entriesService->getAllEntryTypes();

        $selected = $this->getEntryTypes();

        $html = \craft\helpers\Cp::entryTypeSelectFieldHtml([
            'label' => Craft::t('easy-layout', 'Entry Types'),
            'instructions' => Craft::t('easy-layout', 'Which entry types can be placed in this grid.'),
            'id' => 'entryTypeSelect',
            'name' => 'entryTypes[]',
            'values' => $selected,
            'options' => $available,
            'multiselect' => true,
            'errors' => $this->getErrors('entryTypes'),
        ]);

        $html .= \craft\helpers\Cp::textFieldHtml([
            'label' => Craft::t('easy-layout', 'Min Entries'),
            'instructions' => Craft::t('easy-layout', 'Minimum number of entries allowed.'),
            'name' => 'minEntries',
            'type' => 'number',
            'min' => 0,
            'size' => 3,
            'value' => $this->minEntries ?? null,
            'errors' => $this->getErrors('minEntries'),
        ]);

        $html .= \craft\helpers\Cp::textFieldHtml([
            'label' => Craft::t('easy-layout', 'Max Entries'),
            'instructions' => Craft::t('easy-layout', 'Maximum number of entries allowed.'),
            'name' => 'maxEntries',
            'type' => 'number',
            'min' => 0,
            'size' => 3,
            'value' => $this->maxEntries ?? null,
            'errors' => $this->getErrors('maxEntries'),
        ]);

        $html .= \craft\helpers\Cp::lightswitchFieldHtml([
            'label' => Craft::t('easy-layout', 'Enable versioning for entries in this field'),
            'instructions' => Craft::t('easy-layout', 'Expose revisions/notes for nested entries edited on their own screens.'),
            'name' => 'enableVersioning',
            'on' => $this->enableVersioning,
            'errors' => $this->getErrors('enableVersioning'),
        ]);

        $html .= Cp::textFieldHtml([
            'label' => Craft::t('easy-layout', 'Grid size'),
            'instructions' => Craft::t('easy-layout', 'Total number of columns (e.g. 12 for Bootstrap).'),
            'id' => 'grid-size',
            'name' => 'gridSize',
            'type' => 'number',
            'min' => 1,
            'value' => $this->gridSize,
            'required' => true,
            'size' => 1,
        ]);

        $html .= Cp::textFieldHtml([
            'label' => Craft::t('easy-layout', 'Minimal width'),
            'instructions' => Craft::t('easy-layout', 'Minimum width (columns) for any block.'),
            'id' => 'min-width',
            'name' => 'minWidth',
            'type' => 'number',
            'min' => 1,
            'value' => $this->minWidth,
            'size' => 1,
            'errors' => $this->getErrors('minWidth'),
        ]);

        $html .= Cp::textFieldHtml([
            'label' => Craft::t('easy-layout', 'Default width'),
            'instructions' => Craft::t('easy-layout', 'Width (columns) to use for new blocks by default.'),
            'id' => 'default-width',
            'name' => 'defaultWidth',
            'type' => 'number',
            'min' => 1,
            'value' => $this->defaultWidth,
            'size' => 1,
            'errors' => $this->getErrors('defaultWidth'),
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
            if ($element->isProvisionalDraft) {
                /** @var ElementInterface&DraftBehavior $element */
                if ($element->creatorId === Craft::$app->getUser()->getIdentity()?->id) {
                    $authorizedOwnerId = $element->getCanonicalId();
                }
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

        $layouts = EasyLayout::$plugin->widths->getLayoutsByEntryIds(array_map(
            static fn(Entry $entry) => $entry->id,
            $entries,
        ));

        $cardsHtml = '';
        self::$renderingCards = true;
        try {
            foreach ($entries as $entry) {
                $layout = $layouts[$entry->id] ?? null;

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

                $x = $this->_entryX($layout);
                // GridStack treats a missing gs-y as "auto-position me," which
                // then ignores gs-x too — default y to row 0 so a saved x (from
                // before y was tracked) still sticks.
                $y = $x !== null ? ($this->_entryY($layout) ?? 0) : null;

                $cardsHtml .= Html::tag('div', Html::tag('div', $card, [
                    'class' => 'grid-stack-item-content',
                ]), [
                    'class' => 'grid-stack-item',
                    'gs-w' => (string)$this->_entryWidth($layout),
                    'gs-x' => $x !== null ? (string)$x : null,
                    'gs-y' => $y !== null ? (string)$y : null,
                    'gs-min-w' => $this->minWidth ? (string)$this->minWidth : null,
                    'data-entry-id' => (string)$entry->id,
                ]);
            }
        } finally {
            self::$renderingCards = false;
        }

        $gridHtml = $view->renderTemplate('easy-layout/_gridField', [
            'class' => 'easy-layout-grid',
            'dataGridSize' => (string)$this->gridSize,
            'dataMinWidth' => $this->minWidth ? (string)$this->minWidth : '',
            'dataDefaultWidth' => $this->defaultWidth ? (string)$this->defaultWidth : '',
            'entries' => $value,
            'hasEntries' => $hasEntries,
            'fieldId' => (int)$this->id,
            'fieldHandle' => $attribute,
            'ownerId' => $element?->id,
            'primaryOwnerId' => $element?->getCanonicalId(),
            'siteId' => $element?->siteId,
            'cardsHtml' => $cardsHtml,
        ]);

        $types = $this->getEntryTypes();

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
