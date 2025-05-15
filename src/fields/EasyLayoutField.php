<?php
namespace digitalejungle\crafteasylayout\fields;

use Craft;
use craft\base\Field;
use craft\helpers\Cp;
use craft\base\ElementInterface;
use digitalejungle\crafteasylayout\assetbundles\EasyLayoutAsset;
use yii\web\AssetBundle;
use craft\helpers\Html;

class EasyLayoutField extends Field
{
    //–– Settings ––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––

    /** @var array Allowed Entry Type IDs */
    public array $entryTypes = [];

    /** @var int|null Minimum number of blocks */
    public ?int $minEntries = null;

    /** @var int|null Maximum number of blocks */
    public ?int $maxEntries = null;

    /** @var int|null Enable per-block versioning */
    public ?int $maxStack = null;

    /** @var int Total grid columns */
    public int $columns = 6;

    /** @var int|null New block label */
    public ?string $newLabel = null;

    /** @var bool Enable per-block versioning */
    public bool $enableVersioning = false;

    //–– Field interface ––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––––

    public function getEntryTypes(): array
    {
        $entriesService = Craft::$app->getEntries();
        return array_values(array_filter(array_map(
            fn(int|string $id) => $entriesService->getEntryTypeById((int)$id),
            $this->entryTypes
        )));
    }

    /**
     * Show “Easy Layout” in the Field Type dropdown
     */
    public static function displayName(): string
    {
        return Craft::t('easy-layout', 'Easy Layout');
    }
    public static function icon(): string
    {
        return '@digitalejungle/crafteasylayout/layout-field.svg';
    }

    /**
     * Render the field’s settings via Cp helpers
     */
    public function getSettingsHtml(): ?string
    {
        return Craft::$app->getView()->renderTemplate(
            'easy-layout/_fieldSettings',
            ['field' => $this]
        );
    }

    public function getInputHtml(mixed $value, ?ElementInterface $element): string    
    {
        $view = Craft::$app->getView();
        $view->registerAssetBundle(EasyLayoutAsset::class);
        $entryTypeModels = $this->getEntryTypes();

        $config = [
            'fieldId'   => $this->id,
            'ownerId'   => $element->id ?? null,   
            'columns'   => $this->columns,
            'inputName' => $view->namespaceInputName($this->handle),
            'blocks'    => $value ?: [],
            'siteId'    => $element->siteId ?? Craft::$app->getSites()->getPrimarySite()->id,
            'entryTypes'=> array_map(fn($t) => [
                'id'    => $t->id,
                'name'  => Craft::t('site', $t->name),
                'icon'  => $t->icon,
                'color' => $t->color,
            ], $entryTypeModels),
            'btnLabel'    => $this->newLabel ?: Craft::t('app', 'New entry'),
        ];

        return $view->renderTemplate('easy-layout/_fieldInput', [
            'mountId'   => $view->namespaceInputId('el-' . mt_rand()),
            'config'    => $config,
        ]);
    }

}
