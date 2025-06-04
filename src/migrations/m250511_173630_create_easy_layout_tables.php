<?php
namespace digitalejungle\crafteasylayout\migrations;

use Craft;
use craft\db\Migration;

/**
 * m250511_173630_create_easy_layout_tables migration.
 */
class m250511_173630_create_easy_layout_tables extends Migration
{
    /**
     * @inheritdoc
     */
    public function safeUp(): bool
    {
        $this->createTable('{{%easylayout_blocks}}', [
            'blockId'   => $this->integer()->notNull(),
            'canonicalId' => $this->integer()->notNull(),
            'ownerId'   => $this->integer()->notNull(),
            'start'     => $this->smallInteger()->notNull()->defaultValue(1),
            'end'       => $this->smallInteger()->notNull()->defaultValue(12),
            'width'     => $this->smallInteger()->notNull()->defaultValue(12),
            'offset'    => $this->smallInteger()->notNull()->defaultValue(0),
            'PRIMARY KEY (blockId)',
        ]);

        $this->createIndex(null, '{{%easylayout_blocks}}', 'ownerId');

        $this->addForeignKey(
            null,
            '{{%easylayout_blocks}}',
            'blockId',
            '{{%entries}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            null,
            '{{%easylayout_blocks}}',
            'ownerId',
            '{{%elements}}',
            'id',
            'CASCADE'
        );
        return true;
    }

    /**
     * @inheritdoc
     */
    public function safeDown(): bool
    {
        $this->dropTable('{{%easylayout_blocks}}');
        return true;
    }
}
