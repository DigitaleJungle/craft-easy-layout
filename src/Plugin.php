<?php
namespace digitalejungle\crafteasylayout;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\services\Fields;
use craft\events\RegisterComponentTypesEvent;
use yii\base\Event;
use digitalejungle\crafteasylayout\fields\EasyLayoutField;
use digitalejungle\crafteasylayout\services\LayoutService;

class Plugin extends BasePlugin
{
    // Schema version for your migration(s)
    public string $schemaVersion = '1.0.0';

    // We don’t have a CP settings page (all settings are per‐field)
    public bool $hasCpSettings = false;

    /**
     * Components to auto‐register (so you can call getLayoutService())
     */
    public static function config(): array
    {
        return [
            'components' => [
                'layoutService' => [
                    'class' => LayoutService::class,
                ],
            ],
        ];
    }

    public function init(): void
    {
        parent::init();

        // Register our custom field type
        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            function(RegisterComponentTypesEvent $event) {
                $event->types[] = EasyLayoutField::class;
            }
        );
    }

    /**
     * Helper to get the service, e.g. Plugin::getInstance()->getLayoutService()
     */
    public function getLayoutService(): LayoutService
    {
        return $this->get('layoutService');
    }
}
