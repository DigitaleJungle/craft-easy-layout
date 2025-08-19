<?php
namespace digitalejungle\crafteasylayout\assetbundles;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

class EasyLayoutFieldSettingsAssetBundle extends AssetBundle
{
    public function init(): void
    {
        $this->sourcePath = '@digitalejungle/crafteasylayout/resources';
        $this->depends = [CpAsset::class];

        // Keep your stylesheet
        $this->css = [
            'EasyLayoutSettings.css',
        ];

        // NEW: small CP helper JS for (re)initializing CP widgets, if/when needed
        $this->js = [
            'EasyLayoutSettings.js',
        ];

        parent::init();
    }
}