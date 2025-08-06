<?php
namespace digitalejungle\crafteasylayout\fields;

use Craft;
use craft\db\Query;
use craft\fields\Matrix;
use craft\helpers\Json;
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

    public ?int $gridSize = 12;
    public ?int $defWidth = 12;
    public bool $allowStacking = true;

    public function settingsAttributes() : array
    {
        return array_diff(
            parent::settingsAttributes(),
            ['viewMode','showCardsInGrid']
        );
    }


    protected function defineRules(): array
    {
        return array_merge(parent::defineRules(), [
            [['gridSize'],      'required'],
            [['gridSize'],      'number', 'integerOnly' => true, 'min' => 1, 'max' => 100],
            [['defWidth'],      'required'],
            [['defWidth'],      'number', 'integerOnly' => true, 'min' => 1, 'max' => 100],
            [['allowStacking'], 'boolean'],
        ]);
    }

    public function getSettingsHtml(): ?string
    {
        $view = Craft::$app->getView();
        $view->registerAssetBundle(EasyLayoutFieldAssetBundle::class);

        $customHtml = $view->renderTemplate(
            'easy-layout/_settings',
            ['field' => $this],
            $view::TEMPLATE_MODE_CP
        );

        return $customHtml ;
    }

    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        $view = Craft::$app->getView();

        $customHtml = $view->renderTemplate(
            'easy-layout/_input',
            ['field' => $this],
            $view::TEMPLATE_MODE_CP
        );

        return $customHtml;
    }
}
