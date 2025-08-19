<?php
namespace digitalejungle\crafteasylayout\fields;

use Craft;
use craft\base\Field;
use craft\base\ElementInterface;
use craft\helpers\Json;
use craft\web\View;
use yii\db\Schema;

class EasyLayoutMetaField extends Field
{
    public static function displayName(): string
    {
        return Craft::t('easy-layout', 'Easy Layout Meta');
    }

    public static function icon(): string
    {
        // Optional: point to a meta-specific icon
        return '@digitalejungle/crafteasylayout/layout-field.svg';
    }

    public static function valueType(): string
    {
        return 'array';
    }

    public function getContentColumnType(): string
    {
        return Schema::TYPE_JSON;
    }
    public static function isMultiInstance(): bool
    {
        return false;
    }

    public function normalizeValue(mixed $value, ?ElementInterface $element = null): array
    {
        if (is_string($value) && $value !== '') {
            try {
                $decoded = Json::decode($value);
                return is_array($decoded) ? $decoded : [];
            } catch (\Throwable) {
                Craft::error('EasyLayoutMetaField normalizeValue JSON error for field '.$this->handle, __METHOD__);
                return [];
            }
        }
        return is_array($value) ? $value : [];
    }

    public function serializeValue(mixed $value, ?ElementInterface $element = null): ?string
    {
        if (empty($value)) {
            return null;
        }
        try {
            return Json::encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable) {
            Craft::error('EasyLayoutMetaField serializeValue JSON error for field '.$this->handle, __METHOD__);
            return null;
        }
    }

    // If you still want a minimal input for manual testing:
    protected function inputHtml(mixed $value, ?ElementInterface $element, bool $inline): string
    {
        $view = Craft::$app->getView();
        $view->setTemplateMode(View::TEMPLATE_MODE_CP);

        $id   = $view->formatInputId($this->handle);
        $name = $this->handle;

        try {
            $json = Json::encode($value ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable) {
            $json = '[]';
        }

        return $view->renderTemplate('easy-layout/_metaField', [
            'id'   => $id,
            'name' => $name,
            'json' => $json,
        ]);
    }
}
