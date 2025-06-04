<?php
namespace digitalejungle\crafteasylayout\assetbundles;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;

class EasyLayoutFieldAssetBundle extends AssetBundle
{
    public function init()
    {
        $this->sourcePath = __DIR__ . '/../templates';
        $this->depends = [CpAsset::class];

        $this->css = [
            'https://cdn.jsdelivr.net/npm/gridstack@12.0.0/dist/gridstack.min.css',
            'assets/EasyLayoutField.css',
        ];
        $this->js  = [
            'https://cdn.jsdelivr.net/npm/gridstack@12.0.0/dist/gridstack-all.js',
            // 'assets/EasyLayoutField.js',
        ];

        parent::init();
    }
}
