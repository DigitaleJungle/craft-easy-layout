<?php
namespace digitalejungle\crafteasylayout;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\base\Element;
use craft\elements\Entry;
use craft\events\DefineBehaviorsEvent;
use craft\events\DefineHtmlEvent;
use craft\events\ModelEvent;
use craft\events\RegisterComponentTypesEvent;
use craft\services\Fields;
use craft\web\View;
use yii\base\Event;

use digitalejungle\crafteasylayout\Plugin as EasyLayoutPlugin;
use digitalejungle\crafteasylayout\fields\EasyLayoutField;
use digitalejungle\crafteasylayout\services\LayoutService;
use digitalejungle\crafteasylayout\behaviors\EasyLayoutBehavior;


class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public bool $hasCpSettings = false;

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

    public function getLayoutService(): LayoutService
    {
        return $this->get('layoutService');
    }

    public function init(): void
    {
        parent::init();

        // Custom field
        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            function(RegisterComponentTypesEvent $event) {
                $event->types[] = EasyLayoutField::class;
            }
        );

        // Behavior
        Event::on(
            Entry::class,
            Element::EVENT_DEFINE_BEHAVIORS,
            static function(DefineBehaviorsEvent $e) {
                $entry = $e->sender;
                if (!$entry->fieldId || !$entry->ownerId) {
                    return;
                }
                $field = Craft::$app->fields->getFieldById($entry->fieldId);
                if ($field instanceof EasyLayoutField) {
                    $e->behaviors[] = EasyLayoutBehavior::class;
                }
            }
        );

        // Sidebar
        Event::on(
            Entry::class,
            Element::EVENT_DEFINE_SIDEBAR_HTML,
            static function(DefineHtmlEvent $e) {
                /** @var Entry $entry */
                $entry = $e->sender;

                // Only nested entries (Matrix blocks) have both ownerId & fieldId
                if (!$entry->fieldId || !$entry->ownerId) {
                    return;
                }

                // Only blocks whose field *is* an Easy-Layout Matrix
                $field = Craft::$app->fields->getFieldById($entry->fieldId);
                if (!$field instanceof EasyLayoutField) {
                    return;
                }

                $layout = Plugin::getInstance()
                    ->getLayoutService()
                    ->getBlockData($entry->id);

                $view = Craft::$app->getView();

                $e->html .= $view->namespaceInputs(
                    fn() => $view->renderTemplate(
                        'easy-layout/_entrySidebar',
                        [
                            'element'      => $entry,
                            'fieldHandle'  => $field->handle,
                            'gridSize'     => $field->gridSize,
                            'layout'       => $layout,
                        ],
                        View::TEMPLATE_MODE_CP
                    ),
                    $entry->getFieldParamNamespace()
                );
            }
        );

        Event::on(
            Entry::class,
            Element::EVENT_BEFORE_SAVE,
            static function(ModelEvent $event) {

                $block = $event->sender;
                if (!$block->fieldId || !$block->ownerId) {
                    return;
                }
                $field = Craft::$app->fields->getFieldById($block->fieldId);
                if (!$field instanceof EasyLayoutField) {
                    return;
                }

                $block->tempLayoutData = Craft::$app->request->getBodyParam(
                    $block->getFieldParamNamespace()
                ) ?? [];

            }
        );

        Event::on(
            Entry::class,
            Entry::EVENT_AFTER_SAVE,
            static function(ModelEvent $event) {

                $block = $event->sender;
                if (!$block->fieldId || !$block->ownerId) {
                    return;
                }
                $field = Craft::$app->fields->getFieldById($block->fieldId);
                if (!$field instanceof EasyLayoutField) {
                    return;
                }

                $payload = $block->tempLayoutData ?? [];
                
                if ($block->id != $block->getCanonicalId()) {
                    // new block is draft or completely new
                    $currentData = Plugin::getInstance()
                        ->getLayoutService()
                        ->getBlockData($block->getCanonicalId());
                } else {
                    // new block is existing canonical block
                    $currentData = Plugin::getInstance()
                        ->getLayoutService()
                        ->getBlockData($block->id);
                }

                $start  = (int)($payload['start']  ?? ($currentData['start'] ?? 1) );
                $end    = (int)($payload['end'] ?? ($currentData['end'] ?? 1) );
                $width  = (int)($payload['width']  ?? ($currentData['width'] ?? 1) );
                $offset = (int)($payload['offset'] ?? ($currentData['offset'] ?? $start - 1));

                Plugin::getInstance()->getLayoutService()->saveBlockData(
                    $block->id,
                    $block->canonicalId,
                    $block->ownerId,
                    [
                        'start'  => $start,
                        'end'    => $end,
                        'width'  => $width,
                        'offset' => $offset,
                    ]
                );
            }
        );

    }
}
