<?php
namespace digitalejungle\crafteasylayout\services;

use Craft;
use craft\base\Component;
use craft\models\EntryType;

class EntryTypesService extends Component
{
    /** Return all entry types, optionally filtered by meta field ID. */
    public function filterByMeta(?int $metaFieldId = null): array
    {
        $types = Craft::$app->getEntries()->getAllEntryTypes(); // stays with Entries service
        if ($metaFieldId) {
            $types = array_values(array_filter($types, fn(EntryType $t) =>
                $this->entryTypeHasFieldId($t, $metaFieldId)
            ));
        }
        return $types;
    }

    /** Map of entryTypeId => EntryType (optionally filtered by meta field ID). */
    public function allIndexedById(?int $metaFieldId = null): array
    {
        $out = [];
        foreach ($this->filterByMeta($metaFieldId) as $t) {
            $out[(int)$t->id] = $t;
        }
        return $out;
    }

    /** Resolve a list of entry type IDs to models (optionally re-filtered by meta field ID). */
    public function fromIds(array $ids, ?int $metaFieldId = null): array
    {
        $indexed = $this->allIndexedById($metaFieldId);
        $ids = array_map('intval', $ids);
        $out = [];
        foreach ($ids as $id) {
            if (isset($indexed[$id])) {
                $out[] = $indexed[$id];
            }
        }
        return $out;
    }

    /** Craft 5-safe check: look on the EntryType's field layout. */
    public function entryTypeHasFieldId(EntryType $et, int $fieldId): bool
    {
        $layout = $et->getFieldLayout();
        if (!$layout) {
            return false;
        }
        foreach ($layout->getCustomFields() as $field) {
            if ((int)$field->id === $fieldId) {
                return true;
            }
        }
        return false;
    }
}
