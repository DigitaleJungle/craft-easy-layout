<?php
namespace digitalejungle\crafteasylayout\services;

use Craft;
use craft\db\Query;
use craft\base\Component;

class LayoutService extends Component
{
    /**
     * Insert or update one block row.
     */
    public function saveBlockData(int $blockId, int $canonicalId, int $ownerId, array $data): void
    {
        Craft::$app->db->createCommand()
            ->upsert(
                '{{%easylayout_blocks}}',
                [
                    'blockId' => $blockId,
                    'canonicalId' => $canonicalId,
                    'ownerId' => $ownerId,
                ],
                [
                    'start'  => (int)($data['start'] ?? 0),
                    'end'    => (int)($data['end'] ?? 0),
                    'offset' => (int)($data['offset'] ?? 0),
                    'width'  => (int)($data['width'] ?? 0),
                ]
            )
            ->execute();
    }


    /**
     * Get easyLayout information from database
     */
    public function getBlockData(int $blockId): ?array
    {
        return (new Query())
            ->select(['start', 'end', 'width', 'offset'])
            ->from('{{%easylayout_blocks}}')
            ->where(['blockId' => $blockId])
            ->one();
    }

}
