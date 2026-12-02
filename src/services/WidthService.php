<?php
namespace digitalejungle\crafteasylayout\services;

use Craft;
use craft\base\Component;
use craft\db\Query;
use craft\elements\Entry;
use craft\helpers\StringHelper;
use digitalejungle\crafteasylayout\fields\EasyLayoutGridField;
use DateTime;

/**
 * Reads and writes nested entries' grid widths, stored in their own table
 * so no field needs to be added to any entry type.
 */
class WidthService extends Component
{
    public function getLayout(int $entryId): array
    {
        $row = (new Query())
            ->select(['width', 'x', 'y'])
            ->from('{{%easylayout_widths}}')
            ->where(['entryId' => $entryId])
            ->one();

        return [
            'width' => $row ? (int)$row['width'] : null,
            'x' => ($row && $row['x'] !== null) ? (int)$row['x'] : null,
            'y' => ($row && $row['y'] !== null) ? (int)$row['y'] : null,
        ];
    }

    public function getWidth(int $entryId): ?int
    {
        return $this->getLayout($entryId)['width'];
    }

    public function getX(int $entryId): ?int
    {
        return $this->getLayout($entryId)['x'];
    }

    public function getY(int $entryId): ?int
    {
        return $this->getLayout($entryId)['y'];
    }

    /** Same as getLayout(), batched: one query for every id, keyed by entryId. */
    private function getLayoutsByEntryIds(array $entryIds): array
    {
        $rows = (new Query())
            ->select(['entryId', 'width', 'x', 'y'])
            ->from('{{%easylayout_widths}}')
            ->where(['entryId' => $entryIds])
            ->all();

        $layouts = [];
        foreach ($rows as $row) {
            $layouts[(int)$row['entryId']] = [
                'width' => (int)$row['width'],
                'x' => $row['x'] !== null ? (int)$row['x'] : null,
                'y' => $row['y'] !== null ? (int)$row['y'] : null,
            ];
        }

        return $layouts;
    }

    /**
     * Bootstrap col/offset classes for an entry, scaled from its field's own
     * gridSize setting (e.g. a width of 6 on a 12-unit grid) to Bootstrap's
     * fixed 12-column grid. The offset only reflects a genuine gap, i.e. how
     * far x sits past the combined width of the earlier blocks in the same
     * row — not x's raw absolute position.
     */
    public function getBootstrapClasses(int $entryId, string $breakpoint = 'md'): string
    {
        $entry = Craft::$app->getElements()->getElementById($entryId, Entry::class);
        if (!$entry instanceof Entry) {
            return '';
        }

        $field = $entry->getField();
        $gridSize = $field instanceof EasyLayoutGridField ? $field->gridSize : 12;

        $layout = $this->getLayout($entryId);
        $width = $layout['width'] ?? $gridSize;
        $x = $layout['x'];
        $y = $layout['y'] ?? 0;

        $cols = max(1, min(12, (int)round($width / $gridSize * 12)));
        $classes = "col-{$breakpoint}-{$cols}";

        if ($x !== null) {
            $precedingWidth = 0;
            $siblings = Entry::find()
                ->fieldId($entry->fieldId)
                ->ownerId($entry->getOwnerId())
                ->siteId($entry->siteId)
                ->orderBy(['sortOrder' => SORT_ASC])
                ->all();

            $siblingLayouts = $this->getLayoutsByEntryIds(array_map(
                static fn(Entry $sibling) => $sibling->id,
                $siblings,
            ));

            foreach ($siblings as $sibling) {
                if ($sibling->id === $entry->id) {
                    break;
                }
                $siblingLayout = $siblingLayouts[$sibling->id] ?? null;
                if (($siblingLayout['y'] ?? 0) !== $y) {
                    continue; // a different row doesn't affect this row's offset
                }
                $precedingWidth += $siblingLayout['width'] ?? $gridSize;
            }

            $relativeX = max(0, $x - $precedingWidth);
            $offset = max(0, min(11, (int)round($relativeX / $gridSize * 12)));
            if ($offset > 0) {
                $classes .= " offset-{$breakpoint}-{$offset}";
            }
        }

        return $classes;
    }

    public function setLayout(int $entryId, int $width, ?int $x, ?int $y = null): void
    {
        $now = (new DateTime())->format('Y-m-d H:i:s');

        Craft::$app->getDb()->createCommand()->upsert('{{%easylayout_widths}}', [
            'entryId' => $entryId,
            'width' => $width,
            'x' => $x,
            'y' => $y,
            'dateCreated' => $now,
            'dateUpdated' => $now,
            'uid' => StringHelper::UUID(),
        ], [
            'width' => $width,
            'x' => $x,
            'y' => $y,
            'dateUpdated' => $now,
        ])->execute();
    }
}
