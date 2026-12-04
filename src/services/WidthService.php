<?php
namespace digitalejungle\crafteasylayout\services;

use Craft;
use craft\base\Component;
use craft\db\Query;
use craft\elements\Entry;
use craft\helpers\StringHelper;
use digitalejungle\crafteasylayout\fields\EasyLayoutGridField;
use digitalejungle\crafteasylayout\helpers\GridMath;
use DateTime;

/**
 * Reads and writes nested entries' grid widths, stored in their own table
 * so no field needs to be added to any entry type.
 */
class WidthService extends Component
{
    /** Per-request cache of [siblings, layoutsByEntryId], keyed by "fieldId:ownerId:siteId". */
    private array $siblingsCache = [];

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
     *
     * Each row is expected to start on its own fresh Bootstrap line (the
     * template breaks onto a new line between rows — see getY() and
     * _partials/entry/section.twig), so this never needs to look past its
     * own row: a gap carried over from a previous, under-filled row would
     * be re-applied as a real indent once that row's blocks wrap, which is
     * wrong whenever this row's own blocks don't need that same indent.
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

        $cols = GridMath::toBootstrapColumns($width, $gridSize);
        $classes = "col-{$breakpoint}-{$cols}";

        if ($x !== null) {
            $precedingWidth = 0;
            [$siblings, $siblingLayouts] = $this->getSiblingsAndLayouts($entry);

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
            $offset = GridMath::toBootstrapOffset($relativeX, $gridSize);
            if ($offset > 0) {
                $classes .= " offset-{$breakpoint}-{$offset}";
            }
        }

        return $classes;
    }

    /**
     * Returns [siblings, layoutsByEntryId] for an entry's row, cached per
     * (fieldId, ownerId, siteId) for the life of the request — a front-end
     * template loop calling getBootstrapClasses() once per block would
     * otherwise re-run this same full sibling query once per block.
     *
     * @return array{0: Entry[], 1: array<int, array>}
     */
    private function getSiblingsAndLayouts(Entry $entry): array
    {
        $cacheKey = $entry->fieldId . ':' . $entry->getOwnerId() . ':' . $entry->siteId;

        if (!isset($this->siblingsCache[$cacheKey])) {
            $siblings = Entry::find()
                ->fieldId($entry->fieldId)
                ->ownerId($entry->getOwnerId())
                ->siteId($entry->siteId)
                ->orderBy(['sortOrder' => SORT_ASC])
                ->all();

            $layouts = $this->getLayoutsByEntryIds(array_map(
                static fn(Entry $sibling) => $sibling->id,
                $siblings,
            ));

            $this->siblingsCache[$cacheKey] = [$siblings, $layouts];
        }

        return $this->siblingsCache[$cacheKey];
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
