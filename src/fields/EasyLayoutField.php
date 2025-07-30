<?php
namespace digitalejungle\crafteasylayout\fields;

use Craft;
use craft\fields\Matrix;
use craft\helpers\Cp;
use craft\base\ElementInterface;
use yii\base\InvalidConfigException;
use digitalejungle\crafteasylayout\assetbundles\EasyLayoutFieldAssetBundle;

class EasyLayoutField extends Matrix
{
    public static function displayName(): string
    {
        return Craft::t('easy-layout', 'Easy Layout');
    }
    public static function icon(): string
    {
        return '@digitalejungle/crafteasylayout/layout-field.svg';
    }


    /** @var int|null Number of columns in the visual grid */
    public ?int $gridSize = 12;
    /** @var bool May blocks wrap onto a new row when there’s no space left? */
    public bool $allowStacking = true;


    protected function defineRules(): array
    {
        return array_merge(parent::defineRules(), [
            [['gridSize'],      'required'],
            [['gridSize'],      'number', 'integerOnly' => true, 'min' => 1, 'max' => 100],
            [['allowStacking'], 'boolean'],
        ]);
    }

    public function getSettingsHtml(): ?string
    {
        $view = Craft::$app->getView();

        $parentHtml = parent::getSettingsHtml();

        $customHtml = $view->renderTemplate(
            'easy-layout/_fieldSettings',
            ['field' => $this],
            $view::TEMPLATE_MODE_CP
        );

        return $customHtml . $parentHtml;
    }

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        $view = Craft::$app->getView();
        
        try {
            Craft::$app->getView()->registerAssetBundle(EasyLayoutFieldAssetBundle::class);
        } catch (InvalidConfigException $e) {
            Craft::error('Easy-Layout asset bundle failed to load: '.$e->getMessage(), __METHOD__);
        }

        $parentHtml = parent::inputHtml($value, $element, $inline);

        $customHtml = $view->renderTemplate(
            'easy-layout/_fieldInput',
            ['field' => $this],
            $view::TEMPLATE_MODE_CP
        );

        return $customHtml . $parentHtml;
    }
}
