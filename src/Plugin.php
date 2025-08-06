<?php
namespace digitalejungle\crafteasylayout;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Fields;
use yii\base\Event;

use digitalejungle\crafteasylayout\fields\EasyLayoutField;

class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';
    public bool   $hasCpSettings = false;


    public function init(): void
    {
        parent::init();

        // 1. Register field type
        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            function(RegisterComponentTypesEvent $event) {
                $event->types[] = EasyLayoutField::class;
            }
        );
    
    }
}
