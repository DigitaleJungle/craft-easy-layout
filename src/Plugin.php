<?php
namespace digitalejungle\crafteasylayout;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterTemplateRootsEvent;
use craft\services\Fields;
use yii\base\Event;
use craft\web\View;

use digitalejungle\crafteasylayout\fields\EasyLayoutMetaField;
use digitalejungle\crafteasylayout\fields\EasyLayoutGridField;
use digitalejungle\crafteasylayout\services\EntryTypesService;

class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';
    public bool   $hasCpSettings = false;
    public static Plugin $plugin;

    public function init(): void
    {
        parent::init();
        self::$plugin = $this;

        // 1. Register metadata field type
        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            function(RegisterComponentTypesEvent $event) {
                $event->types[] = EasyLayoutMetaField::class;
            }
        );
        // 2. Register grid field type
        Event::on(
            \craft\services\Fields::class,
            \craft\services\Fields::EVENT_REGISTER_FIELD_TYPES,
            static function(\craft\events\RegisterComponentTypesEvent $event) {
                $event->types[] = \digitalejungle\crafteasylayout\fields\EasyLayoutGridField::class;
            }
        );

        // 3. Register Templates location
        $templatesPath = $this->getBasePath() . DIRECTORY_SEPARATOR . 'templates';
            Event::on(
            View::class,
            View::EVENT_REGISTER_CP_TEMPLATE_ROOTS,
            static function(RegisterTemplateRootsEvent $e) use ($templatesPath) {
                $e->roots['easy-layout'] = $templatesPath;
            }
        );

        // 4. Register the EntryType Service Checks wheter entrytypes contains specified Metadatafield
        $this->setComponents([
            'entryTypes' => EntryTypesService::class,
        ]);

    }
}
