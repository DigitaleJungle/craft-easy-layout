<?php
/**
 * Easy Layout — bare-bones version
 */

namespace digitalejungle\crafteasylayout;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\events\RegisterComponentTypesEvent;
use craft\events\DefineHtmlEvent;
use craft\services\Fields;
use craft\elements\MatrixBlock;
use craft\base\Element;
use craft\web\View;
use yii\base\Event;

use digitalejungle\crafteasylayout\fields\EasyLayoutField;

class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';
    public bool   $hasCpSettings = false;

    public function init(): void
    {
        parent::init();

        Event::on(
            Fields::class,
            Fields::EVENT_REGISTER_FIELD_TYPES,
            static function (RegisterComponentTypesEvent $event) {
                $event->types[] = EasyLayoutField::class;
            }
        );

        Event::on(
            MatrixBlock::class,
            Element::EVENT_DEFINE_SIDEBAR_HTML,
            static function (DefineHtmlEvent $event) {
                /** @var MatrixBlock $block */
                $block = $event->sender;

                // Make sure we’re dealing with a nested block
                if (!$block->fieldId || !$block->ownerId) {
                    return;
                }

                // Only for Matrix blocks whose field *is* an EasyLayoutField
                $field = Craft::$app->fields->getFieldById($block->fieldId);
                if (!$field instanceof EasyLayoutField) {
                    return;
                }

                $view = Craft::$app->getView();

                // Render your Twig template into the sidebar
                $event->html .= $view->namespaceInputs(
                    fn () => $view->renderTemplate(
                        'easy-layout/_entrySidebar',   // templates/easy-layout/_entrySidebar.twig
                        [],                            // no context needed right now
                        View::TEMPLATE_MODE_CP
                    ),
                    $block->getFieldParamNamespace()
                );
            }
        );
    }
}
