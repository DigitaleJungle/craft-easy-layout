<?php

namespace digitalejungle\crafteasylayout;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\elements\Entry;
use craft\events\DefineMenuItemsEvent;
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

        // 5. Add "Duplicate" and "Delete" items to the card's own action menu
        // for entries in this field. Craft's menu hides every destructive
        // item by default (see Cp::componentActionMenu()), since most
        // contexts offer delete elsewhere already — this field doesn't, so
        // "Delete" opts back in.
        //
        // Scoped to EasyLayoutGridField::isRenderingCards(): this same event
        // also fires while Craft builds an entry's own full edit-screen menu,
        // which already shows a working native "Delete" (that screen doesn't
        // filter destructive items the way the card menu does) — without this
        // check, every block's editor would show that one twice.
        Event::on(
            Entry::class,
            Entry::EVENT_DEFINE_ACTION_MENU_ITEMS,
            static function(DefineMenuItemsEvent $event) {
                /** @var Entry $entry */
                $entry = $event->sender;
                $field = $entry->getField();
                if (!EasyLayoutGridField::isRenderingCards() || !$field instanceof EasyLayoutGridField) {
                    return;
                }

                $elementsService = Craft::$app->getElements();

                if ($elementsService->canDuplicate($entry)) {
                    $event->items[] = [
                        'icon' => 'duplicate',
                        'label' => Craft::t('easy-layout', 'Duplicate'),
                        'attributes' => [
                            'class' => ['easy-layout-duplicate-action'],
                            'data' => [
                                'entry-id' => (string)$entry->id,
                                'target-field-id' => (string)$field->id,
                                'target-owner-id' => (string)$entry->getOwnerId(),
                                'target-site-id' => (string)$entry->siteId,
                            ],
                        ],
                    ];
                }

                if ($elementsService->canDelete($entry)) {
                    $event->items[] = [
                        'icon' => 'trash',
                        'label' => Craft::t('easy-layout', 'Delete'),
                        'showInChips' => true,
                        'destructive' => true,
                        'attributes' => [
                            'class' => ['easy-layout-delete-action'],
                            'data' => ['entry-id' => (string)$entry->id],
                        ],
                    ];
                }
            }
        );
    }
}
