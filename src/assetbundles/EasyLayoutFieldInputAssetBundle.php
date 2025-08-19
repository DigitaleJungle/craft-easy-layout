<?php
namespace digitalejungle\crafteasylayout\assetbundles;

use craft\web\AssetBundle;
use craft\web\assets\cp\CpAsset;
use craft\web\assets\matrix\MatrixAsset;

class EasyLayoutFieldInputAssetBundle extends AssetBundle
{
    public function init()
    {
        $this->sourcePath = '@digitalejungle/crafteasylayout/resources';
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
