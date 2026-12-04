<?php

namespace digitalejungle\crafteasylayout;

use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\events\RegisterTemplateRootsEvent;
use craft\services\Fields;
use craft\web\twig\variables\CraftVariable;
use craft\web\View;
use digitalejungle\crafteasylayout\fields\EasyLayoutGridField;

use digitalejungle\crafteasylayout\services\WidthService;
use digitalejungle\crafteasylayout\variables\LayoutVariable;
use yii\base\Event;

/**
 * @property-read WidthService $widths
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.1';
    public bool   $hasCpSettings = false;
    public static Plugin $plugin;

    public function init(): void
    {
        parent::init();
        self::$plugin = $this;

        // 1. Register grid field type
        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            static function(RegisterComponentTypesEvent $event) {
                $event->types[] = EasyLayoutGridField::class;
            }
        );

        // 2. Register Templates location
        $templatesPath = $this->getBasePath() . DIRECTORY_SEPARATOR . 'templates';
        Event::on(
            View::class,
            View::EVENT_REGISTER_CP_TEMPLATE_ROOTS,
            static function(RegisterTemplateRootsEvent $e) use ($templatesPath) {
                $e->roots['easy-layout'] = $templatesPath;
            }
        );

        // 3. Register the width storage service (no field needed on nested entry types)
        $this->setComponents([
            'widths' => WidthService::class,
        ]);

        // 4. Register "easyLayout" as a global variable in Twig
        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function(Event $event) {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('easyLayout', LayoutVariable::class);
            }
        );
    }
}
