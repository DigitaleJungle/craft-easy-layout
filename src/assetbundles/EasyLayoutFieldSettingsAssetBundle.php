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

        $this->css = [
            'EasyLayoutSettings.css',
        ];

        parent::init();
    }
}