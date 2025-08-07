<?php
namespace digitalejungle\crafteasylayout\fields;

use Craft;
use craft\base\Field;
use craft\base\ElementInterface;
use craft\helpers\Cp;
use yii\db\Schema;

class EasyLayoutField extends Field
{
    // global Settings
    public static function displayName(): string
    {
        return Craft::t('easy-layout', 'Easy Layout');
    }
    public static function icon(): string
    {
        return '@digitalejungle/crafteasylayout/layout-field.svg';
    }
    public static function valueType(): string
    {
        return 'array';
    }
    public function getContentColumnType(): string
    {
        return Schema::TYPE_TEXT;
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element = null): ?array
    {
        if (is_string($value) && $value !== '') {
            return json_decode($value, true, flags: JSON_THROW_ON_ERROR);
        }
        return $value ?: [];
    }

    public function serializeValue(mixed $value, ?ElementInterface $element = null): mixed
    {
        return $value ? json_encode($value, JSON_THROW_ON_ERROR) : null;
    }

    // Settings Setup
    public array|string|null $allowedEntryTypes = [];
    public bool $allowGrouping = false;
    public ?int $maxEntries = null;
    public ?int $minEntries = null;
    public int $gridSize = 12;
    public ?int $defaultWidth = null;

    public function init(): void
    {
        parent::init();
        $this->allowedEntryTypes = array_values(
            array_filter((array)$this->allowedEntryTypes, static fn($v) => $v !== '')
        );
        $this->allowedEntryTypes = array_map('intval', $this->allowedEntryTypes);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['gridSize'], 'required'];
        $rules[] = [['gridSize'], 'integer', 'min' => 1];
        $rules[] = [['minEntries', 'maxEntries', 'defaultWidth'], 'integer', 'min' => 0];
        $rules[] = [['allowGrouping'], 'boolean'];
        $rules[] = [['allowedEntryTypes'], 'each', 'rule' => ['integer']];

        $rules[] = [
            ['defaultWidth'],
            'compare',
            'compareAttribute' => 'gridSize',
            'operator'        => '<=',
            'message'         => Craft::t('easy-layout', 'Default Width can’t be larger than Grid Size.'),
            'skipOnEmpty'     => true,
        ];

        return $rules;
    }

    // Rendering settings
    public function getSettingsHtml(): ?string
    {
        $selectedTypes = array_filter(array_map(
            fn(int $id) => Craft::$app->entries->getEntryTypeById($id),
            $this->allowedEntryTypes
        ));

        $html = '';
        $html .= Cp::entryTypeSelectFieldHtml([
            'label'        => Craft::t('easy-layout', 'Allowed Entry Types'),
            'instructions' => Craft::t('easy-layout', 'Editors can only pick entries of these types.'),
            'id'           => 'allowed-entry-types',
            'name'         => 'allowedEntryTypes[]',
            'values'       => array_filter(array_map(
                fn(int $id) => Craft::$app->entries->getEntryTypeById($id),
                $this->allowedEntryTypes
            )),
            'multiselect'  => true,
            'elementType'  => \craft\elements\Entry::class,
        ]);

        $html .= Cp::lightswitchFieldHtml([
            'label' => Craft::t('easy-layout', 'Allow Grouping'),
            'id'    => 'allow-grouping',
            'name'  => 'allowGrouping',
            'on'    => $this->allowGrouping,
        ]);

        foreach (['minEntries' => 'Min Entries', 'maxEntries' => 'Max Entries'] as $handle => $label) {
            $html .= Cp::textFieldHtml([
                'label' => Craft::t('easy-layout', $label),
                'id'    => $handle,
                'name'  => $handle,
                'value' => $this->$handle,
                'min'   => 0,
                'type'  => 'number',
                'size'  => 1
            ]);
        }

        $html .= Cp::textFieldHtml([
            'label'       => Craft::t('easy-layout', 'Grid Size'),
            'instructions'=> Craft::t('easy-layout', 'Typical bootstrap grids use 12 columns.'),
            'id'          => 'grid-size',
            'name'        => 'gridSize',
            'value'       => $this->gridSize,
            'min'         => 1,
            'required'    => true,
            'type'        => 'number',
            'size'        => 1
        ]);

        $html .= Cp::textFieldHtml([
            'label'       => Craft::t('easy-layout', 'Default Width'),
            'instructions'=> Craft::t('easy-layout', 'Used when a new item is dropped into the grid.'),
            'id'          => 'default-width',
            'name'        => 'defaultWidth',
            'type'        => 'number',
            'value'       => $this->defaultWidth,
            'min'         => 0,
            'max'         => $this->gridSize ?: null,
            'size'        => 1
        ]);

        return $html;
    }

    public function setAllowedEntryTypes(mixed $value): void
    {
        $this->allowedEntryTypes = array_values(array_unique(array_map('intval', (array)$value)));
    }


    // Rendering Input UI
    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        return 'Hello';
    }
}
