<?php

namespace digitalejungle\crafteasylayout\assetbundles;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

class EasyLayoutFieldInputAssetBundle extends AssetBundle
{
    public function init()
    {
        $this->sourcePath = '@digitalejungle/crafteasylayout/resources';
        $this->depends = [CpAsset::class];

        $this->css = [
            'vendor/gridstack/gridstack.min.css',
            'EasyLayoutField.css',
        ];
        $this->js = [
            'vendor/gridstack/gridstack-all.js',
            'EasyLayoutField.js',
        ];

        parent::init();
    }
}
